<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Service;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika servis: mencatat servis (stok berkurang otomatis) dan membatalkannya
 * (stok dikembalikan lewat mutasi baru, riwayat lama tidak diubah).
 */
class ServiceDesk
{
    /**
     * @param  array{customer_name:string,customer_phone?:?string,vehicle?:?string,plate:string,complaint?:?string,labor_fee?:int|string|null,lines:array<int,array{item_id:int|string,quantity:int|string}>}  $data
     */
    public function record(array $data, User $user, ?CarbonInterface $at = null): Service
    {
        $at ??= now();

        // Gabungkan baris yang memilih barang sama.
        $wanted = [];
        foreach ($data['lines'] as $line) {
            $id = (int) $line['item_id'];
            $wanted[$id] = ($wanted[$id] ?? 0) + (int) $line['quantity'];
        }

        return DB::transaction(function () use ($data, $user, $at, $wanted) {
            $items = Item::lockForUpdate()->whereIn('id', array_keys($wanted))->get()->keyBy('id');

            $errors = [];
            foreach ($wanted as $id => $qty) {
                $item = $items[$id];
                $stock = (int) $item->movements()->sum('quantity');
                if ($qty > $stock) {
                    $errors['lines'] = "Stok {$item->name} tidak cukup. Tersedia {$stock} {$item->unit}, diminta {$qty}.";
                    break;
                }
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $service = Service::create([
                'number' => $this->nextNumber($at),
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'vehicle' => $data['vehicle'] ?? null,
                'plate' => self::normalizePlate($data['plate']),
                'complaint' => $data['complaint'] ?? null,
                'labor_fee' => (int) ($data['labor_fee'] ?? 0),
                'status' => 'done',
                'user_id' => $user->id,
            ]);
            $service->forceFill(['created_at' => $at, 'updated_at' => $at])->save();

            foreach ($wanted as $id => $qty) {
                $item = $items[$id];

                $service->lines()->create([
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'quantity' => $qty,
                    'unit_price' => $item->sell_price,
                    'unit_cost' => $item->buy_price,
                ]);

                (new StockMovement)->forceFill([
                    'item_id' => $item->id,
                    'user_id' => $user->id,
                    'service_id' => $service->id,
                    'type' => 'out',
                    'quantity' => -$qty,
                    'note' => "Servis {$service->number}",
                    'created_at' => $at,
                    'updated_at' => $at,
                ])->save();
            }

            return $service->load('lines');
        });
    }

    public function cancel(Service $service, User $user): Service
    {
        return DB::transaction(function () use ($service, $user) {
            $service = Service::lockForUpdate()->with('lines')->findOrFail($service->id);

            if ($service->is_canceled) {
                return $service;
            }

            foreach ($service->lines as $line) {
                if (! $line->item_id) {
                    continue; // barang sudah dihapus dari master
                }

                StockMovement::create([
                    'item_id' => $line->item_id,
                    'user_id' => $user->id,
                    'service_id' => $service->id,
                    'type' => 'in',
                    'quantity' => $line->quantity,
                    'note' => "Pembatalan servis {$service->number}",
                ]);
            }

            $service->update(['status' => 'canceled']);

            return $service;
        });
    }

    public static function normalizePlate(string $plate): string
    {
        return strtoupper(preg_replace('/\s+/', ' ', trim($plate)));
    }

    private function nextNumber(CarbonInterface $at): string
    {
        $prefix = 'SV-'.$at->format('ymd').'-';
        $count = Service::where('number', 'like', $prefix.'%')->count();

        return $prefix.str_pad((string) ($count + 1), 3, '0', STR_PAD_LEFT);
    }
}
