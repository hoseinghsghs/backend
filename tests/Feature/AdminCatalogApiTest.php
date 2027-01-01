<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCatalogApiTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $user = User::create([
            'name' => 'کاربر آزمایشی',
            'phone' => $role === 'admin' ? '09120000001' : '09120000002',
            'password' => 'password',
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_admin_can_create_product_with_multiple_variants_and_initial_inventory(): void
    {
        $admin = $this->userWithRole('admin');

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/products', [
            'name' => 'گوشی چندمدلی',
            'slug' => 'multi-variant-phone',
            'description' => 'توضیحات',
            'is_active' => true,
            'variants' => [
                [
                    'name' => 'مشکی',
                    'sku' => 'PHONE-BLK',
                    'price' => 12000000,
                    'is_active' => true,
                    'initial_stock' => 8,
                ],
                [
                    'name' => 'سفید',
                    'sku' => 'PHONE-WHT',
                    'price' => 12500000,
                    'is_active' => true,
                    'initial_stock' => 4,
                ],
            ],
        ]);

        $response->assertCreated();
        $productId = $response->json('id');
        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'price' => 12000000,
            'stock' => 12,
        ]);
        $this->assertDatabaseHas('product_variants', ['product_id' => $productId, 'sku' => 'PHONE-BLK']);
        $this->assertDatabaseHas('product_variants', ['product_id' => $productId, 'sku' => 'PHONE-WHT']);
        $this->assertDatabaseHas('inventory_movements', [
            'type' => 'initial',
            'quantity' => 8,
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'type' => 'initial',
            'quantity' => 4,
            'created_by' => $admin->id,
        ]);
    }

    public function test_customer_cannot_access_admin_catalog_endpoints(): void
    {
        $customer = $this->userWithRole('customer');

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/admin/products', [])
            ->assertForbidden();
    }

    public function test_inventory_adjustment_respects_reserved_quantity_and_records_actor(): void
    {
        $admin = $this->userWithRole('admin');
        $warehouse = Warehouse::query()->where('code', 'MAIN')->firstOrFail();
        $product = Product::create([
            'name' => 'محصول موجودی',
            'slug' => 'inventory-product',
            'price' => 500000,
            'stock' => 10,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'مدل اصلی',
            'sku' => 'INV-001',
            'price' => 500000,
            'is_active' => true,
        ]);
        Inventory::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => 10,
            'reserved_quantity' => 4,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/variants/{$variant->id}/inventory-adjustments", [
                'direction' => 'decrease',
                'quantity' => 7,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('inventory', [
            'product_variant_id' => $variant->id,
            'quantity' => 10,
            'reserved_quantity' => 4,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/variants/{$variant->id}/inventory-adjustments", [
                'direction' => 'increase',
                'quantity' => 3,
                'note' => 'ورود کالا',
            ])
            ->assertOk();

        $this->assertDatabaseHas('inventory', [
            'product_variant_id' => $variant->id,
            'quantity' => 13,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_variant_id' => $variant->id,
            'type' => 'adjustment_in',
            'quantity' => 3,
            'created_by' => $admin->id,
            'note' => 'ورود کالا',
        ]);
    }
}
