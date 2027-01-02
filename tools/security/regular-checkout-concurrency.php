<?php

// CLI only. Dedicated local MariaDB, random table prefix, synthetic records retained.
use App\Models\Game;
use App\Models\GameProduct;
use App\Models\Order;
use App\Services\RegularCheckout;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Process\Process;

function ensureCheckout(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function raceCheckout(Request $request, Game $game, array $fields, bool $conflict): void
{
    $ticket = app(RegularCheckout::class)->issue($request, $game);
    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'hrz42-'.bin2hex(random_bytes(12));
    ensureCheckout(mkdir($dir, 0700), 'Cannot create private barrier.');
    $workers = [];
    try {
        foreach ([0, 1] as $i) {
            if ($conflict && $i) {
                $fields['customer_email'] = 'second@example.invalid';
            }
            $worker = new Process([PHP_BINARY, __FILE__, 'worker']);
            $worker->setInput(json_encode([
                'dir' => $dir, 'slot' => $i, 'ticket' => $ticket,
                'sid' => $request->session()->getId(), 'fields' => $fields,
            ], JSON_THROW_ON_ERROR));
            $worker->setTimeout(30);
            $workers[] = $worker;
            $worker->start();
        }
        $results = [];
        foreach ($workers as $worker) {
            $worker->wait();
            ensureCheckout($worker->isSuccessful(), 'Worker failed. '.$worker->getErrorOutput());
            $results[] = json_decode($worker->getOutput(), true, 8, JSON_THROW_ON_ERROR);
        }
        $statuses = array_column($results, 'status');
        sort($statuses);
        ensureCheckout($statuses === ($conflict ? [201, 409] : [200, 201]), 'Unexpected race result.');
        if (!$conflict) {
            ensureCheckout($results[0]['id'] === $results[1]['id'], 'Duplicate order IDs differ.');
        }
        foreach (['orders', 'order_items', 'regular_checkout_intents', 'guest_invoice_recoveries'] as $table) {
            ensureCheckout(DB::table($table)->count() === ($conflict ? 2 : 1), 'Wrong row count in '.$table);
        }
        echo $conflict ? "PASS conflicting payloads, only one commit\n" : "PASS identical concurrent orders, same invoice\n";
    } finally {
        foreach ($workers as $worker) {
            if ($worker->isRunning()) {
                $worker->stop(1);
            }
        }
        foreach ([0, 1] as $slot) {
            if (is_file($dir.'/'.$slot)) {
                unlink($dir.'/'.$slot);
            }
        }
        rmdir($dir);
    }
}

try {
    $mode = $argv[1] ?? '';
    $root = dirname(__DIR__, 2);
    ensureCheckout(PHP_SAPI === 'cli' && in_array($mode, ['run', 'worker'], true) && function_exists('proc_open'),
        'Usage: php tools/security/regular-checkout-concurrency.php run');
    ensureCheckout(!is_file($root.'/bootstrap/cache/config.php'), 'Clear cached configuration first.');
    $pass = getenv('HRZ_CHECKOUT_PASSWORD');
    $port = getenv('HRZ_CHECKOUT_PORT') ?: '3306';
    ensureCheckout(is_string($pass) && strlen($pass) >= 16 && ctype_digit($port) && $port > 0 && $port <= 65535,
        'Set HRZ_CHECKOUT_PASSWORD (at least 16 characters) and a valid optional HRZ_CHECKOUT_PORT.');
    $prefix = $mode === 'run' ? 'ct'.bin2hex(random_bytes(6)).'_' : getenv('HRZ_CHECKOUT_PREFIX');
    ensureCheckout(is_string($prefix) && preg_match('/^ct[a-f0-9]{12}_$/D', $prefix), 'Invalid fixture prefix.');
    $key = $mode === 'run' ? 'base64:'.base64_encode(random_bytes(32)) : getenv('HRZ_CHECKOUT_KEY');
    ensureCheckout(is_string($key) && str_starts_with($key, 'base64:'), 'Missing temporary key.');
    foreach ([
        'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_KEY' => $key, 'HRZ_CHECKOUT_KEY' => $key,
        'HRZ_CHECKOUT_PREFIX' => $prefix, 'DB_CONNECTION' => 'mysql', 'DB_URL' => '', 'DB_SOCKET' => '',
        'DB_HOST' => '127.0.0.1', 'DB_PORT' => $port, 'DB_DATABASE' => 'hrzplay_checkout_test',
        'DB_USERNAME' => 'hrz_checkout_test', 'DB_PASSWORD' => $pass, 'SESSION_DRIVER' => 'array',
        'CACHE_STORE' => 'array', 'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync',
    ] as $name => $value) {
        putenv($name.'='.$value);
        $_SERVER[$name] = $_ENV[$name] = $value;
    }
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    ensureCheckout($app->environment('testing') && !$app->configurationIsCached(), 'Unsafe configuration.');
    config(['database.default' => 'mysql', 'database.connections.mysql' => [
        'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => (int) $port, 'username' => 'hrz_checkout_test',
        'database' => 'hrzplay_checkout_test', 'password' => $pass, 'url' => null, 'prefix' => $prefix, 'prefix_indexes' => true,
        'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'strict' => true, 'engine' => 'InnoDB',
    ]]);
    DB::purge('mysql');
    Http::preventStrayRequests();
    $info = DB::selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS account, VERSION() AS version');
    ensureCheckout($info->db === 'hrzplay_checkout_test' && str_starts_with($info->account, 'hrz_checkout_test@')
        && str_contains($info->version, 'MariaDB'), 'Unexpected server, account or schema.');
    $request = Request::create('/', 'POST');
    $request->setLaravelSession(app('session')->driver());
    $request->setUserResolver(fn () => null);

    if ($mode === 'worker') {
        $args = json_decode(stream_get_contents(STDIN), true, 8, JSON_THROW_ON_ERROR);
        $dir = $args['dir'];
        $i = $args['slot'];
        ensureCheckout(dirname($dir) === sys_get_temp_dir() && preg_match('/^hrz42-[a-f0-9]{24}$/D', basename($dir))
            && is_dir($dir) && !is_link($dir) && in_array($i, [0, 1], true), 'Invalid barrier.');
        $request->session()->setId($args['sid']);
        $request->merge(['checkout_intent' => $args['ticket']]);
        // Neither transaction can finish until both have physically inserted an uncommitted order.
        Order::created(static function () use ($dir, $i) {
            ensureCheckout(DB::transactionLevel() > 0 && touch($dir.'/'.$i), 'Missing transaction barrier.');
            $deadline = microtime(true) + 12;
            while (!is_file($dir.'/'.(1 - $i))) {
                ensureCheckout(microtime(true) < $deadline, 'Timed out waiting for second insertion.');
                usleep(20000);
            }
        });
        try {
            [$order, $created] = app(RegularCheckout::class)->submit($request, Game::sole(), $args['fields']);
            echo json_encode(['status' => $created ? 201 : 200, 'id' => $order->id]);
        } catch (HttpExceptionInterface $e) {
            echo json_encode(['status' => $e->getStatusCode()]);
        }
        exit(0);
    }

    echo "MariaDB {$info->version}, prefix {$prefix}\n";
    foreach (['create_users_table', 'create_games_table', 'create_game_products_table', 'create_orders_table',
        'create_order_items_table', 'create_hrz_roblox_checkouts_table', 'add_user_id_to_orders_table',
        'add_checkout_metadata_to_orders_table', 'create_guest_invoice_recoveries_table',
        'create_regular_checkout_intents_table'] as $suffix) {
        $paths = glob($root.'/database/migrations/*_'.$suffix.'.php');
        ensureCheckout(count($paths) === 1, 'Expected one migration for '.$suffix);
        (require $paths[0])->up();
    }
    $tables = DB::select('SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND LEFT(TABLE_NAME, ?) = ?', [strlen($prefix), $prefix]);
    ensureCheckout(count($tables) >= 9 && array_unique(array_column($tables, 'engine')) === ['InnoDB'], 'Expected InnoDB.');
    $game = Game::create(['name' => 'Fixture', 'slug' => 'fixture', 'category' => 'Test', 'status' => 'available']);
    $product = GameProduct::create(['game_id' => $game->id, 'name' => 'Fixture', 'code' => 'SYNTHETIC',
        'amount' => 10, 'unit' => 'Unit', 'price' => 10000]);
    $fields = ['user_id' => '000123456', 'zone_id' => null, 'customer_email' => 'first@example.invalid',
        'product_id' => $product->id, 'expected_price' => 10000];
    raceCheckout($request, $game, $fields, false);
    raceCheckout($request, $game, $fields, true);
    echo "Synthetic tables retained.\n";
} catch (Throwable $failure) {
    fwrite(STDERR, 'FAIL '.get_class($failure).' at '.basename($failure->getFile()).':'.$failure->getLine().PHP_EOL);
    exit(1);
}
