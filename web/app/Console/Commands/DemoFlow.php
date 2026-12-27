<?php

namespace App\Console\Commands;

use App\Models\Package;
use App\Models\User;
use App\Services\Order\OrderService;
use App\Services\Order\PaymentService;
use App\Services\Order\QuotaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Chạy trọn luồng mua gói → cộng kWh → sạc → trừ kWh ngay trong terminal, không cần giao diện. */
class DemoFlow extends Command
{
    protected $signature = 'demo:flow {--email=dung@wtcharge.test}';

    protected $description = 'Chạy thử luồng mua gói và sạc, xong thì hoàn tác dữ liệu';

    public function handle(OrderService $orders, PaymentService $payments, QuotaService $quota): int
    {
        $user = User::where('email', $this->option('email'))->first();
        $package = Package::smallestFor(20);

        if (! $user || ! $package) {
            $this->error('Chưa có dữ liệu demo. Chạy: php artisan migrate:fresh --seed');

            return self::FAILURE;
        }

        DB::beginTransaction();

        try {
            $show = fn (string $step) => $this->line(sprintf('%-52s còn %s kWh', $step, $quota->remaining($user->id)));

            $show("Bắt đầu, {$user->email}");
            $order = $orders->create($user, [['package_id' => $package->id, 'quantity' => 1]]);
            $show("Tạo đơn {$order->code}, chưa thanh toán");

            $payment = $payments->start($order);
            $payments->confirm($payment, true);
            $show("Xác nhận thanh toán gói {$package->kwh} kWh");
            $payments->confirm($payment, true);
            $show('Gửi lặp xác nhận thanh toán');

            $session = [
                'session_code' => 'FLOW-'.$order->code,
                'user_id' => $user->id,
                'station_code' => 'STN_001',
                'kwh' => 12.5,
                'started_at' => now()->subMinutes(30)->toIso8601String(),
                'ended_at' => now()->toIso8601String(),
            ];
            $quota->recordSession($session);
            $show('Core báo phiên sạc 12.5 kWh');
            $quota->recordSession($session);
            $show('Core gửi lặp cùng session_code');

            $over = $quota->recordSession(['session_code' => $session['session_code'].'-2', 'kwh' => 30] + $session);
            $show("Sạc thêm 30 kWh, phần vượt {$over->kwh_excess} kWh");
        } finally {
            DB::rollBack();
        }

        $this->info('Xong. Dữ liệu thử đã được hoàn tác.');

        return self::SUCCESS;
    }
}
