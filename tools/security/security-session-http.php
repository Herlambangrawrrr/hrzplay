<?php
// CLI-only integration suite. Independent Laravel HTTP kernels, real cookie jars, no public routes.
use App\Models\User;
use App\Services\Account\SessionRegistry;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\Process\Process;

const SECURITY = '/account/security';
const SCHEMA = 'hrzplay_security36_test';
const RUNNER = 'hrz_sec36';

final class SuiteFailure extends RuntimeException {}

function verify(bool $ok, string $message): void
{
    if (!$ok) {
        throw new SuiteFailure($message);
    }
}

function bootSuite(string $root, string $prefix, string $key): void
{
    $password = getenv('HRZ_SEC36_PASSWORD');
    verify(is_string($password) && strlen($password) >= 16, 'Set HRZ_SEC36_PASSWORD (16+ bytes)');
    verify(!is_file($root.'/bootstrap/cache/config.php') && !getenv('APP_CONFIG_CACHE'), 'Cached configuration');
    verify(preg_match('/\As[0-9a-f]{12}_\z/', $prefix) === 1 && strlen($key) === 51, 'Invalid run');
    foreach ([
        'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_KEY' => $key, 'APP_URL' => 'http://localhost',
        'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3306', 'DB_URL' => '', 'DB_SOCKET' => '',
        'DB_DATABASE' => SCHEMA, 'DB_USERNAME' => RUNNER, 'DB_PASSWORD' => $password, 'CACHE_STORE' => 'array',
        'SESSION_DRIVER' => 'database', 'SESSION_TABLE' => 'sessions', 'SESSION_CONNECTION' => 'mysql',
        'SESSION_COOKIE' => 'hrz36-test', 'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync',
        'BCRYPT_ROUNDS' => '4', 'LOG_CHANNEL' => 'null', 'HRZ_ROBLOX_ENABLED' => 'false',
    ] as $name => $value) {
        putenv("$name=$value");
        $_ENV[$name] = $_SERVER[$name] = $value;
    }
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->loadEnvironmentFrom('.env.'.$prefix.'isolated');
    $app->make(ConsoleKernel::class)->bootstrap();
    verify(!$app->configurationIsCached() && $app->environment('testing'), 'Unsafe app');
    config(['database.connections' => ['mysql' => [
        'driver' => 'mysql', 'database' => SCHEMA, 'username' => RUNNER, 'password' => $password,
        'host' => '127.0.0.1', 'port' => 3306, 'engine' => 'InnoDB', 'strict' => true,
        'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => $prefix, 'prefix_indexes' => true,
    ]], 'session.lottery' => [0, 100], 'session.lifetime' => 120, 'session.encrypt' => false,
        'services.midtrans.is_production' => false, 'auth.passwords.users.table' => 'password_reset_tokens',
        'auth.defaults.guard' => 'web', 'auth.defaults.passwords' => 'users', 'cache.limiter' => 'array',
        'services.google' => ['client_id' => 'fixture', 'client_secret' => 'fixture', 'redirect' => 'http://localhost/auth/google/callback']]);
    DB::purge('mysql');
    Http::preventStrayRequests();
    $info = DB::selectOne('SELECT DATABASE() db, CURRENT_USER() who, @@tx_isolation iso, VERSION() ver');
    verify($info->db === SCHEMA && $info->who === RUNNER.'@localhost' && $info->iso === 'REPEATABLE-READ'
        && stripos($info->ver, 'MariaDB') !== false && DB::connection()->getTablePrefix() === $prefix, 'Database guard');
    verify(config('mail.default') === 'array' && config('session.driver') === 'database'
        && config('session.connection') === 'mysql' && config('cache.default') === 'array', 'Driver guard');
    $app->bind(ValidateCsrfToken::class, static fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken {
        protected function runningUnitTests(): bool { return false; }
    });
}

