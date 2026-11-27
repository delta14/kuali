<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Business;
use App\Models\Role;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class POSAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Business $business;
    protected Role $role;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->role = Role::create([
            'name' => 'admin',
            'description' => 'Administrador del negocio',
        ]);

        $this->business = Business::create([
            'name' => 'Restaurante Kuali Premium',
            'slug' => 'restaurante-kuali-premium',
            'email_contact' => 'contacto@kuali-premium.com',
            'phone' => '999-888-7777',
            'address' => 'Av. Premium 456',
            'plan' => 'pro',
            'is_active' => true,
        ]);

        $this->user->businesses()->attach($this->business->id, [
            'role_id' => $this->role->id,
            'is_active' => true,
        ]);
    }

    public function test_pos_view_renders_correctly_for_authorized_user(): void
    {
        // Crear una categoría de ejemplo con productos para que se renderice el catálogo
        $category = Category::create([
            'business_id' => $this->business->id,
            'name' => 'Bebidas Frías',
            'is_active' => true,
        ]);

        $product = $category->products()->create([
            'business_id' => $this->business->id,
            'name' => 'Limonada Mineral',
            'description' => 'Deliciosa limonada fresca con agua mineral',
            'price' => 45.00,
            'is_active' => true,
        ]);

        $response = $this
            ->actingAs($this->user)
            ->get(route('orders.pos'));

        $response->assertOk();
        $response->assertViewHas('categories');
        $response->assertSee('Caja Registradora POS');
        $response->assertSee('Bebidas Frías');
        $response->assertSee('Limonada Mineral');
        $response->assertSee('$45.00');
    }

    public function test_sales_report_view_renders_correctly_for_authorized_user(): void
    {
        $response = $this
            ->actingAs($this->user)
            ->get(route('reports.sales'));

        $response->assertOk();
        $response->assertViewHas('business');
        $response->assertViewHas('from');
        $response->assertViewHas('to');
        $response->assertViewHas('totalSales');
        $response->assertViewHas('totalOrders');
        $response->assertViewHas('avgTicket');
        $response->assertViewHas('bySource');
        $response->assertViewHas('byType');
        $response->assertViewHas('topProducts');

        $response->assertSee('Reportes y Rendimiento');
        $response->assertSee('Ventas Totales');
        $response->assertSee('Pedidos Completados');
        $response->assertSee('Ticket Promedio');
    }

    public function test_public_menu_view_renders_correctly(): void
    {
        $category = Category::create([
            'business_id' => $this->business->id,
            'name' => 'Bebidas Frías',
            'is_active' => true,
        ]);

        $product = $category->products()->create([
            'business_id' => $this->business->id,
            'name' => 'Limonada Mineral',
            'description' => 'Deliciosa limonada fresca con agua mineral',
            'price' => 45.00,
            'is_active' => true,
        ]);

        $response = $this->get(route('public.menu.show', ['slug' => $this->business->slug]));

        $response->assertOk();
        $response->assertViewHas('business');
        $response->assertViewHas('categories');
        $response->assertSee('Restaurante Kuali Premium');
        $response->assertSee('Bebidas Frías');
        $response->assertSee('Limonada Mineral');
        $response->assertSee('$45.00');
    }

    public function test_check_new_orders_endpoint_works(): void
    {
        // 1. Crear un primer pedido (inicialización)
        $order1 = \App\Models\Order::create([
            'business_id' => $this->business->id,
            'status' => 'pending',
            'source' => 'qr',
            'subtotal' => 150.00,
            'total' => 150.00,
            'customer_name' => 'Juan Perez',
            'placed_at' => now(),
        ]);

        // La primera petición (sin "since") debe inicializar el cursor sin reportar nada,
        // aunque ya exista un pedido previo a que el panel estuviera abierto.
        $response = $this
            ->actingAs($this->user)
            ->get(route('orders.check-new'));

        $response->assertOk();
        $response->assertJson([
            'ok' => true,
            'has_new' => false,
            'orders' => []
        ]);

        $since1 = $response->json('since');

        // Los timestamps de MySQL/sqlite tienen resolución de 1 segundo; sin
        // avanzar el reloj de prueba, order2 podría guardarse con el mismo
        // updated_at que el cursor "since1" y el ">" no lo detectaría.
        \Illuminate\Support\Carbon::setTestNow(now()->addSeconds(2));

        // 2. Crear un segundo pedido nuevo posterior
        $order2 = \App\Models\Order::create([
            'business_id' => $this->business->id,
            'status' => 'pending',
            'source' => 'qr',
            'subtotal' => 200.00,
            'total' => 200.00,
            'customer_name' => 'Maria Lopez',
            'placed_at' => now(),
        ]);

        // La segunda petición con since = $since1 debe detectar el nuevo pedido $order2
        $response2 = $this
            ->actingAs($this->user)
            ->get(route('orders.check-new', ['since' => $since1]));

        $response2->assertOk();
        $response2->assertJson([
            'ok' => true,
            'has_new' => true,
        ]);

        $response2->assertJsonFragment([
            'id' => $order2->id,
            'customer_name' => 'Maria Lopez',
            'total' => 200.00,
        ]);

        $since2 = $response2->json('since');

        // 3. Si volvemos a consultar con el since actualizado, no debe reportar nada nuevo
        $response3 = $this
            ->actingAs($this->user)
            ->get(route('orders.check-new', ['since' => $since2]));

        \Illuminate\Support\Carbon::setTestNow();

        $response3->assertOk();
        $response3->assertJson([
            'ok' => true,
            'has_new' => false,
            'orders' => []
        ]);
    }

    public function test_check_new_orders_endpoint_also_detects_counter_and_mesero_orders(): void
    {
        // Pedido inicial (mostrador/POS) para fijar el cursor antes de abrir el panel.
        \App\Models\Order::create([
            'business_id' => $this->business->id,
            'status' => 'pending',
            'source' => 'counter',
            'subtotal' => 80.00,
            'total' => 80.00,
            'customer_name' => 'Cliente mostrador',
            'placed_at' => now(),
        ]);

        $response = $this
            ->actingAs($this->user)
            ->get(route('orders.check-new'));

        $response->assertOk();
        $response->assertJson([
            'ok' => true,
            'has_new' => false,
            'orders' => []
        ]);

        $since1 = $response->json('since');

        \Illuminate\Support\Carbon::setTestNow(now()->addSeconds(2));

        // Pedido levantado por un mesero desde el flujo móvil (mismo "source"
        // que el POS: 'counter'). Debe detectarse igual que uno de QR.
        $order2 = \App\Models\Order::create([
            'business_id' => $this->business->id,
            'status' => 'pending',
            'source' => 'counter',
            'subtotal' => 220.00,
            'total' => 220.00,
            'customer_name' => 'Mesa 4',
            'placed_at' => now(),
        ]);

        $response2 = $this
            ->actingAs($this->user)
            ->get(route('orders.check-new', ['since' => $since1]));

        \Illuminate\Support\Carbon::setTestNow();

        $response2->assertOk();
        $response2->assertJson([
            'ok' => true,
            'has_new' => true,
        ]);

        $response2->assertJsonFragment([
            'id' => $order2->id,
            'customer_name' => 'Mesa 4',
            'total' => 220.00,
        ]);
    }

    public function test_check_new_orders_endpoint_detects_a_just_closed_tab(): void
    {
        $tab = \App\Models\Tab::create([
            'business_id' => $this->business->id,
            'customer_name' => 'Mesa 7',
            'status' => 'open',
            'opened_at' => now(),
        ]);

        \App\Models\Order::create([
            'business_id' => $this->business->id,
            'tab_id' => $tab->id,
            'status' => 'pending',
            'source' => 'qr',
            'subtotal' => 120.00,
            'total' => 120.00,
            'customer_name' => 'Mesa 7',
            'placed_at' => now(),
        ]);

        // Primera llamada: fija los cursores (sin "since" aún no hay nada que reportar).
        $init = $this->actingAs($this->user)->get(route('orders.check-new'));
        $init->assertOk();
        $since = $init->json('since');
        $lateCheckedAt = $init->json('late_checked_at');

        \Illuminate\Support\Carbon::setTestNow(now()->addSeconds(2));

        $this->actingAs($this->user)
            ->postJson(route('orders.tabs.close', $tab->id))
            ->assertOk();

        $response = $this->actingAs($this->user)
            ->get(route('orders.check-new', ['since' => $since, 'late_checked_at' => $lateCheckedAt]));

        \Illuminate\Support\Carbon::setTestNow();

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $tab->id,
            'customer_name' => 'Mesa 7',
            'total' => 120.00,
        ]);

        $closedTabIds = collect($response->json('closed_tabs'))->pluck('id')->all();
        $this->assertContains($tab->id, $closedTabIds);

        // Una segunda consulta con el cursor ya avanzado no debe repetir el aviso.
        $nextLateCheckedAt = $response->json('late_checked_at');
        $nextSince = $response->json('since');

        $response2 = $this->actingAs($this->user)
            ->get(route('orders.check-new', ['since' => $nextSince, 'late_checked_at' => $nextLateCheckedAt]));

        $response2->assertOk();
        $this->assertSame([], $response2->json('closed_tabs'));
    }
}

