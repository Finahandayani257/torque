<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\ServiceDesk;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class WorkshopSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', 'owner@bengkel.test')->first()
            ?? User::forceCreate(['name' => 'Pak Budi (Pemilik)', 'email' => 'owner@bengkel.test', 'role' => 'owner', 'password' => Hash::make('password')]);
        $staff = User::where('email', 'staff@bengkel.test')->first()
            ?? User::forceCreate(['name' => 'Rian (Karyawan)', 'email' => 'staff@bengkel.test', 'role' => 'staff', 'password' => Hash::make('password')]);

        if (Item::exists()) {
            return;
        }

        $suppliers = collect([
            ['name' => 'CV Sumber Jaya Motor', 'phone' => '0812-3456-7801', 'address' => 'Jl. Raya Industri No. 12'],
            ['name' => 'Toko Berkah Otomotif', 'phone' => '0813-2200-4411', 'address' => 'Pasar Suku Cadang Blok C-5'],
            ['name' => 'UD Maju Lancar', 'phone' => '0821-9988-1020', 'address' => 'Jl. Pelabuhan No. 88'],
        ])->map(fn ($s) => Supplier::create($s));

        // sku, nama, kategori, satuan, beli, jual, min, rak, supplier(index), stok awal, [keluar]
        $rows = [
            ['OLI-001', 'Oli Mesin 10W-40 1L', 'Oli & Pelumas', 'Botol', 48000, 62000, 12, 'A1', 0, 40, [6, 8, 5, 9]],
            ['OLI-002', 'Oli Gardan 120ml', 'Oli & Pelumas', 'Botol', 9000, 14000, 10, 'A1', 0, 30, [6, 4]],
            ['OLI-003', 'Minyak Rem DOT 3 250ml', 'Oli & Pelumas', 'Botol', 22000, 32000, 6, 'A2', 0, 12, [4, 2]],
            ['REM-001', 'Kampas Rem Depan Matic', 'Rem', 'Set', 38000, 58000, 8, 'B1', 1, 24, [8, 6, 4]],
            ['REM-002', 'Kampas Rem Belakang Bebek', 'Rem', 'Set', 24000, 40000, 8, 'B1', 1, 16, [5, 4, 4]],
            ['REM-003', 'Cakram Rem Depan', 'Rem', 'Pcs', 135000, 195000, 3, 'B2', 1, 8, [3, 2]],
            ['MSN-001', 'Busi NGK CPR9EA', 'Mesin', 'Pcs', 18000, 30000, 15, 'C1', 1, 50, [10, 12, 8]],
            ['MSN-002', 'Filter Udara Beat', 'Mesin', 'Pcs', 28000, 45000, 6, 'C1', 2, 14, [4, 3]],
            ['MSN-003', 'Filter Oli Universal', 'Mesin', 'Pcs', 15000, 25000, 8, 'C2', 2, 20, [8, 7, 5]],
            ['MSN-004', 'Gasket Kepala Silinder Supra', 'Mesin', 'Pcs', 42000, 68000, 3, 'C3', 2, 6, [3, 2]],
            ['LST-001', 'Aki 12V 5Ah', 'Kelistrikan', 'Pcs', 185000, 250000, 3, 'D1', 0, 8, [3, 2, 1]],
            ['LST-002', 'Bohlam Depan H4', 'Kelistrikan', 'Pcs', 16000, 28000, 8, 'D2', 0, 18, [6, 4]],
            ['LST-003', 'Kabel Busi Set', 'Kelistrikan', 'Set', 32000, 52000, 4, 'D2', 0, 7, [3, 2]],
            ['BAN-001', 'Ban Dalam 80/90-14', 'Ban & Roda', 'Pcs', 28000, 45000, 8, 'E1', 1, 20, [6, 4, 3]],
            ['BAN-002', 'Ban Luar 80/90-14', 'Ban & Roda', 'Pcs', 165000, 225000, 4, 'E1', 1, 10, [3, 2]],
            ['TRN-001', 'Rantai Roda 428H 114L', 'Transmisi', 'Pcs', 65000, 98000, 4, 'F1', 2, 12, [5, 4]],
            ['TRN-002', 'Gear Set Supra X', 'Transmisi', 'Set', 150000, 215000, 3, 'F1', 2, 5, [2, 2]],
            ['TRN-003', 'V-Belt Vario 125', 'Transmisi', 'Pcs', 72000, 110000, 4, 'F2', 2, 9, [4, 3, 1]],
            ['BDY-001', 'Spion Standar Kanan', 'Body & Aksesori', 'Pcs', 20000, 35000, 4, 'G1', 1, 10, [2, 3]],
            ['LNY-001', 'Kabel Gas Universal', 'Lainnya', 'Pcs', 14000, 24000, 6, 'G2', 0, 11, [3, 2]],
        ];

        // Barang yang sengaja dibiarkan menipis/habis untuk demo peringatan stok.
        $keepLow = ['OLI-001', 'REM-001', 'REM-003', 'MSN-003', 'LST-001', 'TRN-002'];

        foreach ($rows as $i => [$sku, $name, $cat, $unit, $buy, $sell, $min, $loc, $sup, $initial, $outs]) {
            $initial += in_array($sku, $keepLow, true) ? 0 : 12;

            $item = Item::create([
                'sku' => $sku, 'name' => $name, 'category' => $cat, 'unit' => $unit,
                'buy_price' => $buy, 'sell_price' => $sell, 'min_stock' => $min,
                'location' => $loc, 'supplier_id' => $suppliers[$sup]->id,
            ]);

            $day = 20;
            (new StockMovement)->forceFill([
                'item_id' => $item->id, 'user_id' => $owner->id, 'supplier_id' => $item->supplier_id,
                'type' => 'in', 'quantity' => $initial, 'note' => 'Stok awal',
                'created_at' => now()->subDays($day), 'updated_at' => now()->subDays($day),
            ])->save();

            foreach ($outs as $k => $qty) {
                $when = now()->subDays(max(0, 14 - ($k * 4) - ($i % 3)))->setTime(9 + ($i + $k) % 8, ($i * 7) % 60);
                (new StockMovement)->forceFill([
                    'item_id' => $item->id, 'user_id' => ($i + $k) % 2 ? $staff->id : $owner->id,
                    'type' => 'out', 'quantity' => -$qty, 'note' => 'Dipakai servis',
                    'created_at' => $when, 'updated_at' => $when,
                ])->save();
            }
        }

        // Skenario demo: satu barang habis, beberapa menipis, dan satu restok hari ini.
        $out = Item::where('sku', 'REM-003')->first();
        $out->movements()->create(['user_id' => $staff->id, 'type' => 'out', 'quantity' => -3, 'note' => 'Dipakai servis']);
        $low = Item::where('sku', 'OLI-001')->first();
        $low->movements()->create(['user_id' => $staff->id, 'type' => 'out', 'quantity' => -9, 'note' => 'Dipakai servis']);
        $restock = Item::where('sku', 'MSN-001')->first();
        $restock->movements()->create(['user_id' => $owner->id, 'supplier_id' => $restock->supplier_id, 'type' => 'in', 'quantity' => 20, 'note' => 'Restok dari supplier']);

        // Servis contoh (hanya memakai barang yang stoknya longgar).
        $desk = app(ServiceDesk::class);
        $bySku = Item::whereIn('sku', ['OLI-002', 'MSN-001', 'MSN-002', 'MSN-003', 'BAN-001', 'BAN-002', 'LST-002', 'TRN-001', 'TRN-003', 'LNY-001', 'BDY-001', 'MSN-004', 'LST-003', 'REM-002'])->get()->keyBy('sku');
        $customers = [
            ['Andi Saputra', '0812-1111-2201', 'Honda Beat 2020', 'B 3456 KLM', 'Servis rutin + ganti busi'],
            ['Siti Rahma', '0813-2222-3302', 'Yamaha Mio 2018', 'D 1288 ABC', 'Ganti ban dalam'],
            ['Budi Hartono', '0857-3333-4403', 'Honda Vario 125', 'B 7712 TXY', 'Ganti V-belt dan filter udara'],
            ['Dewi Anggraini', '0821-4444-5504', 'Suzuki Satria FU', 'F 2209 GH', 'Ganti rantai'],
            ['Rudi Kurniawan', '0878-5555-6605', 'Honda Supra X 125', 'B 5543 PQR', 'Kampas rem dan busi'],
        ];
        $recipes = [
            [['MSN-001', 1], ['OLI-002', 1]],
            [['BAN-001', 1]],
            [['TRN-003', 1], ['MSN-002', 1]],
            [['TRN-001', 1]],
            [['REM-002', 1], ['MSN-001', 1]],
        ];
        foreach (range(0, 11) as $n) {
            [$name, $phone, $vehicle, $plate, $complaint] = $customers[$n % 5];
            $lines = collect($recipes[$n % 5])->map(fn ($r) => ['item_id' => $bySku[$r[0]]->id, 'quantity' => $r[1]])->all();
            $desk->record([
                'customer_name' => $name, 'customer_phone' => $phone, 'vehicle' => $vehicle, 'plate' => $plate,
                'complaint' => $complaint, 'labor_fee' => 25000 + ($n % 4) * 10000, 'lines' => $lines,
            ], $n % 2 ? $staff : $owner, now()->subDays(11 - $n)->setTime(9 + $n % 7, 15));
        }

        // 100 servis tambahan agar grafik dashboard dan laporan terisi.
        $this->call(ServiceDemoSeeder::class);
    }
}
