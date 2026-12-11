<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Service;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ServiceDesk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Laporan: pendapatan, uang diterima, piutang, ekspor. */
class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'is_active' => true])->save();

        return $u;
    }

    /** @return array{0:User,1:Service,2:Service} satu servis lunas (125.000) dan satu belum lunas (sisa 75.000) */
    private function seedServices(): array
    {
        $owner = $this->user('owner');
        $item = Item::create(['sku' => 'R-1', 'name' => 'Oli', 'category' => 'Oli', 'unit' => 'pcs', 'buy_price' => 30000, 'sell_price' => 50000, 'min_stock' => 1]);
        (new StockMovement)->forceFill(['item_id' => $item->id, 'type' => 'in', 'quantity' => 20, 'note' => 'awal'])->save();

        $desk = app(ServiceDesk::class);
        $data = fn (string $plate) => ['customer_name' => 'Budi', 'plate' => $plate, 'labor_fee' => 25000, 'status' => 'done', 'lines' => [['item_id' => $item->id, 'quantity' => 2]]];

        $paid = $desk->record($data('B 1 A') + ['paid' => 125000, 'method' => 'transfer'], $owner);
        $debt = $desk->record($data('B 2 A') + ['paid' => 50000, 'method' => 'cash'], $owner);

        return [$owner, $paid, $debt];
    }

    public function test_report_numbers(): void
    {
        [$owner] = $this->seedServices();

        $res = $this->actingAs($owner)->get(route('reports.index', ['from' => now()->subDay()->format('Y-m-d'), 'to' => now()->format('Y-m-d')]));

        $res->assertOk();
        $this->assertSame(2, $res->viewData('summary')['services']);
        $this->assertSame(250000, $res->viewData('summary')['revenue']);
        $this->assertSame(175000, $res->viewData('receivedTotal'));   // 125.000 + 50.000
        $this->assertSame(75000, $res->viewData('receivableTotal'));  // sisa servis kedua
        $this->assertSame(125000, (int) $res->viewData('received')->get('transfer')->total);
        $res->assertSee('Piutang');
    }

    public function test_canceled_service_is_not_counted(): void
    {
        $owner = $this->user('owner');
        $item = Item::create(['sku' => 'R-2', 'name' => 'Busi', 'category' => 'Mesin', 'unit' => 'pcs', 'buy_price' => 10000, 'sell_price' => 20000, 'min_stock' => 1]);
        (new StockMovement)->forceFill(['item_id' => $item->id, 'type' => 'in', 'quantity' => 5, 'note' => 'awal'])->save();
        $desk = app(ServiceDesk::class);
        $service = $desk->record(['customer_name' => 'Siti', 'plate' => 'D 1 B', 'labor_fee' => 0, 'status' => 'done', 'lines' => [['item_id' => $item->id, 'quantity' => 1]]], $owner);
        $desk->cancel($service, $owner);

        $res = $this->actingAs($owner)->get(route('reports.index'));

        $this->assertSame(0, $res->viewData('summary')['services']);
        $this->assertSame(0, $res->viewData('receivableTotal'));
    }

    public function test_staff_cannot_open_reports_and_presets_work(): void
    {
        $this->actingAs($this->user('staff'))->get(route('reports.index'))->assertForbidden();

        $owner = $this->user('owner');
        $this->actingAs($owner)->get(route('reports.index', ['from' => '2025-01-01', 'to' => '2025-12-31']))->assertOk();
        $this->actingAs($owner)->get(route('reports.index', ['from' => 'ngawur']))->assertOk();
    }

    public function test_export_services_has_payment_columns_and_status_labels(): void
    {
        [$owner] = $this->seedServices();

        $csv = $this->actingAs($owner)
            ->get(route('reports.export.services', ['from' => now()->subDay()->format('Y-m-d'), 'to' => now()->format('Y-m-d')]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Dibayar', $csv);
        $this->assertStringContainsString('Sisa tagihan', $csv);
        $this->assertStringContainsString('Selesai', $csv);
        $this->assertStringContainsString(',125000,0,Selesai', $csv);  // lunas
        $this->assertStringContainsString(',50000,75000,Selesai', $csv); // sisa 75.000
    }
}
