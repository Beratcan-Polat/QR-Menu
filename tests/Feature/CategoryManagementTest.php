<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private function category(string $name, int $order, bool $active = true): Category
    {
        return Category::create(['name' => $name, 'slug' => strtolower($name), 'sort_order' => $order, 'is_active' => $active]);
    }

    public function test_guests_cannot_reorder_categories(): void
    {
        $category = $this->category('Coffee', 1);

        $this->patchJson(route('admin.categories.reorder'), ['categories' => [$category->id]])->assertUnauthorized();
        $this->assertEquals(1, $category->fresh()->sort_order);
    }

    public function test_admin_can_reorder_all_categories_and_menu_uses_saved_order(): void
    {
        $this->actingAs(User::factory()->create());
        $first = $this->category('Coffee', 1);
        $second = $this->category('Dessert', 2);
        $inactive = $this->category('Hidden', 3, false);
        Product::create(['category_id' => $first->id, 'name' => 'Latte', 'price' => 100]);
        Product::create(['category_id' => $second->id, 'name' => 'Brownie', 'price' => 150]);

        $this->patchJson(route('admin.categories.reorder'), ['categories' => [$second->id, $inactive->id, $first->id]])->assertOk()->assertJson(['message' => 'Kategori sırası kaydedildi.']);
        $this->assertEquals(1, $second->fresh()->sort_order);
        $this->assertEquals(2, $inactive->fresh()->sort_order);
        $this->assertEquals(3, $first->fresh()->sort_order);
        $this->get(route('menu.index'))->assertOk()->assertSeeInOrder(['Dessert', 'Coffee'])->assertDontSee('Hidden');
    }

    public function test_invalid_or_stale_orders_do_not_change_saved_order(): void
    {
        $this->actingAs(User::factory()->create());
        $first = $this->category('Coffee', 1);
        $second = $this->category('Dessert', 2);

        $this->patchJson(route('admin.categories.reorder'), ['categories' => [$first->id, $first->id]])->assertUnprocessable();
        $this->patchJson(route('admin.categories.reorder'), ['categories' => [$first->id, 99999]])->assertUnprocessable();
        $this->patchJson(route('admin.categories.reorder'), ['categories' => [$second->id]])->assertUnprocessable()->assertJsonValidationErrors('categories');
        $this->patchJson(route('admin.categories.reorder'), ['categories' => []])->assertUnprocessable();
        $this->patchJson(route('admin.categories.reorder'), ['categories' => ['invalid', $first->id]])->assertUnprocessable();
        $this->assertEquals(1, $first->fresh()->sort_order);
        $this->assertEquals(2, $second->fresh()->sort_order);
    }

    public function test_new_categories_are_added_at_the_end_without_numeric_order_field(): void
    {
        $this->actingAs(User::factory()->create());
        $this->category('Coffee', 8);

        $this->post(route('admin.categories.store'), ['name' => 'Dessert', 'is_active' => '1', 'sort_order' => -500])->assertRedirect(route('admin.categories.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Dessert', 'sort_order' => 9]);
        $this->get(route('admin.categories.create'))->assertOk()->assertDontSee('name="sort_order"', false);
    }

    public function test_category_edit_preserves_order_and_slug(): void
    {
        $this->actingAs(User::factory()->create());
        $category = $this->category('Coffee', 5);

        $this->put(route('admin.categories.update', $category), ['name' => 'Hot Drinks', 'is_active' => '0', 'sort_order' => 1])->assertRedirect(route('admin.categories.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Hot Drinks', 'slug' => 'coffee', 'sort_order' => 5, 'is_active' => false]);
        $this->get(route('admin.categories.edit', $category))->assertOk()->assertDontSee('name="sort_order"', false);
    }

    public function test_category_list_handles_empty_data_and_includes_reorder_assets(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.categories.index'))->assertOk()->assertSee('categories-table')->assertSee('category-order.js')->assertSee('dataTables.rowReorder.min.js')->assertDontSee('colspan=', false);
    }

    public function test_category_deletion_removes_products_and_their_photos(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $category = $this->category('Coffee', 1);
        Storage::disk('public')->put('products/test.png', 'photo');
        $product = Product::create(['category_id' => $category->id, 'name' => 'Latte', 'price' => 100, 'image' => 'products/test.png']);

        $this->delete(route('admin.categories.destroy', $category))->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing('products/test.png');
    }
}
