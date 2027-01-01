<?php

namespace Tests\Feature;

use App\Livewire\Admin\Inventory\Index as InventoryIndex;
use App\Livewire\Admin\Products\Images;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMediaInventoryLivewireTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'admin'])->save();

        return $user;
    }

    private function productAndVariant(): array
    {
        $product = Product::create([
            'name' => 'گوشی مدیریت تصاویر',
            'slug' => 'livewire-image-product',
            'price' => 100000,
            'stock' => 5,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'مشکی',
            'sku' => 'LIVEWIRE-IMAGE-BLACK',
            'price' => 100000,
            'is_active' => true,
        ]);

        return [$product, $variant];
    }

    public function test_admin_can_upload_and_delete_product_image(): void
    {
        Storage::fake('public');
        [$product] = $this->productAndVariant();

        Livewire::actingAs($this->admin())->test(Images::class, ['productId' => $product->id])
            ->set('image', UploadedFile::fake()->image('product.jpg'))
            ->set('altText', 'نمای روبه‌روی محصول')
            ->call('upload')
            ->assertHasNoErrors();

        $image = $product->images()->firstOrFail();
        $this->assertTrue($image->is_primary);
        Storage::disk('public')->assertExists($image->path);

        Livewire::actingAs(auth()->user())->test(Images::class, ['productId' => $product->id])
            ->call('delete', $image->id);

        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_customer_cannot_open_inventory_screen(): void
    {
        $customer = User::factory()->create();
        $customer->forceFill(['role' => 'customer'])->save();

        $this->actingAs($customer)->get(route('admin.inventory.index'))->assertForbidden();
    }

    public function test_admin_inventory_adjustment_records_movement_and_respects_reserved_quantity(): void
    {
        $admin = $this->admin();
        [$product, $variant] = $this->productAndVariant();
        $warehouse = Warehouse::query()->where('code', 'MAIN')->firstOrFail();
        $inventory = Inventory::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => 10,
            'reserved_quantity' => 3,
            'quarantined_quantity' => 2,
        ]);

        Livewire::actingAs($admin)->test(InventoryIndex::class)
            ->call('openAdjustment', $inventory->id)
            ->set('direction', 'increase')
            ->set('quantity', '4')
            ->set('note', 'رسید خرید')
            ->call('adjust')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('inventory', ['id' => $inventory->id, 'quantity' => 14, 'reserved_quantity' => 3, 'quarantined_quantity' => 2]);

        // کاهش تا ۴ واحد فقط به دلیل موجودی قرنطینه باید رد شود.
        Livewire::actingAs($admin)->test(InventoryIndex::class)
            ->call('openAdjustment', $inventory->id)
            ->set('direction', 'decrease')
            ->set('quantity', '10')
            ->call('adjust')
            ->assertHasErrors('quantity');

        Livewire::actingAs($admin)->test(InventoryIndex::class)
            ->call('openQuarantineRelease', $inventory->id)
            ->set('quantity', '1')
            ->call('adjust')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('inventory', ['id' => $inventory->id, 'quantity' => 14, 'quarantined_quantity' => 1]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_variant_id' => $variant->id,
            'type' => 'quarantine_release',
            'quantity' => 1,
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_variant_id' => $variant->id,
            'type' => 'adjustment_in',
            'quantity' => 4,
            'created_by' => $admin->id,
        ]);

        Livewire::actingAs($admin)->test(InventoryIndex::class)
            ->call('openAdjustment', $inventory->id)
            ->set('direction', 'decrease')
            ->set('quantity', '12')
            ->call('adjust')
            ->assertHasErrors('quantity');

        $this->assertDatabaseHas('inventory', ['id' => $inventory->id, 'quantity' => 14]);
    }
}
