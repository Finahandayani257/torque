<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Service;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ServiceDesk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Status servis bertahap dan pembayaran. */
class ServiceFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'owner'): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'is_active' => true])->save();

        return $u;
    }

    private function item(int $stock = 10): Item
    {
        $item = Item::create(['sku' => 'T-'.uniqid(), 'name' => 'Oli', 'category' => 'Oli', 'unit' => 'pcs', 'buy_price' => 30000, 'sell_price' => 50000, 'min_stock' => 2]);
        (new StockMovement)->forceFill(['item_id' => $item->id, 'type' => 'in', 'quantity' => $stock, 'note' => 'awal'])->save();

        return $item;
    }

    private function service(User $by, int $labor = 25000, int $qty = 2, ?string $status = null): Service
    {
        $item = $this->item();

        return app(ServiceDesk::class)->record([
            'customer_name' => 'Budi', 'plate' => 'b 1234 xy', 'labor_fee' => $labor, 'status' => $status,
            'lines' => [['item_id' => $item->id, 'quantity' => $qty]],
        ], $by);
    }

    public function test_new_service_starts_as_waiting_and_reduces_stock(): void
    {
        $service = $this->service($this->user());

        $this->assertSame('waiting', $service->status);
        $this->assertSame(125000, $service->total); // 2 x 50.000 + 25.000
        $this->assertSame(8, (int) StockMovement::where('item_id', $service->lines->first()->item_id)->sum('quantity'));
    }

    public function test_status_moves_forward_only(): void
    {
        $desk = app(ServiceDesk::class);
        $service = $this->service($this->user());

        $service = $desk->advance($service, 'working');
        $this->assertSame('working', $service->status);

        $this->expectException(ValidationException::class);
        $desk->advance($service, 'working'); // tidak boleh mengulang
    }

    public function test_cannot_go_back_from_done(): void
    {
        $desk = app(ServiceDesk::class);
        $service = $desk->advance($this->service($this->user()), 'done');

        $this->expectException(ValidationException::class);
        $desk->advance($service, 'working');
    }

    public function test_partial_then_full_payment_and_overpay_rejected(): void
    {
        $desk = app(ServiceDesk::class);
        $user = $this->user();
        $service = $this->service($user);

        $desk->pay($service, 50000, 'cash', $user);
        $service = $service->fresh(['lines', 'payments']);
        $this->assertSame('partial', $service->payment_state);
        $this->assertSame(75000, $service->balance);

        try {
            $desk->pay($service, 80000, 'transfer', $user);
            $this->fail('Pembayaran melebihi sisa seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        $desk->pay($service, 75000, 'qris', $user);
        $this->assertSame('paid', $service->fresh(['lines', 'payments'])->payment_state);
    }

    public function test_down_payment_on_create_and_too_much_is_rejected(): void
    {
        $user = $this->user();
        $item = $this->item();
        $data = ['customer_name' => 'Siti', 'plate' => 'D 1 A', 'labor_fee' => 10000, 'lines' => [['item_id' => $item->id, 'quantity' => 1]], 'paid' => 20000, 'method' => 'transfer'];

        $service = app(ServiceDesk::class)->record($data, $user);
        $this->assertSame(20000, $service->fresh('payments')->paid_total);

        $this->expectException(ValidationException::class);
        app(ServiceDesk::class)->record(array_merge($data, ['paid' => 999999]), $user);
    }

    public function test_service_with_payment_cannot_be_canceled(): void
    {
        $desk = app(ServiceDesk::class);
        $user = $this->user();
        $service = $this->service($user);
        $desk->pay($service, 10000, 'cash', $user);

        $this->expectException(ValidationException::class);
        $desk->cancel($service, $user);
    }

    public function test_cancel_without_payment_returns_stock(): void
    {
        $desk = app(ServiceDesk::class);
        $user = $this->user();
        $service = $this->service($user);
        $itemId = $service->lines->first()->item_id;

        $desk->cancel($service, $user);

        $this->assertSame(10, (int) StockMovement::where('item_id', $itemId)->sum('quantity'));
        $this->assertSame('canceled', $service->fresh()->status);
    }

    public function test_unpaid_scope_and_http_flow(): void
    {
        $owner = $this->user();
        $staff = $this->user('staff');
        $service = $this->service($owner);
        $this->assertSame(1, Service::unpaid()->count());

        $this->actingAs($staff)->post(route('services.status', $service), ['status' => 'working'])->assertRedirect();
        $this->assertSame('working', $service->fresh()->status);

        $this->actingAs($staff)->post(route('services.pay', $service), ['amount' => 125000, 'method' => 'cash'])->assertRedirect();
        $this->assertSame(0, Service::unpaid()->count());

        $this->actingAs($staff)->get(route('services.show', $service))->assertOk()->assertSee('Lunas');
        $this->actingAs($staff)->get(route('services.index', ['payment' => 'unpaid']))->assertOk();
        $this->actingAs($owner)->get(route('dashboard'))->assertOk()->assertSee('BELUM LUNAS');
    }

    public function test_only_owner_can_delete_payment(): void
    {
        $owner = $this->user();
        $staff = $this->user('staff');
        $service = $this->service($owner);
        $payment = app(ServiceDesk::class)->pay($service, 10000, 'cash', $owner);

        $this->actingAs($staff)->delete(route('services.payments.destroy', [$service, $payment]))->assertForbidden();
        $this->actingAs($owner)->delete(route('services.payments.destroy', [$service, $payment]))->assertRedirect();
        $this->assertDatabaseMissing('service_payments', ['id' => $payment->id]);
    }

    public function test_chart_periods_render(): void
    {
        $owner = $this->user();
        foreach (['14-hari', 'bulan-lalu', 'tahun-lalu', 'ngawur'] as $p) {
            $this->actingAs($owner)->get(route('dashboard', ['periode' => $p]))->assertOk();
        }
    }
}