function kernelRequest(array $input): void
{
    $job = $input['job'];
    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.$input['prefix'].'hrz';
    $path = $job['path'];
    $jar = $job['jar'];
    $post = $job['post'];
    // Only registered inside this CLI process, never written to routes/web.php.
    if ($path === '/_hold') {
        Route::middleware('web')->get('/_hold', static function (Request $request) use ($dir) {
            abort_unless($request->user('web'), 401);
            touch($dir.'/waiting');
            $end = microtime(true) + 25;
            while (!is_file($dir.'/release') && microtime(true) < $end) {
                usleep(20000);
            }
            abort_unless(is_file($dir.'/release'), 503);
            $request->session()->put('synthetic', true);

            return response('ok');
        });
    }
    if (isset($job['barrier'])) {
        DB::connection()->beforeExecuting(static function ($sql) use ($job, $dir) {
            if (str_contains(strtolower($sql), 'for update') && str_contains($sql, 'users')) {
                touch($dir.'/'.$job['barrier']);
                $end = microtime(true) + 30;
                while (!is_file($dir.'/go') && microtime(true) < $end) {
                    usleep(20000);
                }
                verify(is_file($dir.'/go'), 'Owner barrier timeout');
            }
        });
    }
    if (str_starts_with($path, '/auth/google/callback')) {
        // Enter the actual callback controller with a fresh, local Socialite double.
        Socialite::swap(new class {
            public function driver($name) { return $this; }
            public function user() {
                verify(session()->pull('state') === request('state'), 'OAuth state');

                return new class {
                    public function getId() { return 'synthetic-subject'; }
                    public function getEmail() { return 'oauth@example.test'; }
                    public function getName() { return 'OAuth'; }
                    public function getRaw() { return ['email_verified' => true]; }
                };
            }
        });
    }
    if ($path === '/_oauth') {
        Route::middleware('web')->get('/_oauth', static function (Request $request) {
            $request->session()->put('state', 'fixture');

            return response('ok');
        });
    }
    $r = Request::create('http://localhost'.$path, $post === null ? 'GET' : 'POST',
        $post ?? [], $jar, [], ['HTTP_USER_AGENT' => 'HRZTest Windows Chrome/122', 'HTTP_ACCEPT' => 'text/html']);
    $kernel = app(Kernel::class);
    $response = $kernel->handle($r);
    $status = $response->getStatusCode();
    verify($status < 500, 'HTTP '.$status.' on '.$path);
    foreach ($response->headers->getCookies() as $cookie) {
        if ($cookie->isCleared()) {
            unset($jar[$cookie->getName()]);
        } else {
            $jar[$cookie->getName()] = $cookie->getValue();
        }
    }
    $result = ['jar' => $jar, 'status' => $status, 'location' => $response->headers->get('Location')];
    if ($r->hasSession()) {
        $result['sid'] = $r->session()->getId();
        $result['csrf'] = $r->session()->token();
        $result['notice'] = $r->session()->get('security_notice');
    }
    if ($path === SECURITY && $status === 200) {
        $data = $response->getOriginalContent()->getData();
        $result += array_intersect_key($data, array_flip(['passwordProof', 'othersProof', 'devices']));
    }
    $kernel->terminate($r, $response);
    echo json_encode($result, JSON_THROW_ON_ERROR);
}

function launch(array $job): Process
{
    global $prefix, $key;
    $p = new Process([PHP_BINARY, __FILE__, 'kernel']);
    $p->setInput(json_encode(compact('job', 'prefix', 'key'), JSON_THROW_ON_ERROR));
    $p->setTimeout(45);
    $p->start();

    return $p;
}

function finish(Process $p): array
{
    $p->wait();
    if (!$p->isSuccessful()) {
        $reason = trim($p->getErrorOutput());
        $safe = preg_match('/^FAIL HTTP [0-9]{3} on \/[a-z\/-]+$/D', $reason) ? $reason : 'code '.$p->getExitCode();
        throw new SuiteFailure('Kernel failed, '.$safe);
    }

    return json_decode($p->getOutput(), true, 512, JSON_THROW_ON_ERROR);
}

function visit(string $path, array $client = [], ?array $post = null): array
{
    return finish(launch(['path' => $path, 'jar' => $client['jar'] ?? [],
        'post' => $post === null ? null : $post + ['_token' => $client['csrf'] ?? '']]));
}

function login(User $owner, string $password): array
{
    $client = visit('/login');
    $res = visit('/login', $client, ['email' => $owner->email, 'password' => $password, 'remember' => '1']);
    verify($res['status'] === 302 && $res['sid'] !== $client['sid'], 'Login rotation');
    $page = visit(SECURITY, $res);
    verify($page['status'] === 200, 'Account access');

    return $page;
}

function denied(array $client): bool
{
    $response = visit(SECURITY, $client);

    return $response['status'] === 302 && str_ends_with($response['location'], '/login');
}

function waitFiles(array $names, array $workers): void
{
    global $dir;
    $deadline = microtime(true) + 22;
    foreach ($names as $name) {
        while (!is_file($dir.'/'.$name)) {
            foreach ($workers as $p) {
                verify($p->isRunning(), 'Early exit at '.$name);
            }
            verify(microtime(true) < $deadline, 'Timeout at '.$name);
            usleep(20000);
        }
    }
}

