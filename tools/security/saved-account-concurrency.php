<?php
// Standalone integration harness; never run through PHPUnit or against application DB.
use App\Models\Game;
use App\Models\User;
use App\Models\SavedGameAccount;
use App\Services\SavedGameAccountService;
use App\Services\PlayerVerification;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

function check(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
}
function saveAccount(int $owner, string $id): SavedGameAccount {
    $user = User::findOrFail($owner);
    $request = Request::create('/');
    $request->setLaravelSession(app('session')->driver());
    $request->setUserResolver(fn () => $user);
    $proof = Illuminate\Support\Str::random(48);
    Cache::put('hrz:rbx:proof:'.$proof, PlayerVerification::context($request, 'roblox') + [
        'sid' => $request->session()->getId(),
        'user' => ['id'=>$id, 'name'=>'TestPlayer', 'display'=>'Synthetic Player'],
    ], 600);
    return app(SavedGameAccountService::class)->save($request, 'roblox', $proof);
}
function worker(int $owner, string $id, string $ready): void {
    file_put_contents($ready, 'ready', LOCK_EX);
    try {
        saveAccount($owner, $id);
        echo json_encode(['result'=>'saved']);
    } catch (ValidationException $e) {
        echo json_encode(['result'=>'rejected','errors'=>$e->errors()]);
    }
}
function pair(array $a, array $b, ?int $lockOwner): array {
    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'hrz-'.bin2hex(random_bytes(12));
    check(mkdir($dir), 'Cannot create worker barrier');
    $processes = [];
    try {
        if ($lockOwner !== null) {
            DB::beginTransaction();
            User::whereKey($lockOwner)->lockForUpdate()->firstOrFail();
        }
        foreach ([$a,$b] as $i=>$args) {
            $p = new Process([PHP_BINARY, __FILE__, 'worker', (string)$args[0], $args[1], $dir.DIRECTORY_SEPARATOR.$i]);
            $p->setTimeout(35);
            $processes[] = $p;
            $p->start();
        }
        $deadline = microtime(true)+15;
        while (!is_file($dir.DIRECTORY_SEPARATOR.'0') || !is_file($dir.DIRECTORY_SEPARATOR.'1')) {
            foreach ($processes as $p) check($p->isRunning(), 'Worker exited before barrier: '.$p->getErrorOutput());
            check(microtime(true)<$deadline, 'Worker barrier timeout');
            usleep(20000);
        }
        if ($lockOwner !== null) {
            usleep(1000000);
            foreach ($processes as $p) check($p->isRunning(), 'Worker did not wait for owner lock');
            DB::commit();
        }
        $results = [];
        foreach ($processes as $p) {
            $p->wait();
            check($p->isSuccessful(), 'Worker failed: '.$p->getErrorOutput());
            $results[] = json_decode($p->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        }
        return $results;
    } finally {
        if (DB::transactionLevel()) DB::rollBack();
        foreach ($processes as $p) if ($p->isRunning()) $p->stop(1);
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) unlink($file);
        rmdir($dir);
    }
}
try {
    check(PHP_SAPI === 'cli' && function_exists('proc_open'), 'CLI proc_open required');
    $root = dirname(__DIR__, 2);
    check(!is_file($root.'/bootstrap/cache/config.php'), 'Clear config cache first');
    $password = getenv('HRZ_CC_PASSWORD');
    check(is_string($password) && strlen($password)>=16, 'Set dedicated HRZ_CC_PASSWORD (minimum 16 characters)');
    // Force isolated settings before boot, including inherited environment variables.
    foreach (['APP_ENV'=>'testing','DB_CONNECTION'=>'mysql','DB_HOST'=>'127.0.0.1','DB_PORT'=>'3306',
        'DB_DATABASE'=>'hrzplay_concurrency_test','DB_USERNAME'=>'hrz_cc_runner','DB_PASSWORD'=>$password,
        'DB_URL'=>'','DB_SOCKET'=>'','CACHE_STORE'=>'array','SESSION_DRIVER'=>'array','MAIL_MAILER'=>'array',
        'QUEUE_CONNECTION'=>'sync','HRZ_ROBLOX_ENABLED'=>'false'] as $k=>$v) {
        putenv($k.'='.$v); $_ENV[$k]=$v; $_SERVER[$k]=$v;
    }
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    check(!$app->configurationIsCached() && $app->environment('testing'), 'Unsafe application configuration');
    config(['database.default'=>'mysql','database.connections.mysql'=>[
        'driver'=>'mysql','host'=>'127.0.0.1','port'=>3306,'database'=>'hrzplay_concurrency_test',
        'username'=>'hrz_cc_runner','password'=>$password,'charset'=>'utf8mb4','collation'=>'utf8mb4_unicode_ci',
        'prefix'=>'','strict'=>true,'engine'=>'InnoDB','url'=>null,
    ],'cache.default'=>'array','session.driver'=>'array','mail.default'=>'array',
        'games.availability.roblox'=>true,'hrz_saved_accounts.max_per_customer'=>30]);
    DB::purge('mysql');
    Http::preventStrayRequests();
    $info = DB::selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS account, @@tx_isolation AS isolation_level');
    check($info->db === 'hrzplay_concurrency_test' && str_starts_with($info->account,'hrz_cc_runner@'), 'Wrong database or user');
    check($info->isolation_level === 'REPEATABLE-READ', 'Expected REPEATABLE-READ');
    if (($argv[1] ?? '') === 'worker') {
        worker((int)$argv[2], $argv[3], $argv[4]); exit(0);
    }
    check(($argv[1] ?? '') === 'run', 'Usage: php tools/security/saved-account-concurrency.php run');
    check((int)DB::selectOne('SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->n === 0, 'Test schema must be empty; no tables will be deleted');
    foreach (['create_users_table','create_games_table','add_role_to_users_table','create_saved_game_accounts_table'] as $name) {
        $files = glob($root.'/database/migrations/*_'.$name.'.php');
        check(count($files)===1, 'Missing migration '.$name);
        (require $files[0])->up();
    }
    foreach (DB::select('SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()') as $table) check($table->engine==='InnoDB','Non-InnoDB table');
    Game::create(['name'=>'Roblox','slug'=>'roblox','category'=>'Game','status'=>'available','is_active'=>true]);
    $owners=[];
    for ($i=0;$i<4;$i++) $owners[]=User::forceCreate(['name'=>'Synthetic '.$i,'email'=>'cc'.$i.'@example.invalid','password'=>bin2hex(random_bytes(24)),'role'=>'customer'])->id;
    $r=pair([$owners[0],'156'],[$owners[0],'156'],$owners[0]);
    $states=array_column($r,'result'); sort($states);
    check($states===['rejected','saved'] && SavedGameAccount::where('user_id',$owners[0])->count()===1,'Duplicate race failed');
    foreach ($r as $v) if ($v['result']==='rejected') check(isset($v['errors']['proof']),'Wrong duplicate rejection');
    echo "PASS CC-001 duplicate; CC-005 workers waited behind owner lock\n";
    for ($i=1000;$i<1029;$i++) saveAccount($owners[1],(string)$i);
    $r=pair([$owners[1],'2000'],[$owners[1],'2001'],$owners[1]);
    $states=array_column($r,'result'); sort($states);
    check($states===['rejected','saved'] && SavedGameAccount::where('user_id',$owners[1])->count()===30,'Quota race failed');
    foreach ($r as $v) if ($v['result']==='rejected') check(isset($v['errors']['game']),'Wrong quota rejection');
    echo "PASS CC-002 quota\n";
    $r=pair([$owners[2],'3000'],[$owners[3],'3000'],null);
    check(array_column($r,'result')===['saved','saved'] && SavedGameAccount::whereIn('user_id',[$owners[2],$owners[3]])->where('game_user_id','3000')->count()===2,'Cross-customer race failed');
    echo "PASS CC-003 cross-customer\n";
    SavedGameAccount::created(static function () { throw new LogicException('CC intentional rollback'); });
    try { saveAccount($owners[0],'4000'); throw new RuntimeException('Expected rollback exception'); }
    catch (LogicException $e) { check($e->getMessage()==='CC intentional rollback','Unexpected exception'); }
    check(!SavedGameAccount::where('game_user_id','4000')->exists() && DB::transactionLevel()===0,'Rollback failed');
    echo "PASS CC-004 rollback\nPASS CC-006 isolated connection guard (not a main DB checksum)\n";
    echo "ALL SCENARIOS PASSED; synthetic tables retained for inspection.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL: '.$e->getMessage().PHP_EOL); exit(1);
}
