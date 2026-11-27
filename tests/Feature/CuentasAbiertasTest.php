<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\Tab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CuentasAbiertasTest extends TestCase
{
    use RefreshDatabase;

    protected function createBusinessAdmin(Business $business): User
    {
        $role = Role::firstOrCreate(['name' => 'admin']);

        $user = User::factory()->create();
        $user->businesses()->attach($business->id, ['role_id' => $role->id, 'is_active' => true]);

        return $user;
    }

    protected function createProduct(Business $business): Product
    {
        return Product::create([
            'business_id' => $business->id,
            'name' => 'Café americano',
            'price' => 45,
            'is_active' => true,
        ]);
    }

    protected function posPayload(Product $product, array $overrides = []): array
    {
        return array_merge([
            'items' => [
                ['product_id' => $product->id, 'qty' => 1, 'price' => (float) $product->price],
            ],
            'table_name' => 'Mostrador',
        ], $overrides);
    }

    public function test_storing_a_pos_order_with_customer_data_opens_a_tab(): void
    {
        $business = Business::create(['name' => 'Negocio Tabs A', 'slug' => 'negocio-tabs-a', 'is_active' => true]);
        $admin = $this->createBusinessAdmin($business);
        $product = $this->createProduct($business);

        $response = $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'Arley Pérez',
            'customer_phone' => '5500001111',
        ]));

        $response->assertOk();
        $response->assertJson(['ok' => true]);

        $this->assertDatabaseCount('tabs', 1);

        $tab = Tab::first();
        $this->assertSame('Arley Pérez', $tab->customer_name);
        $this->assertSame('5500001111', $tab->customer_phone);
        $this->assertSame('open', $tab->status);

        $order = Order::first();
        $this->assertSame($tab->id, $order->tab_id);
    }

    public function test_a_second_round_for_the_same_phone_merges_into_the_same_tab(): void
    {
        $business = Business::create(['name' => 'Negocio Tabs B', 'slug' => 'negocio-tabs-b', 'is_active' => true]);
        $admin = $this->createBusinessAdmin($business);
        $product = $this->createProduct($business);

        $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'Arley Pérez',
            'customer_phone' => '5500001111',
        ]))->assertOk();

        // Segunda ronda: mismo teléfono, nombre escrito distinto — debe
        // seguir fusionando por teléfono.
        $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'arley perez',
            'customer_phone' => '5500001111',
        ]))->assertOk();

        $this->assertDatabaseCount('tabs', 1);
        $this->assertDatabaseCount('orders', 2);

        $tab = Tab::first();
        $this->assertSame(2, $tab->orders()->count());
        $this->assertEquals(90.0, (float) $tab->orders()->sum('total'));
    }

    public function test_a_second_round_for_the_same_name_without_phone_merges_into_the_same_tab(): void
    {
        $business = Business::create(['name' => 'Negocio Tabs C', 'slug' => 'negocio-tabs-c', 'is_active' => true]);
        $admin = $this->createBusinessAdmin($business);
        $product = $this->createProduct($business);

        $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'Juan Sin Teléfono',
        ]))->assertOk();

        $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'JUAN SIN TELÉFONO',
        ]))->assertOk();

        $this->assertDatabaseCount('tabs', 1);
        $this->assertDatabaseCount('orders', 2);
    }

    public function test_orders_without_customer_name_do_not_open_a_tab(): void
    {
        $business = Business::create(['name' => 'Negocio Tabs D', 'slug' => 'negocio-tabs-d', 'is_active' => true]);
        $admin = $this->createBusinessAdmin($business);
        $product = $this->createProduct($business);

        $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product))->assertOk();

        $this->assertDatabaseCount('tabs', 0);
        $this->assertNull(Order::first()->tab_id);
    }

    public function test_tabs_from_another_business_are_not_mixed_in(): void
    {
        $businessA = Business::create(['name' => 'Negocio Tabs E', 'slug' => 'negocio-tabs-e', 'is_active' => true]);
        $businessB = Business::create(['name' => 'Negocio Tabs F', 'slug' => 'negocio-tabs-f', 'is_active' => true]);

        $adminA = $this->createBusinessAdmin($businessA);
        $adminB = $this->createBusinessAdmin($businessB);

        $productA = $this->createProduct($businessA);
        $productB = $this->createProduct($businessB);

        $this->actingAs($adminA)->postJson(route('orders.pos.store'), $this->posPayload($productA, [
            'customer_name' => 'Cliente Compartido',
            'customer_phone' => '5511112222',
        ]))->assertOk();

        $this->actingAs($adminB)->postJson(route('orders.pos.store'), $this->posPayload($productB, [
            'customer_name' => 'Cliente Compartido',
            'customer_phone' => '5511112222',
        ]))->assertOk();

        $this->assertDatabaseCount('tabs', 2);
    }

    public function test_the_orders_index_lists_open_tabs_when_filtering_by_tabs(): void
    {
        $business = Business::create(['name' => 'Negocio Tabs G', 'slug' => 'negocio-tabs-g', 'is_active' => true]);
        $admin = $this->createBusinessAdmin($business);
        $product = $this->createProduct($business);

        $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'Cliente Visible',
            'customer_phone' => '5500009999',
        ]))->assertOk();

        $response = $this->actingAs($admin)->get(route('orders.index', ['status' => 'tabs']));

        $response->assertOk();
        $response->assertSee('Cliente Visible');
    }

    public function test_search_tabs_endpoint_finds_by_name_or_phone(): void
    {
        $business = Business::create(['name' => 'Negocio Tabs H', 'slug' => 'negocio-tabs-h', 'is_active' => true]);
        $admin = $this->createBusinessAdmin($business);
        $product = $this->createProduct($business);

        $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'Maria Fernanda',
            'customer_phone' => '5533334444',
        ]))->assertOk();

        $byName = $this->actingAs($admin)->getJson(route('orders.tabs.search', ['q' => 'Maria']));
        $byName->assertOk();
        $byName->assertJsonCount(1, 'tabs');
        $byName->assertJsonPath('tabs.0.customer_phone', '5533334444');

        $byPhone = $this->actingAs($admin)->getJson(route('orders.tabs.search', ['q' => '3334']));
        $byPhone->assertOk();
        $byPhone->assertJsonCount(1, 'tabs');
    }

    public function test_closing_a_tab_completes_all_its_pending_rounds_and_returns_whatsapp_link(): void
    {
        $business = Business::create(['name' => 'Negocio Tabs I', 'slug' => 'negocio-tabs-i', 'is_active' => true]);
        $admin = $this->createBusinessAdmin($business);
        $product = $this->createProduct($business);

        $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'Cliente WhatsApp',
            'customer_phone' => '5544443333',
        ]))->assertOk();

        $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'Cliente WhatsApp',
            'customer_phone' => '5544443333',
        ]))->assertOk();

        $tab = Tab::first();
        $this->assertSame(2, $tab->orders()->count());
        $this->assertTrue($tab->orders()->where('status', '!=', 'completed')->exists());

        $response = $this->actingAs($admin)->postJson(route('orders.tabs.close', $tab));

        $response->assertOk();
        $response->assertJson(['ok' => true]);
        $response->assertJsonPath('whatsapp_url', fn ($url) => str_contains($url, '5544443333') || str_contains($url, '525544443333'));

        $tab->refresh();
        $this->assertSame('closed', $tab->status);
        $this->assertNotNull($tab->closed_at);
        $this->assertSame(0, $tab->orders()->where('status', '!=', 'completed')->count());
    }

    public function test_closing_an_already_closed_tab_is_rejected(): void
    {
        $business = Business::create(['name' => 'Negocio Tabs J', 'slug' => 'negocio-tabs-j', 'is_active' => true]);
        $admin = $this->createBusinessAdmin($business);
        $product = $this->createProduct($business);

        $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'Cliente Repetido',
            'customer_phone' => '5566667777',
        ]))->assertOk();

        $tab = Tab::first();

        $this->actingAs($admin)->postJson(route('orders.tabs.close', $tab))->assertOk();

        $response = $this->actingAs($admin)->postJson(route('orders.tabs.close', $tab));

        $response->assertStatus(422);
        $response->assertJson(['ok' => false]);
    }

    public function test_pos_order_rejects_a_phone_that_is_not_10_digits(): void
    {
        $business = Business::create(['name' => 'Negocio Tabs M', 'slug' => 'negocio-tabs-m', 'is_active' => true]);
        $admin = $this->createBusinessAdmin($business);
        $product = $this->createProduct($business);

        $tooShort = $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'Cliente Corto',
            'customer_phone' => '55123',
        ]));
        $tooShort->assertStatus(422);
        $tooShort->assertJsonValidationErrors('customer_phone');

        $tooLong = $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'Cliente Largo',
            'customer_phone' => '551234567890',
        ]));
        $tooLong->assertStatus(422);
        $tooLong->assertJsonValidationErrors('customer_phone');

        $this->assertDatabaseCount('tabs', 0);
    }

    public function test_pos_order_normalizes_a_phone_with_spaces_and_dashes_to_10_digits(): void
    {
        $business = Business::create(['name' => 'Negocio Tabs N', 'slug' => 'negocio-tabs-n', 'is_active' => true]);
        $admin = $this->createBusinessAdmin($business);
        $product = $this->createProduct($business);

        $response = $this->actingAs($admin)->postJson(route('orders.pos.store'), $this->posPayload($product, [
            'customer_name' => 'Cliente Formateado',
            'customer_phone' => '55-4765 5580',
        ]));

        $response->assertOk();

        $tab = Tab::first();
        $this->assertSame('5547655580', $tab->customer_phone);
    }

    public function test_business_settings_rejects_a_phone_that_is_not_10_digits(): void
    {
        $business = Business::create(['name' => 'Negocio Tabs O', 'slug' => 'negocio-tabs-o', 'is_active' => true]);
        $admin = $this->createBusinessAdmin($business);

        $response = $this->actingAs($admin)->from(route('settings.edit'))->put(route('settings.update'), [
            'name' => $business->name,
            'phone' => '12345',
        ]);

        $response->assertSessionHasErrors('phone');
    }

    public function test_admin_cannot_close_a_tab_from_another_business(): void
    {
        $businessA = Business::create(['name' => 'Negocio Tabs K', 'slug' => 'negocio-tabs-k', 'is_active' => true]);
        $businessB = Business::create(['name' => 'Negocio Tabs L', 'slug' => 'negocio-tabs-l', 'is_active' => true]);

        $adminA = $this->createBusinessAdmin($businessA);
        $adminB = $this->createBusinessAdmin($businessB);
        $productA = $this->createProduct($businessA);

        $this->actingAs($adminA)->postJson(route('orders.pos.store'), $this->posPayload($productA, [
            'customer_name' => 'Cliente Ajeno',
            'customer_phone' => '5588889999',
        ]))->assertOk();

        $foreignTab = Tab::first();

        $response = $this->actingAs($adminB)->postJson(route('orders.tabs.close', $foreignTab));

        $response->assertForbidden();
        $this->assertSame('open', $foreignTab->refresh()->status);
    }
}
