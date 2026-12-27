<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Package;
use App\Models\Station;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Order\OrderService;
use App\Services\Order\PaymentService;
use App\Services\Order\QuotaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Tạo lại toàn bộ dữ liệu demo bằng một lệnh:
 *   php artisan migrate:fresh --seed
 *
 * Cần PackageSeeder và MapDataSeeder chạy trước (xem DatabaseSeeder).
 * Đơn hàng và phiên sạc đi qua đúng các Service, nên số liệu luôn khớp nhau.
 */
class DemoSeeder extends Seeder
{
    public function run(OrderService $orders, PaymentService $payments, QuotaService $quota): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Không nạp tài khoản demo lên môi trường thật.');
        }

        if (User::where('email', 'admin@wtcharge.test')->exists()) {
            $this->command?->warn('Đã có dữ liệu demo. Dùng migrate:fresh nếu muốn tạo lại từ đầu.');

            return;
        }

        $users = $this->createUsers();
        $stationCodes = Station::orderBy('code')->limit(10)->pluck('code')->all();
        $packageIds = Package::pluck('id', 'code');
        $today = Carbon::now()->startOfDay();

        // Mua gói vào một ngày trong quá khứ, để trang thống kê có dữ liệu theo ngày.
        $buy = function (string $who, int $daysAgo, array $items, string $result = 'paid') use ($orders, $payments, $users, $packageIds, $today) {
            Carbon::setTestNow($today->copy()->subDays($daysAgo)->addHours(3));

            $order = $orders->create($users[$who], collect($items)
                ->map(fn ($quantity, $code) => ['package_id' => $packageIds[$code], 'quantity' => $quantity])
                ->values()->all());

            match ($result) {
                'paid' => $payments->confirm($payments->start($order), true),
                'failed' => $payments->confirm($payments->start($order), false),
                'cancelled' => $orders->cancel($order),
                'pending' => null,
            };
        };

        $number = 0;
        $charge = function (string $who, int $daysAgo, float $kwh) use ($quota, $users, $stationCodes, $today, &$number) {
            $number++;
            $start = $today->copy()->subDays($daysAgo)->addHours(8);
            Carbon::setTestNow($start->copy()->addMinutes(40));

            $quota->recordSession([
                'session_code' => sprintf('DEMO-%03d', $number),
                'user_id' => $users[$who]->id,
                'station_code' => $stationCodes[$number % count($stationCodes)],
                'kwh' => $kwh,
                'started_at' => $start->toIso8601String(),
                'ended_at' => $start->copy()->addMinutes(40)->toIso8601String(),
            ]);
        };

        try {
            // An: có 2 gói, đã sạc vài lần, còn một đơn chưa thanh toán.
            $buy('an', 28, ['START40' => 1]);
            $charge('an', 25, 18.5);
            $charge('an', 18, 14.25);
            $buy('an', 10, ['PLUS100' => 1]);
            $charge('an', 6, 24.75); // hết gói Khởi đầu rồi trừ tiếp sang gói Phổ thông
            $buy('an', 1, ['START40' => 1], 'pending');

            // Bình: gói đầu hết hạn khi còn 32 kWh, sau đó mua gói lớn.
            $buy('binh', 45, ['START40' => 1]);
            $charge('binh', 40, 8);
            $buy('binh', 12, ['LONG250' => 1]);
            $charge('binh', 4, 32.6);
            $buy('binh', 3, ['PLUS100' => 1], 'cancelled');

            // Chi: sạc vượt gói 2,5 kWh, để quản trị viên có trường hợp cần xem.
            $buy('chi', 20, ['START40' => 1]);
            $charge('chi', 15, 42.5);

            // Dũng: tài khoản chưa có kWh, dùng để demo mua gói từ đầu.
            $buy('dung', 2, ['PLUS100' => 1], 'failed');
        } finally {
            Carbon::setTestNow();
        }

        $this->command?->table(
            ['user_id', 'Email', 'Vai trò', 'kWh còn lại'],
            collect($users)->map(fn (User $u) => [$u->id, $u->email, $u->role, $quota->remaining($u->id)])->values()->all()
        );
        $this->command?->info('Mật khẩu chung: demo12345. Số đơn: '.Order::count());
    }

    /** @return array<string, User> */
    private function createUsers(): array
    {
        $list = [
            'admin' => ['Quản trị viên', 'admin'],
            'an' => ['Nguyễn Văn An', 'customer'],
            'binh' => ['Trần Thị Bình', 'customer'],
            'chi' => ['Lê Kim Chi', 'customer'],
            'dung' => ['Phạm Tiến Dũng', 'customer'],
        ];

        $users = [];
        foreach ($list as $key => [$name, $role]) {
            $user = new User;
            $user->forceFill([
                'name' => $name,
                'email' => "$key@wtcharge.test",
                'email_verified_at' => now(),
                'password' => Hash::make('demo12345'),
                'role' => $role,
            ])->save();
            $users[$key] = $user;
        }

        // Thông số xe là số liệu giả định.
        Vehicle::create(['user_id' => $users['an']->id, 'name' => 'Xe 42 kWh', 'battery_kwh' => 42, 'consumption_kwh_per_100km' => 15]);
        Vehicle::create(['user_id' => $users['binh']->id, 'name' => 'Xe 75 kWh', 'battery_kwh' => 75, 'consumption_kwh_per_100km' => 19]);

        return $users;
    }
}
