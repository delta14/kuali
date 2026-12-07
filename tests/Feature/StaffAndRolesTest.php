<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAndRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'mesero']);
    }

    protected function business(): Business
    {
        return Business::create(['name' => 'Negocio Staff', 'slug' => 'negocio-staff-'.uniqid(), 'is_active' => true]);
    }

    protected function admin(Business $business): User
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $user = User::factory()->create();
        $user->businesses()->attach($business->id, ['role_id' => $role->id, 'is_active' => true]);

        return $user;
    }

    protected function mesero(Business $business, array $overrides = [], bool $active = true): User
    {
        $role = Role::firstOrCreate(['name' => 'mesero']);
        $user = User::factory()->create($overrides);
        $user->businesses()->attach($business->id, ['role_id' => $role->id, 'is_active' => $active]);

        return $user;
    }

    protected function product(Business $business): Product
    {
        return Product::create([
            'business_id' => $business->id,
            'name' => 'Café americano',
            'price' => 45,
            'is_active' => true,
        ]);
    }

    public function test_mesero_can_log_in_with_email(): void
    {
        $business = $this->business();
        $mesero = $this->mesero($business);

        $response = $this->post('/login', [
            'email' => $mesero->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('mesero.home'));
    }

    public function test_mesero_can_log_in_with_phone(): void
    {
        $business = $this->business();
        $mesero = $this->mesero($business, ['phone' => '5511112222', 'email' => null]);

        $response = $this->post('/login', [
            'email' => '55 1111 2222',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('mesero.home'));
    }

    public function test_deactivated_mesero_cannot_log_in(): void
    {
        $business = $this->business();
        $mesero = $this->mesero($business, [], active: false);

        $this->post('/login', [
            'email' => $mesero->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_mesero_is_blocked_from_admin_only_routes(): void
    {
        $business = $this->business();
        $mesero = $this->mesero($business);

        $this->actingAs($mesero)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($mesero)->get(route('staff.index'))->assertForbidden();
        $this->actingAs($mesero)->get(route('reports.sales'))->assertForbidden();
    }

    public function test_mesero_can_access_orders_and_pos(): void
    {
        $business = $this->business();
        $mesero = $this->mesero($business);

        $this->actingAs($mesero)->get(route('orders.index'))->assertOk();
        $this->actingAs($mesero)->get(route('orders.pos'))->assertOk();
        $this->actingAs($mesero)->get(route('mesero.home'))->assertOk();
        $this->actingAs($mesero)->get(route('mesero.order.create'))->assertOk();
    }

    public function test_admin_can_access_both_admin_only_and_shared_routes(): void
    {
        $business = $this->business();
        $admin = $this->admin($business);

        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('staff.index'))->assertOk();
        $this->actingAs($admin)->get(route('orders.index'))->assertOk();
    }

    public function test_admin_can_create_and_manage_mesero_accounts(): void
    {
        $business = $this->business();
        $admin = $this->admin($business);

        $response = $this->actingAs($admin)->post(route('staff.store'), [
            'name' => 'Mesero Uno',
            'phone' => '5533334444',
            'password' => 'clave1234',
        ]);

        $response->assertRedirect(route('staff.index'));
        $this->assertDatabaseHas('users', ['phone' => '5533334444', 'name' => 'Mesero Uno']);

        $newMesero = User::where('phone', '5533334444')->first();
        $this->assertSame('mesero', $newMesero->roleNameInBusiness($business->id));

        $this->actingAs($admin)->patch(route('staff.toggle-active', $newMesero->id))
            ->assertRedirect(route('staff.index'));

        $this->assertFalse($newMesero->isActiveInBusiness($business->id));
    }

    public function test_staff_store_requires_email_or_phone(): void
    {
        $business = $this->business();
        $admin = $this->admin($business);

        $response = $this->actingAs($admin)->post(route('staff.store'), [
            'name' => 'Sin contacto',
            'password' => 'clave1234',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['name' => 'Sin contacto']);
    }

    public function test_pos_order_is_stamped_with_the_creating_user(): void
    {
        $business = $this->business();
        $admin = $this->admin($business);
        $product = $this->product($business);

        $this->actingAs($admin)->postJson(route('orders.pos.store'), [
            'items' => [
                ['product_id' => $product->id, 'qty' => 1, 'price' => (float) $product->price],
            ],
            'table_name' => 'Mostrador',
        ])->assertOk();

        $order = Order::first();
        $this->assertSame($admin->id, $order->user_id);
    }

    public function test_sales_report_breaks_down_totals_by_staff_member(): void
    {
        $business = $this->business();
        $admin = $this->admin($business);
        $mesero = $this->mesero($business);
        $product = $this->product($business);

        $orderByAdmin = Order::create([
            'business_id' => $business->id,
            'user_id' => $admin->id,
            'order_number' => 1,
            'table_name' => 'Mostrador',
            'status' => 'completed',
            'status_label' => 'Completado',
            'source' => 'counter',
            'subtotal' => 100,
            'total' => 100,
            'placed_at' => now(),
        ]);

        $orderByMesero = Order::create([
            'business_id' => $business->id,
            'user_id' => $mesero->id,
            'order_number' => 2,
            'table_name' => 'Mostrador',
            'status' => 'completed',
            'status_label' => 'Completado',
            'source' => 'counter',
            'subtotal' => 50,
            'total' => 50,
            'placed_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('reports.sales'));

        $response->assertOk();
        $response->assertViewHas('byStaff', function ($byStaff) use ($admin, $mesero) {
            $names = $byStaff->pluck('name')->all();

            return in_array($admin->name, $names, true) && in_array($mesero->name, $names, true);
        });
    }

    public function test_check_new_orders_with_mine_only_scopes_late_orders_to_the_requesting_mesero(): void
    {
        $business = $this->business();
        $meseroA = $this->mesero($business);
        $meseroB = $this->mesero($business);

        // t1: momento de la primera consulta ("poll") del panel. Los pedidos
        // llevan 9 minutos levantados en ese instante, es decir, aún no están
        // atrasados (umbral: 10 min).
        $t1 = now();

        $orderA = Order::create([
            'business_id' => $business->id,
            'user_id' => $meseroA->id,
            'order_number' => 1,
            'table_name' => 'Mesa 1',
            'status' => 'pending',
            'status_label' => 'En proceso',
            'source' => 'counter',
            'subtotal' => 100,
            'total' => 100,
            'placed_at' => $t1->copy()->subMinutes(9),
        ]);

        Order::create([
            'business_id' => $business->id,
            'user_id' => $meseroB->id,
            'order_number' => 2,
            'table_name' => 'Mesa 2',
            'status' => 'pending',
            'status_label' => 'En proceso',
            'source' => 'counter',
            'subtotal' => 100,
            'total' => 100,
            'placed_at' => $t1->copy()->subMinutes(9),
        ]);

        // Primera llamada de meseroA: fija los cursores de "nuevo"/"atrasado".
        $init = $this->actingAs($meseroA)
            ->get(route('orders.check-new', ['mine' => 1]));
        $init->assertOk();
        $lateCheckedAt = $init->json('late_checked_at');
        $since = $init->json('since');

        // Dos minutos más: ambos pedidos ya cruzaron el umbral de 10 min.
        \Illuminate\Support\Carbon::setTestNow($t1->copy()->addMinutes(2));

        $response = $this->actingAs($meseroA)
            ->get(route('orders.check-new', ['mine' => 1, 'since' => $since, 'late_checked_at' => $lateCheckedAt]));

        \Illuminate\Support\Carbon::setTestNow();

        $response->assertOk();
        $lateOrderIds = collect($response->json('late_orders'))->pluck('id')->all();

        $this->assertContains($orderA->id, $lateOrderIds);
        $this->assertCount(1, $lateOrderIds);
    }

    public function test_check_new_orders_with_mine_only_scopes_closed_tabs_to_the_requesting_mesero(): void
    {
        $business = $this->business();
        $meseroA = $this->mesero($business);
        $meseroB = $this->mesero($business);

        $tabA = \App\Models\Tab::create([
            'business_id' => $business->id,
            'customer_name' => 'Mesa A',
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $tabB = \App\Models\Tab::create([
            'business_id' => $business->id,
            'customer_name' => 'Mesa B',
            'status' => 'open',
            'opened_at' => now(),
        ]);

        Order::create([
            'business_id' => $business->id,
            'user_id' => $meseroA->id,
            'tab_id' => $tabA->id,
            'order_number' => 1,
            'table_name' => 'Mesa A',
            'status' => 'pending',
            'status_label' => 'En proceso',
            'source' => 'counter',
            'subtotal' => 100,
            'total' => 100,
            'placed_at' => now(),
        ]);

        Order::create([
            'business_id' => $business->id,
            'user_id' => $meseroB->id,
            'tab_id' => $tabB->id,
            'order_number' => 2,
            'table_name' => 'Mesa B',
            'status' => 'pending',
            'status_label' => 'En proceso',
            'source' => 'counter',
            'subtotal' => 100,
            'total' => 100,
            'placed_at' => now(),
        ]);

        // meseroA fija sus cursores antes de que se cierre cualquier cuenta.
        $init = $this->actingAs($meseroA)->get(route('orders.check-new', ['mine' => 1]));
        $init->assertOk();
        $since = $init->json('since');
        $lateCheckedAt = $init->json('late_checked_at');

        \Illuminate\Support\Carbon::setTestNow(now()->addSeconds(2));

        // Un admin (o cualquier usuario con permiso) cierra ambas cuentas.
        $admin = $this->admin($business);
        $this->actingAs($admin)->postJson(route('orders.tabs.close', $tabA->id))->assertOk();
        $this->actingAs($admin)->postJson(route('orders.tabs.close', $tabB->id))->assertOk();

        $response = $this->actingAs($meseroA)
            ->get(route('orders.check-new', ['mine' => 1, 'since' => $since, 'late_checked_at' => $lateCheckedAt]));

        \Illuminate\Support\Carbon::setTestNow();

        $response->assertOk();
        $closedTabIds = collect($response->json('closed_tabs'))->pluck('id')->all();

        $this->assertContains($tabA->id, $closedTabIds);
        $this->assertCount(1, $closedTabIds);
    }
}
