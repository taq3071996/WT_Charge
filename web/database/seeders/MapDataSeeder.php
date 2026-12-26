<?php

namespace Database\Seeders;

use App\Models\Junction;
use App\Models\Road;
use App\Models\Station;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Nạp 3 file CSV của Nhi vào CSDL. Chạy lại thì cập nhật, không tạo trùng. */
class MapDataSeeder extends Seeder
{
    public function run(): void
    {
        $stations = $this->read('stations.csv');
        $junctions = $this->read('junctions.csv');
        $roads = $this->read('roads.csv');

        // roads không có khóa ngoại (xem migration), nên kiểm tra mã đỉnh ở đây.
        $codes = array_flip([...array_column($stations, 'code'), ...array_column($junctions, 'code')]);
        foreach ($roads as $road) {
            if (! isset($codes[$road['from_code']], $codes[$road['to_code']])) {
                throw new RuntimeException("roads.csv có mã không tồn tại: {$road['from_code']} - {$road['to_code']}");
            }
        }

        Station::upsert($stations, ['code']);
        Junction::upsert($junctions, ['code']);
        Road::upsert($roads, ['from_code', 'to_code']);
    }

    /** @return array<int, array<string, string>> */
    private function read(string $file): array
    {
        $lines = file(database_path("data/$file"), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $lines[0] = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]); // bỏ BOM do Excel thêm vào

        $rows = array_map(fn (string $line) => str_getcsv($line), $lines);
        $headers = array_shift($rows);

        return array_map(fn (array $row) => array_combine($headers, $row), $rows);
    }
}
