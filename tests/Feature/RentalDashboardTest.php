<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_rentals_are_finalized_and_stock_is_restored_on_dashboard_visit(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'nombre' => 'PC Gamer #1',
            'categoria' => 'PC',
            'tarifa' => 8000,
            'stock_disponible' => 0,
        ]);
        $rental = Rental::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'categoria' => $product->categoria,
            'producto' => $product->nombre,
            'cantidad_tiempo' => 2,
            'precio_unitario' => $product->tarifa,
            'total' => 16000,
            'estado' => 'aprobado',
            'fecha_fin' => now()->subMinute(),
        ]);

        $this->actingAs($user)
            ->get(route('cliente.dashboard'))
            ->assertOk()
            ->assertSee('Finalizado')
            ->assertDontSee('❌ Rechazado')
            ->assertSee('PC Gamer #1');

        $this->assertDatabaseHas('rentals', [
            'id' => $rental->id,
            'estado' => 'finalizado',
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_disponible' => 1,
        ]);
    }

    public function test_client_dashboard_lists_only_available_products_for_selection(): void
    {
        $user = User::factory()->create();
        Product::create([
            'nombre' => 'PC Disponible',
            'categoria' => 'PC',
            'tarifa' => 8000,
            'stock_disponible' => 1,
        ]);
        Product::create([
            'nombre' => 'Consola Ocupada',
            'categoria' => 'Consola',
            'tarifa' => 6000,
            'stock_disponible' => 0,
        ]);

        $this->actingAs($user)
            ->get(route('cliente.dashboard'))
            ->assertOk()
            ->assertSee('data-category="PC"', false)
            ->assertSee('PC Disponible')
            ->assertDontSee('Consola Ocupada');
    }

    public function test_rental_request_rejects_a_product_from_another_category(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'nombre' => 'PC Disponible',
            'categoria' => 'PC',
            'tarifa' => 8000,
            'stock_disponible' => 1,
        ]);

        $this->actingAs($user)
            ->post(route('cliente.rentals.store'), [
                'categoria' => 'Consola',
                'product_id' => $product->id,
                'cantidad_tiempo' => 2,
            ])
            ->assertSessionHasErrors('product_id');

        $this->assertDatabaseCount('rentals', 0);
    }

    public function test_client_can_request_an_available_product_from_the_selected_category(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'nombre' => 'PS5 Disponible',
            'categoria' => 'Consola',
            'tarifa' => 6000,
            'stock_disponible' => 1,
        ]);

        $this->actingAs($user)
            ->post(route('cliente.rentals.store'), [
                'categoria' => 'Consola',
                'product_id' => $product->id,
                'cantidad_tiempo' => 2,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('rentals', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'producto' => 'PS5 Disponible',
            'estado' => 'pendiente',
            'total' => 12000,
        ]);
    }

    public function test_client_rental_request_returns_json_for_the_async_form(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'nombre' => 'PC Gamer #2',
            'categoria' => 'PC',
            'tarifa' => 8000,
            'stock_disponible' => 1,
        ]);

        $this->actingAs($user)
            ->postJson(route('cliente.rentals.store'), [
                'categoria' => 'PC',
                'product_id' => $product->id,
                'cantidad_tiempo' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('message', '¡Solicitud enviada! Total estimado: $8.000 COP.');
    }

    public function test_admin_rental_decision_returns_json_for_the_async_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = User::factory()->create();
        $product = Product::create([
            'nombre' => 'Consola #1',
            'categoria' => 'Consola',
            'tarifa' => 6000,
            'stock_disponible' => 1,
        ]);
        $rental = Rental::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'categoria' => $product->categoria,
            'producto' => $product->nombre,
            'cantidad_tiempo' => 1,
            'precio_unitario' => $product->tarifa,
            'total' => 6000,
            'estado' => 'pendiente',
        ]);

        $this->actingAs($admin)
            ->patchJson(route('admin.rentals.estado', $rental), ['estado' => 'aprobado'])
            ->assertOk()
            ->assertJsonPath('message', 'Alquiler aprobado y descontado del inventario.');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->actingAs($client)
            ->get(route('cliente.dashboard'))
            ->assertOk()
            ->assertSee('data-rental-status="aprobado"', false);
    }
}
