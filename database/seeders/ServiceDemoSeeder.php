<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Service;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ServiceDesk;
use Illuminate\Database\Seeder;

/**
 * 100 data servis contoh supaya grafik dan laporan terisi (untuk showcase).
 *
 *   php artisan db:seed --class=ServiceDemoSeeder
 *
 * - 80 servis tersebar di 14 hari terakhir (jumlah tiap hari berbeda, jadi grafik tidak datar),
 *   20 servis lagi di 2 sampai 4 minggu sebelumnya untuk halaman laporan.
 * - Beberapa servis dibatalkan agar status DIBATALKAN juga terlihat.
 * - Hanya memakai barang yang stoknya sedang aman, dan stok masuk (restok) ditambahkan
 *   sebesar yang dipakai, jadi barang yang sengaja menipis/habis untuk demo peringatan tidak berubah.
 * - Aman dijalankan ulang: bila sudah ada 100 servis atau lebih, seeder tidak menambah lagi.
 */
class ServiceDemoSeeder extends Seeder
{
    /** Jumlah servis per hari untuk 14 hari terakhir (indeks 0 = hari ini). Totalnya 80. */
    private const PER_DAY = [4, 7, 6, 5, 8, 6, 3, 7, 6, 5, 8, 6, 4, 5];

    private const TOTAL = 100;

    /** keluhan => [[sku, jumlah maksimum], ...] */
    private const RECIPES = [
        'Servis rutin dan ganti busi' => [['MSN-001', 1], ['OLI-002', 1]],
        'Ganti ban dalam' => [['BAN-001', 1]],
        'Ganti ban luar dan ban dalam' => [['BAN-002', 1], ['BAN-001', 1]],
        'Ganti V-belt dan filter udara' => [['TRN-003', 1], ['MSN-002', 1]],
        'Ganti rantai' => [['TRN-001', 1]],
        'Kampas rem belakang dan busi' => [['REM-002', 1], ['MSN-001', 1]],
        'Lampu depan mati' => [['LST-002', 2]],
        'Ganti kabel busi' => [['LST-003', 1], ['MSN-001', 1]],
        'Kabel gas keras' => [['LNY-001', 1]],
        'Spion pecah' => [['BDY-001', 1]],
        'Mesin kasar, ganti gasket kepala silinder' => [['MSN-004', 1], ['MSN-001', 1]],
        'Ganti minyak rem' => [['OLI-003', 1], ['REM-002', 1]],
        'Tune up ringan' => [['MSN-001', 1], ['MSN-002', 1], ['OLI-002', 1]],
    ];

    private const FIRST = ['Andi', 'Siti', 'Budi', 'Dewi', 'Rudi', 'Rina', 'Agus', 'Wati', 'Joko', 'Sari', 'Eko', 'Lestari', 'Hendra', 'Maya', 'Dimas', 'Putri', 'Fajar', 'Nur', 'Bayu', 'Intan', 'Yoga', 'Ayu', 'Taufik', 'Dian', 'Reza', 'Mega', 'Irfan', 'Citra'];

    private const LAST = ['Saputra', 'Rahma', 'Hartono', 'Anggraini', 'Kurniawan', 'Wijaya', 'Santoso', 'Lestari', 'Pratama', 'Utami', 'Setiawan', 'Permata', 'Nugroho', 'Maulana', 'Hidayat', 'Ramadhan', 'Susanti', 'Firmansyah', 'Purnama', 'Gunawan'];

    private const VEHICLES = ['Honda Beat 2020', 'Honda Vario 125', 'Yamaha Mio 2018', 'Yamaha NMAX 2021', 'Suzuki Satria FU', 'Honda Supra X 125', 'Honda Scoopy 2019', 'Yamaha Aerox 155', 'Honda CB150R', 'Yamaha Jupiter Z1', 'Honda Revo 2017', 'Suzuki Address'];

    private const AREAS = ['B', 'D', 'F', 'L', 'H', 'N', 'AB', 'Z'];