function race(array $jobs): array
{
    global $dir;
    $workers = [];
    try {
        // Both processes pause immediately before taking the actual owner lock.
        // Do not block foreign key checks on the session heartbeat in the parent.
        foreach ($jobs as $i => $job) {
            $workers[] = launch($job + ['barrier' => 'lock'.$i]);
        }
        waitFiles(['lock0', 'lock1'], $workers);
        touch($dir.'/go');

        return array_map('finish', $workers);
    } finally {
        @unlink($dir.'/go');
        foreach ($workers as $i => $p) {
            if ($p->isRunning()) {
                $p->stop(1);
            }
            @unlink($dir.'/lock'.$i);
        }
    }
}

function changeJob(array $page, string $password, string $new): array
{
    return ['path' => SECURITY.'/password', 'jar' => $page['jar'], 'post' => [
        '_token' => $page['csrf'], '_method' => 'PUT', 'proof' => $page['passwordProof'],
        'current_password' => $password, 'password' => $new, 'password_confirmation' => $new,
    ]];
}

function scenarios(): void
{
    global $dir;
    $password = Str::random(25);
    $create = fn ($name) => User::forceCreate(['name' => $name, 'role' => 'customer',
        'email' => $name.'@example.test', 'password' => $password, 'local_password_set' => true]);
    $a = $create('one');
    $foreign = login($create('two'), $password);
    $first = login($a, $password);
    $second = login($a, $password);
    $remember = $second;
    unset($remember['jar'][config('session.cookie')]);
    $restored = visit(SECURITY, $remember);
    verify($restored['status'] === 200 && $restored['sid'] !== $second['sid'], 'Remember restoration');
    $page = visit(SECURITY, $first);
    verify(count($page['devices']) === 3, 'Device list');
    $target = collect($page['devices'])->firstWhere('ref', hash_hmac('sha256',
        'revoke:'.SessionRegistry::fingerprint($second['sid']), config('app.key')));
    verify(is_array($target), 'Target missing');
    $body = ['_method' => 'DELETE', 'current_password' => $password, 'target' => $target['ref'], 'proof' => $target['proof']];
    verify(visit(SECURITY.'/sessions', $first, ['_token' => 'invalid'] + $body)['status'] === 419, 'CSRF');
    echo "PASS HTTP-01 login, real CSRF and remember restoration\n";
    $old = (array) DB::table('sessions')->where('id', $second['sid'])->first();
    $slow = launch(['path' => '/_hold', 'jar' => $second['jar'], 'post' => null]);
    try {
        waitFiles(['waiting'], [$slow]);
        $first = visit(SECURITY.'/sessions', $page, $body);
        verify($first['notice'] === 'one', 'Revoke failed');
        touch($dir.'/release');
        verify(finish($slow)['status'] === 200, 'Late response');
    } finally {
        if ($slow->isRunning()) {
            $slow->stop(1);
        }
    }
    verify(denied($second) && denied($remember), 'Revocation or old remember cookie');
    verify(visit(SECURITY, $restored)['status'] === 200 && visit(SECURITY, $foreign)['status'] === 200, 'Isolation');
    echo "PASS HTTP-02 overlapping write, selective revocation and remember invalidation\n";
    // Stronger separate invariant: even restoring the synthetic row must not restore access.
    DB::table('sessions')->updateOrInsert(['id' => $second['sid']], $old);
    verify(denied($second), 'Stale row accepted');
    $page = visit(SECURITY, $first);
    $first = visit(SECURITY.'/sessions', $page, ['target' => 'others', 'proof' => $page['othersProof']] + $body);
    verify($first['notice'] === 'others' && denied($restored) && visit(SECURITY, $foreign)['status'] === 200, 'Revoke others');
    echo "PASS HTTP-03 stale synthetic row, all others and owner boundary\n";
    $page = visit(SECURITY, $first);
    $token = Password::broker()->createToken($a);
    $new = Str::random(25);
    $changed = finish(launch(changeJob($page, $password, $new)));
    verify($changed['notice'] === 'password' && $changed['csrf'] !== $page['csrf'] && $changed['sid'] !== $page['sid']
        && denied($page) && visit(SECURITY, $changed)['status'] === 200 && !Password::broker()->tokenExists($a, $token), 'Rotation');
    $fresh = visit(SECURITY, $changed);
    $stale = visit(SECURITY.'/password', $fresh, [
        '_token' => $page['csrf'], '_method' => 'PUT', 'proof' => $page['passwordProof'],
        'current_password' => $new, 'password' => Str::random(25),
    ]);
    verify($stale['status'] === 419, 'Stale tab CSRF accepted');
    verify(visit(SECURITY, $fresh)['status'] === 200, 'Stale tab invalidated current session');
    echo "PASS HTTP-04A stale tab rejected with current session intact\n";
    DB::table('customer_session_grants')->where('user_id', $a->id)->update(['last_seen' => now()->subHours(3)->timestamp]);
    verify(denied($changed), 'Expired grant accepted');
    echo "PASS HTTP-04 credential rotation, current session, old token and expiry\n";
    $b = $create('parallel');
    $p1 = login($b, $password);
    $p2 = login($b, $password);
    $results = race([changeJob($p1, $password, $new), changeJob($p2, $password, Str::random(25))]);
    $events = fn ($id) => DB::table('account_security_events')->where('user_id', $id)->whereIn('kind', ['password_changed', 'password_reset'])->count();
    verify($events($b->id) === 1 && count(array_filter($results, fn ($r) => ($r['notice'] ?? null) === 'password')) === 1
        && in_array(409, array_column($results, 'status'), true), 'Password race');
    echo "PASS HTTP-05 concurrent password changes, exactly one success\n";
    $c = $create('recovery');
    $p = login($c, $password);
    $token = Password::broker()->createToken($c);
    $guest = visit('/login');
    $reset = ['path' => '/reset-password', 'jar' => $guest['jar'], 'post' => [
        '_token' => $guest['csrf'], 'password' => $new, 'password_confirmation' => $new, 'token' => $token, 'email' => $c->email,
    ]];
    race([changeJob($p, $password, Str::random(25)), $reset]);
    verify($events($c->id) === 1 && !Password::broker()->tokenExists($c, $token) && denied($p), 'Recovery race');
    echo "PASS HTTP-06 password reset versus change\n";
    $google = $create('oauth');
    $google->forceFill(['google_id' => 'synthetic-subject'])->save();
    $sessions = [visit('/_oauth'), visit('/_oauth')];
    $results = race(array_map(fn ($s) => ['path' => '/auth/google/callback?state=fixture',
        'jar' => $s['jar'], 'post' => null], $sessions));
    foreach ($results as $res) {
        verify($res['status'] === 302 && visit(SECURITY, $res)['status'] === 200, 'OAuth callback');
    }
    verify(User::where('google_id', 'synthetic-subject')->count() === 1, 'Google owner');
    echo "PASS HTTP-07 concurrent Google callback controllers (synthetic provider)\n";
    $before = DB::table('account_security_events')->count();
    DB::beginTransaction();
    $hash = $c->fresh()->password;
    try {
        $locked = User::whereKey($c->id)->lockForUpdate()->firstOrFail();
        \App\Services\Account\CustomerPassword::write($locked, Str::random(26));
        verify(DB::table('account_security_events')->count() === $before + 1, 'Missing transactional event');
    } finally {
        DB::rollBack();
    }
    verify(DB::table('account_security_events')->count() === $before && $c->fresh()->password === $hash, 'Event rollback');
    echo "PASS HTTP-08 event rollback\n";
}

