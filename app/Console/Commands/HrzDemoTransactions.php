<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class HrzDemoTransactions extends Command
{
    protected $signature = 'hrz:demo-transactions {--user= : Customer ID} {--dry-run} {--cleanup}';
    protected $description = 'Create or remove local-only transaction history fixtures';

    public function handle(): int
    {
        $connection = config('database.default');
$database = config("database.connections.{$connection}");

if (
    !app()->environment('local')
    || $connection !== 'mysql'
    || ($database['driver'] ?? null) !== 'mysql'
    || !in_array($database['host'] ?? null, ['127.0.0.1', 'localhost'], true)
    || ($database['database'] ?? null) !== 'hrzplay'
    || !empty($database['url'])
    || !empty($database['unix_socket'])
    || !empty($database['read'])
    || !empty($database['write'])
    || config('services.midtrans.is_production') !== false
    || config('hrz_roblox.mode') !== 'sandbox'
) {
    $this->error(
        'Demo transactions require a local MySQL database and Sandbox payment configuration.'
    );

    return self::FAILURE;
}
        $raw = (string) $this->option('user');
        if (!ctype_digit($raw) || (int) $raw < 1) {
            $this->error('Specify --user=ID.');
            return self::FAILURE;
        }
        $id = (int) $raw;
        $user = DB::table('users')->where('id', $id)->where('role', 'customer')->first();
        if (!$user) { $this->error('Customer not found.'); return self::FAILURE; }
        $prefix = 'HRZ-DEMO-U'.$id.'-';
        $marker = 'HRZ-LOCAL-FIXTURE';
        $dry = $this->option('dry-run');
        $cleanup = $this->option('cleanup');
        $states = [
            ['pending','unpaid',0,'Belum bayar'], ['pending','unpaid',1,'Belum bayar'],
            ['pending','paid',2,'Lunas'], ['processing','paid',3,'Diproses'],
            ['processing','paid',5,'Diproses'], ['completed','paid',6,'Selesai'],
            ['completed','paid',8,'Selesai'], ['completed','paid',12,'Selesai'],
            ['pending','unpaid',14,'Ditinjau'], ['completed','refunded',18,'Dikembalikan'],
            ['cancelled','unpaid',24,'Dibatalkan'], ['failed','paid',32,'Pesanan gagal'],
            ['pending','failed',40,'Pembayaran gagal'], ['pending','unpaid',45,'Kedaluwarsa'],
            ['pending','pending',70,'Cek pesanan'],
        ];
        try {
            DB::transaction(function () use ($id,$prefix,$marker,$dry,$cleanup,$states) {
                $owned = DB::table('orders')->where('user_id',$id)->where('payment_mode','sandbox')
                    ->where('checkout_channel','regular')->where('game_user_id',$marker)->whereNull('customer_email');
                if ($cleanup) {
                    $codes = array_map(fn($i) => $prefix.sprintf('%03d',$i), range(1,count($states)));
                    $ids = (clone $owned)->whereIn('order_code',$codes)->lockForUpdate()->pluck('id');
                    if (DB::table('order_payments')->whereIn('order_id',$ids)->exists()) {
                        throw new \RuntimeException('Payment records found; cleanup refused.');
                    }
                    $this->info(($dry ? 'Would delete: ' : 'Deleted: ').$ids->count());
                    if (!$dry) DB::table('orders')->whereIn('id',$ids)->delete();
                    return;
                }
                $products = DB::table('game_products as p')->join('games as g','g.id','=','p.game_id')
                    ->where('g.slug','!=','roblox')->where('p.is_active',true)->where('p.price','>',0)
                    ->select('p.*','g.name as game_name')->orderBy('p.game_id')->orderBy('p.id')->get()->unique('game_id')->values();
                if ($products->isEmpty()) throw new \RuntimeException('No active regular products.');
                $rows = [];
                foreach ($states as $i => [$status,$payment,$days,$label]) {
                    $code = $prefix.sprintf('%03d',$i+1);
                    $product = $products[$i % $products->count()];
                    $existing = DB::table('orders')->where('order_code',$code)->first();
                    if ($existing) {
                        if (!(clone $owned)->where('id',$existing->id)->exists()) throw new \RuntimeException('Fixture code collision: '.$code);
                        $rows[] = [$code,$product->game_name,$label,'Existing']; continue;
                    }
                    $rows[] = [$code,$product->game_name,$label,$dry?'Preview':'Created'];
                    if ($dry) continue;
                    $date = now()->subDays($days);
                    $order = DB::table('orders')->insertGetId([
                        'order_code'=>$code,'user_id'=>$id,'game_id'=>$product->game_id,
                        'game_user_id'=>$marker,'game_zone_id'=>null,'customer_email'=>null,
                        'checkout_channel'=>'regular','payment_mode'=>'sandbox','total_amount'=>$product->price,
                        'status'=>$status,'payment_status'=>$payment,'created_at'=>$date,'updated_at'=>$date,
                        'expires_at'=>$label==='Kedaluwarsa'?now()->subDay():now()->addDay(),
                        'paid_at'=>in_array($payment,['paid','refunded'],true)?$date:null,
                    ]);
                    DB::table('order_items')->insert([
                        'order_id'=>$order,'game_product_id'=>$product->id,'product_name'=>$product->name,
                        'product_code'=>$product->code ?? 'DEMO-'.$product->id,'amount'=>$product->amount ?? 1,
                        'unit'=>$product->unit ?? 'item','price'=>$product->price,'quantity'=>1,
                        'subtotal'=>$product->price,'created_at'=>$date,'updated_at'=>$date,
                    ]);
                    if ($label==='Ditinjau') DB::table('order_activities')->insert([
                        'order_id'=>$order,'user_id'=>$id,'event'=>'payment_review_required','to_value'=>'review',
                        'note'=>'Local fixture only','created_at'=>$date,'updated_at'=>$date,
                    ]);
                }
                $this->table(['Code','Game','State','Result'],$rows);
            });
        } catch (\Throwable $e) { $this->error($e->getMessage()); return self::FAILURE; }
        return self::SUCCESS;
    }
}