    public function run(): void
    {
        if (Item::doesntExist()) {
            $this->call(WorkshopSeeder::class); // membuat pengguna, barang, supplier
        }

        if (Service::count() >= self::TOTAL) {
            $this->command?->info('Sudah ada '.Service::count().' servis; seeder dilewati.');

            return;
        }

        $owner = User::where('email', 'owner@bengkel.test')->first() ?? User::orderBy('id')->firstOrFail();
        $staff = User::where('email', 'staff@bengkel.test')->first() ?? $owner;

        mt_srand(20261127); // acak yang tetap: hasilnya sama di setiap komputer

        // Hanya barang yang stoknya aman yang dipakai, supaya peringatan stok menipis tidak berubah.
        $healthy = Item::withStock()->get()->filter(fn (Item $i) => $i->stock_qty > $i->min_stock)->keyBy('sku');
        $recipes = $this->usableRecipes($healthy);

        // 1) Rencanakan semua servis dulu supaya kebutuhan barangnya bisa dihitung.
        $plans = [];
        $need = [];
        foreach ($this->schedule() as $n => $at) {
            [$complaint, $parts] = $recipes[array_rand($recipes)];
            $lines = [];
            foreach ($parts as [$item, $max]) {
                $qty = mt_rand(1, $max);
                $lines[] = ['item_id' => $item->id, 'quantity' => $qty];
                $need[$item->id] = ($need[$item->id] ?? 0) + $qty;
            }

            $plans[] = [
                'at' => $at,
                'cancel' => $n % 14 === 6, // sekitar 7% dibatalkan
                'user' => $n % 3 === 0 ? $staff : $owner,
                'data' => [
                    'customer_name' => self::FIRST[array_rand(self::FIRST)].' '.self::LAST[array_rand(self::LAST)],
                    'customer_phone' => sprintf('08%02d-%04d-%04d', mt_rand(12, 78), mt_rand(1000, 9999), mt_rand(1000, 9999)),
                    'vehicle' => self::VEHICLES[array_rand(self::VEHICLES)],
                    'plate' => sprintf('%s %d %s', self::AREAS[array_rand(self::AREAS)], mt_rand(1000, 9999), $this->letters(3)),
                    'complaint' => $complaint,
                    'status' => 'done',
                    'labor_fee' => [15000, 25000, 25000, 35000, 40000, 50000, 65000][mt_rand(0, 6)],
                    'lines' => $lines,
                ],
            ];
        }

        // 2) Restok sebesar yang dipakai (+3 cadangan), bertanggal sebelum servis pertama.
        $restockAt = now()->subDays(45);
        foreach ($need as $itemId => $qty) {
            $item = $healthy->firstWhere('id', $itemId);
            (new StockMovement)->forceFill([
                'item_id' => $itemId, 'user_id' => $owner->id, 'supplier_id' => $item->supplier_id,
                'type' => 'in', 'quantity' => $qty + 3, 'note' => 'Restok dari supplier',
                'created_at' => $restockAt, 'updated_at' => $restockAt,
            ])->save();
        }

        // 3) Catat servisnya.
        $desk = app(ServiceDesk::class);
        foreach ($plans as $plan) {
            $service = $desk->record($plan['data'], $plan['user'], $plan['at']);

            if ($plan['cancel']) {
                $desk->cancel($service, $owner);

                // Pembatalan dicatat di tanggal servisnya, bukan hari ini.
                $when = $plan['at']->copy()->addMinutes(40);
                if ($when->isFuture()) {
                    $when = now();
                }
                StockMovement::where('service_id', $service->id)->where('type', 'in')
                    ->update(['created_at' => $when, 'updated_at' => $when]);
                $service->forceFill(['updated_at' => $when])->save();
            }
        }

        $this->command?->info(count($plans).' servis ditambahkan.');

        // Status bertahap + pembayaran bervariasi (antrian, sebagian, belum lunas).
        $this->call(ServiceFlowDemoSeeder::class);
    }

    /** @return array<int, array{0:string,1:array<int, array{0:Item,1:int}>}> */
    private function usableRecipes($healthy): array
    {
        $usable = [];
        foreach (self::RECIPES as $complaint => $parts) {
            $resolved = [];
            foreach ($parts as [$sku, $max]) {
                if (! isset($healthy[$sku])) {
                    continue 2; // ada barang yang tidak ada/menipis: lewati resep ini
                }
                $resolved[] = [$healthy[$sku], $max];
            }
            $usable[] = [$complaint, $resolved];
        }

        if ($usable) {
            return $usable;
        }

        // Daftar barang sudah berbeda dari data contoh: satu barang aman per servis.
        foreach ($healthy as $item) {
            $usable[] = ['Ganti '.$item->name, [[$item, 1]]];
        }

        if (! $usable) {
            throw new \RuntimeException('Tidak ada barang dengan stok aman untuk dipakai sebagai contoh servis.');
        }

        return $usable;
    }

    /**
     * Waktu tiap servis: jumlah per hari mengikuti PER_DAY, sisanya di hari ke-14 sampai ke-27.
     *
     * @return array<int, \Illuminate\Support\Carbon>
     */
    private function schedule(): array
    {
        $times = [];

        foreach (self::PER_DAY as $ago => $count) {
            for ($k = 0; $k < $count; $k++) {
                $times[] = $this->timeOn($ago);
            }
        }

        for ($k = count($times); $k < self::TOTAL; $k++) {
            $times[] = $this->timeOn(14 + ($k % 14));
        }

        usort($times, fn ($a, $b) => $a <=> $b);

        return $times;
    }

    private function timeOn(int $daysAgo): \Illuminate\Support\Carbon
    {
        $day = today()->subDays($daysAgo);
        $at = $day->copy()->setTime(8, 0)->addMinutes(mt_rand(0, 9 * 60 + 30));

        // Hari ini: jangan membuat servis yang jamnya belum tiba.
        if ($at->isFuture()) {
            $at = now()->subMinutes(mt_rand(5, 240));
            if ($at->lt($day)) {
                $at = $day->copy()->addMinutes(mt_rand(1, 30));
            }
        }

        return $at;
    }

    private function letters(int $n): string
    {
        $pool = 'ABCDEFGHJKLMNPRSTUVWXYZ';
        $out = '';
        for ($i = 0; $i < $n; $i++) {
            $out .= $pool[mt_rand(0, strlen($pool) - 1)];
        }

        return $out;
    }
}
