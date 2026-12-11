<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServicePayment;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Membuat data contoh untuk status servis dan pembayaran (untuk showcase):
 *   php artisan db:seed --class=ServiceFlowDemoSeeder
 *
 * - 3 servis terbaru: Menunggu, 3 berikutnya: Dikerjakan (satu dengan uang muka).
 * - Sisanya Selesai: sekitar 72% lunas, 12% baru dibayar sebagian, 16% belum dibayar.
 * - Pembayaran lama pada servis yang tidak dibatalkan diganti. Aman dijalankan ulang:
 *   kalau sudah ada servis berstatus Menunggu/Dikerjakan, seeder dilewati.
 */
class ServiceFlowDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Service::whereIn('status', ['waiting', 'working'])->exists()) {
            $this->command?->info('Sudah ada servis dalam antrian; seeder dilewati.');

            return;
        }

        $services = Service::with('lines')->where('status', '!=', 'canceled')->orderByDesc('created_at')->orderByDesc('id')->get();
        if ($services->isEmpty()) {
            return;
        }

        $owner = User::where('email', 'owner@bengkel.test')->first() ?? User::orderBy('id')->first();
        mt_srand(20261211);

        ServicePayment::whereIn('service_id', $services->pluck('id'))->delete();

        foreach ($services as $i => $service) {
            if ($i < 3) {
                $service->update(['status' => 'waiting']);

                continue;
            }

            if ($i < 6) {
                $service->update(['status' => 'working']);
                if ($i === 3 && $service->total > 0) {
                    $this->pay($service, (int) (round($service->total * 0.3 / 1000) * 1000) ?: $service->total, $owner);
                }

                continue;
            }

            if ($service->status !== 'done') {
                $service->update(['status' => 'done']);
            }

            $roll = mt_rand(1, 100);
            if ($service->total <= 0 || $roll > 84) {
                continue; // belum dibayar
            }

            $amount = $roll <= 72 ? $service->total : max(1000, (int) (round($service->total * mt_rand(40, 70) / 100 / 1000) * 1000));
            $this->pay($service, min($amount, $service->total), $owner);
        }

        $this->command?->info('Status dan pembayaran contoh dibuat untuk '.$services->count().' servis.');
    }

    private function pay(Service $service, int $amount, ?User $user): void
    {
        $methods = ['cash', 'cash', 'cash', 'cash', 'cash', 'cash', 'transfer', 'transfer', 'qris', 'qris'];
        $at = $service->created_at->copy()->addMinutes(mt_rand(20, 180));
        if ($at->isFuture()) {
            $at = now();
        }

        (new ServicePayment)->forceFill([
            'service_id' => $service->id,
            'user_id' => $user?->id,
            'amount' => $amount,
            'method' => $methods[mt_rand(0, count($methods) - 1)],
            'paid_at' => $at,
            'created_at' => $at,
            'updated_at' => $at,
        ])->save();
    }
}
