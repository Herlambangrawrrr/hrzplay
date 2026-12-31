<?php
// Standalone synthetic service integration test. Never use the application database.
use App\Models\User;
use App\Services\Account\{IdentityGuard, ProfileEmail, GoogleConnection};
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Crypt, Http, Hash};
use Symfony\Component\Process\Process;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

function ensure(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
function req(int $id, string $sid, array $post = []): Request {
    $u = User::findOrFail($id);
    $r = Request::create('/', 'POST', $post);
    $s = app('session')->driver(); $s->setId($sid); $s->start();
    $r->setLaravelSession($s); $r->setUserResolver(fn () => $u);
    return $r;
}
function sid(): string { return bin2hex(random_bytes(20)); }
function owner(string $name): int {
    return User::forceCreate(['name'=>$name,'email'=>$name.'@example.invalid','role'=>'customer','password'=>Hash::make('Synthetic-only-password-123')])->id;
}
function challenge(int $id, string $sid, string $target): void {
    $r=req($id,$sid); $b=IdentityGuard::binding($r,$r->user('web')); $c=Crypt::encryptString($target);
    DB::table('profile_email_changes')->insert(['user_id'=>$id,'binding'=>$b,'destination'=>$c,'code_digest'=>hash_hmac('sha256',"profile-email|$b|$c|12345678",config('app.key')),'attempts'=>0,'expires_at'=>now()->addMinutes(10)]);
}
function attempt(string $mode,int $id,string $sid): bool {
    $r=req($id,$sid,['current_password'=>'Synthetic-only-password-123','confirmation'=>'synthetic-ref']);
    if ($mode==='google') {
        $r->session()->put(GoogleConnection::KEY,['action'=>'connect','binding'=>IdentityGuard::binding($r,$r->user('web')),'ref'=>'synthetic-ref','expires'=>now()->addMinutes(5)->timestamp,'subject'=>'synthetic-google-subject','authoritative'=>true]);
    }
    return executeAttempt($mode,$r);
}
function executeAttempt(string $mode,Request $r): bool {
    try { return $mode==='google' ? GoogleConnection::complete($r) : app(ProfileEmail::class)->confirm($r,'12345678')!==null; }
    catch (HttpExceptionInterface $e) { if ($e->getStatusCode()===409) return false; throw $e; }
}
function race(string $mode,array $a,array $b): void {
    $dir=sys_get_temp_dir().DIRECTORY_SEPARATOR.'hrz-profile-'.bin2hex(random_bytes(12));
    ensure(mkdir($dir),'Barrier creation failed'); $ps=[];
    try {
        DB::beginTransaction();
        User::whereIn('id',array_unique([$a[0],$b[0]]))->orderBy('id')->lockForUpdate()->get();
        foreach ([$a,$b] as $i=>$v) {
            $p=new Process([PHP_BINARY,__FILE__,'worker',$mode,(string)$v[0],$v[1],$dir.DIRECTORY_SEPARATOR.$i]);
            $p->setTimeout(45); $ps[]=$p; $p->start();
        }
        $deadline=microtime(true)+20;
        while (!is_file($dir.'/0') || !is_file($dir.'/1')) {
            foreach($ps as $p) ensure($p->isRunning(),'Worker exited before barrier');
            ensure(microtime(true)<$deadline,'Barrier timeout'); usleep(20000);
        }
        usleep(500000); foreach($ps as $p) ensure($p->isRunning(),'Worker did not wait for lock');
        DB::commit(); $results=[];
        foreach($ps as $p) { $p->wait(); ensure($p->isSuccessful(),'Worker failed (inspect local logs securely)'); $results[]=trim($p->getOutput()); }
        sort($results); ensure($results===['rejected','saved'],'Expected exactly one winner');
    } finally {
        if(DB::transactionLevel()) DB::rollBack();
        foreach($ps as $p) if($p->isRunning()) $p->stop(1);
        foreach(glob($dir.'/*')?:[] as $f) unlink($f); rmdir($dir);
    }
}
try {
    $root=dirname(__DIR__,2); $password=getenv('HRZ_PROFILE_PASSWORD');
    ensure(PHP_SAPI==='cli' && function_exists('proc_open'),'CLI proc_open required');
    ensure(in_array($argv[1]??'', ['run','worker'],true),'Use run');
    ensure(is_string($password)&&strlen($password)>=16,'Set HRZ_PROFILE_PASSWORD (minimum 16 characters)');
    ensure(!is_file($root.'/bootstrap/cache/config.php'),'Cached configuration: stop');
    $key=getenv('HRZ_PROFILE_KEY');
    if (($argv[1]??'')==='run') $key='base64:'.base64_encode(random_bytes(32));
    ensure(is_string($key)&&str_starts_with($key,'base64:'),'Missing synthetic key');
    foreach(['HRZ_PROFILE_KEY'=>$key,'APP_KEY'=>$key,'APP_ENV'=>'testing','DB_CONNECTION'=>'mysql','DB_HOST'=>'127.0.0.1','DB_PORT'=>'3306','DB_DATABASE'=>'hrzplay_profile_security_test','DB_USERNAME'=>'hrz_profile_runner','DB_PASSWORD'=>$password,'DB_URL'=>'','DB_SOCKET'=>'','CACHE_STORE'=>'array','SESSION_DRIVER'=>'database','SESSION_CONNECTION'=>'mysql','MAIL_MAILER'=>'array','QUEUE_CONNECTION'=>'sync','LOG_CHANNEL'=>'stderr'] as $k=>$v){putenv("$k=$v");$_ENV[$k]=$v;$_SERVER[$k]=$v;}
    require $root.'/vendor/autoload.php'; $app=require $root.'/bootstrap/app.php'; $app->make(Kernel::class)->bootstrap();
    ensure($app->environment('testing')&&!$app->configurationIsCached(),'Unsafe app');
    config(['app.key'=>$key,'database.default'=>'mysql','database.connections.mysql'=>['driver'=>'mysql','host'=>'127.0.0.1','port'=>3306,'database'=>'hrzplay_profile_security_test','username'=>'hrz_profile_runner','password'=>$password,'charset'=>'utf8mb4','collation'=>'utf8mb4_unicode_ci','prefix'=>'','strict'=>true,'engine'=>'InnoDB','url'=>null],'session.driver'=>'database','session.connection'=>'mysql','session.table'=>'sessions','cache.default'=>'array','mail.default'=>'array','queue.default'=>'sync']);
    DB::purge('mysql'); Http::preventStrayRequests();
    $info=DB::selectOne('SELECT DATABASE() db, CURRENT_USER() account, @@tx_isolation isolation_level');
    ensure($info->db==='hrzplay_profile_security_test' && $info->account==='hrz_profile_runner@localhost' && $info->isolation_level==='REPEATABLE-READ','Wrong database, account or isolation');
    if($argv[1]==='worker') { $r=req((int)$argv[3],$argv[4],['current_password'=>'Synthetic-only-password-123','confirmation'=>'synthetic-ref']); if($argv[2]==='google') GoogleConnection::stage($r,'connect',['subject'=>'synthetic-google-subject','authoritative'=>true]); if($argv[2]==='google') $r->request->set('confirmation',GoogleConnection::pending($r)['ref']); file_put_contents($argv[5],'ready',LOCK_EX); echo executeAttempt($argv[2],$r)?'saved':'rejected'; exit; }
    ensure((int)DB::selectOne('SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->n===0,'Schema must be empty; nothing will be deleted');
    foreach(['create_users_table','add_role_to_users_table','add_google_id_to_users_table','create_profile_email_changes_table','create_account_security_tables'] as $name){$f=glob($root.'/database/migrations/*_'.$name.'.php');ensure(count($f)===1,'Missing migration '.$name);(require $f[0])->up();}
    foreach(DB::select('SELECT ENGINE engine FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()') as $t) ensure($t->engine==='InnoDB','Non-InnoDB table');
    $a=owner('same');$s=sid();challenge($a,$s,'same@example.invalid');race('email',[$a,$s],[$a,$s]);ensure(User::findOrFail($a)->email_verified_at!==null,'Not verified');echo "PASS INT-01\n";
    $a=owner('email-a');$b=owner('email-b');$s=sid();$t=sid();challenge($a,$s,'shared@example.invalid');challenge($b,$t,'shared@example.invalid');race('email',[$a,$s],[$b,$t]);ensure(User::where('email','shared@example.invalid')->count()===1,'Wrong email ownership');echo "PASS INT-02\n";
    $a=owner('google-a');$b=owner('google-b');race('google',[$a,sid()],[$b,sid()]);ensure(User::where('google_id','synthetic-google-subject')->count()===1,'Wrong Google ownership');echo "PASS INT-03 (staged proof, not OAuth callback)\n";
    $a=owner('session-a');$b=owner('session-b');$s=sid();$other=sid();$foreign=sid();foreach([[$s,$a],[$other,$a],[$foreign,$b]] as [$id,$uid]) DB::table('sessions')->insert(['id'=>$id,'user_id'=>$uid,'payload'=>base64_encode(serialize([])),'last_activity'=>time()]);challenge($a,$s,'session-a@example.invalid');ensure(attempt('email',$a,$s),'Confirmation failed');ensure(DB::table('sessions')->where('user_id',$a)->count()===0 && DB::table('sessions')->where('id',$foreign)->exists(),'Session deletion incorrect');echo "PASS INT-04 (stored rows, not HTTP resurrection)\n";
    $a=owner('challenge');$s=sid();challenge($a,$s,'challenge@example.invalid');ensure(!attempt('email',$a,sid()),'Cross-session accepted');ensure(attempt('email',$a,$s),'Original challenge failed');echo "PASS INT-05\n";ensure(!attempt('email',$a,$s),'Replay accepted');echo "PASS INT-06\nALL SERVICE SCENARIOS PASSED; synthetic tables retained.\n";
} catch(Throwable $e){fwrite(STDERR,'FAIL: '.get_class($e).' ('.$e->getCode().')'.($e instanceof RuntimeException && !$e instanceof \Illuminate\Database\QueryException ? ': '.$e->getMessage() : '').PHP_EOL);exit(1);}