try {
    verify(PHP_SAPI === 'cli' && function_exists('proc_open'), 'CLI proc_open required');
    $root = dirname(__DIR__, 2);
    if (($argv[1] ?? '') === 'kernel') {
        $input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
        bootSuite($root, $input['prefix'], $input['key']);
        kernelRequest($input);
        exit(0);
    }
    verify(($argv[1] ?? '') === 'run', 'Usage: php tools/security/security-session-http.php run');
    $prefix = 's'.bin2hex(random_bytes(6)).'_';
    $key = 'base64:'.base64_encode(random_bytes(32));
    bootSuite($root, $prefix, $key);
    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.$prefix.'hrz';
    verify(mkdir($dir, 0700), 'Temporary barrier');
    try {
        $tables = fn () => DB::select('SELECT ENGINE engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND LEFT(TABLE_NAME,14) = ?', [$prefix]);
        verify(count($tables()) === 0, 'Prefix in use');
        echo "Synthetic run prefix $prefix\n";
        foreach (['create_users_table', 'add_role_to_users_table', 'add_google_id_to_users_table',
            'create_profile_email_changes_table', 'create_account_security_tables'] as $name) {
            $files = glob($root.'/database/migrations/*_'.$name.'.php');
            verify(count($files) === 1, 'Missing migration '.$name);
            (require $files[0])->up();
        }
        verify(count($tables()) === 6 && array_unique(array_column($tables(), 'engine')) === ['InnoDB'], 'Engine');
        scenarios();
        echo "ALL HTTP SCENARIOS PASSED. Synthetic tables retained.\n";
    } finally {
        foreach (['lock0', 'lock1', 'waiting', 'release'] as $f) {
            @unlink($dir.'/'.$f);
        }
        rmdir($dir);
    }
} catch (Throwable $e) {
    $safe = $e instanceof SuiteFailure ? $e->getMessage() : get_class($e).' '.$e->getCode().' '.basename($e->getFile()).':'.$e->getLine();
    fwrite(STDERR, 'FAIL '.$safe.PHP_EOL);
    exit(1);
}
