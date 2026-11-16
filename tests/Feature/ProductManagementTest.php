<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function category(): Category
    {
        return Category::create(['name' => 'Tatlılar', 'slug' => 'tatlilar', 'sort_order' => 1, 'is_active' => true]);
    }

    private function data(Category $category): array
    {
        return ['category_id' => $category->id, 'name' => 'Cheesecake', 'description' => 'Çikolata soslu', 'price' => '185.50', 'is_available' => '1'];
    }

    public function test_product_routes_require_login(): void
    {
        $category = $this->category();
        $product = Product::create($this->data($category));

        $this->get(route('admin.products.index'))->assertRedirect(route('panel'));
        $this->get(route('admin.products.create'))->assertRedirect(route('panel'));
        $this->get(route('admin.products.edit', $product))->assertRedirect(route('panel'));
        $this->post(route('admin.products.store'), $this->data($category))->assertRedirect(route('panel'));
        $this->put(route('admin.products.update', $product), $this->data($category))->assertRedirect(route('panel'));
        $this->delete(route('admin.products.destroy', $product))->assertRedirect(route('panel'));
        $this->assertDatabaseCount('products', 1);
    }

    public function test_admin_can_open_list_create_and_edit_pages(): void
    {
        $this->actingAs(User::factory()->create());
        $category = $this->category();
        $product = Product::create($this->data($category));

        $this->get(route('admin.products.index'))->assertOk()->assertSee('Cheesecake')->assertSee('185,50 TL')->assertSee('Yeni Ürün')->assertSee('Düzenle');
        $this->get(route('admin.products.create'))->assertOk()->assertSee('multipart/form-data', false)->assertSee('Tatlılar');
        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('Cheesecake')->assertSee('Çikolata soslu');
    }

    public function test_create_page_handles_no_categories(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.products.create'))->assertOk()->assertSee('Ürün eklemeden önce bir kategori oluşturmalısınız.')->assertSee('disabled', false);
    }

    public function test_admin_can_create_product_with_photo(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->data($this->category());
        $data['image'] = UploadedFile::fake()->image('cheesecake.png');

        $this->post(route('admin.products.store'), $data)->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();

        $product = Product::firstOrFail();
        $this->assertEquals('185.50', $product->price);
        Storage::disk('public')->assertExists($product->image);
        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('Mevcut fotoğrafı kaldır');
    }

    public function test_admin_can_create_unavailable_product_without_photo(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->data($this->category());
        $data['is_available'] = '0';
        $data['price'] = '0';

        $this->post(route('admin.products.store'), $data)->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['name' => 'Cheesecake', 'price' => 0, 'image' => null, 'is_available' => false]);
        $this->get(route('admin.products.index'))->assertOk()->assertSee('Tükendi')->assertSee('Fotoğraf yok');
    }

    public function test_invalid_product_fields_and_files_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->data($this->category());

        foreach (['-1', '1000000', '12.345'] as $price) {
            $this->post(route('admin.products.store'), array_replace($data, ['price' => $price]))->assertSessionHasErrors('price');
        }

        $this->post(route('admin.products.store'), array_replace($data, ['category_id' => 99999]))->assertSessionHasErrors('category_id');
        $this->post(route('admin.products.store'), array_replace($data, ['name' => '', 'description' => str_repeat('a', 501), 'is_available' => 'invalid']))->assertSessionHasErrors(['name', 'description', 'is_available']);
        $this->post(route('admin.products.store'), array_replace($data, ['image' => UploadedFile::fake()->create('file.txt', 1, 'text/plain')]))->assertSessionHasErrors('image');

        $this->assertDatabaseCount('products', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_can_create_and_update_with_photos_larger_than_two_megabytes(): void
    {
        $this->actingAs(User::factory()->create());
        $category = $this->category();
        $data = array_merge($this->data($category), ['image' => UploadedFile::fake()->image('large.png')->size(5120)]);

        $this->post(route('admin.products.store'), $data)->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $oldImage = $product->image;
        Storage::disk('public')->assertExists($oldImage);

        $data['image'] = UploadedFile::fake()->image('larger.png')->size(10240);
        $this->put(route('admin.products.update', $product), $data)->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($product->fresh()->image);
        Storage::disk('public')->assertMissing($oldImage);
    }

    public function test_admin_can_update_category_price_and_stock_without_losing_photo(): void
    {
        $this->actingAs(User::factory()->create());
        $category = $this->category();
        $otherCategory = Category::create(['name' => 'Diğer', 'slug' => 'diger', 'is_active' => false]);
        Storage::disk('public')->put('products/old.png', 'old');
        $product = Product::create(array_merge($this->data($category), ['image' => 'products/old.png']));
        $data = array_replace($this->data($otherCategory), ['name' => 'Brownie', 'price' => '200.00', 'is_available' => '0']);

        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('Diğer (Pasif)');
        $this->put(route('admin.products.update', $product), $data)->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $otherCategory->id, 'name' => 'Brownie', 'price' => 200, 'is_available' => false, 'image' => 'products/old.png']);
        Storage::disk('public')->assertExists('products/old.png');
    }

    public function test_admin_can_replace_and_remove_photo(): void
    {
        $this->actingAs(User::factory()->create());
        $category = $this->category();
        Storage::disk('public')->put('products/old.png', 'old');
        $product = Product::create(array_merge($this->data($category), ['image' => 'products/old.png']));
        $data = array_merge($this->data($category), ['image' => UploadedFile::fake()->image('new.png'), 'remove_image' => '1']);

        $this->put(route('admin.products.update', $product), $data)->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
        $image = $product->fresh()->image;
        Storage::disk('public')->assertMissing('products/old.png');
        Storage::disk('public')->assertExists($image);

        $this->put(route('admin.products.update', $product), array_merge($this->data($category), ['remove_image' => '1']))->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->image);
        Storage::disk('public')->assertMissing($image);
    }

    public function test_invalid_update_preserves_existing_product_and_photo(): void
    {
        $this->actingAs(User::factory()->create());
        $category = $this->category();
        Storage::disk('public')->put('products/old.png', 'old');
        $product = Product::create(array_merge($this->data($category), ['image' => 'products/old.png']));

        $this->put(route('admin.products.update', $product), array_replace($this->data($category), ['price' => '-1', 'image' => UploadedFile::fake()->image('new.png')]))->assertSessionHasErrors('price');

        $this->assertEquals('185.50', $product->fresh()->price);
        $this->assertSame(['products/old.png'], Storage::disk('public')->allFiles());
    }

    public function test_admin_can_delete_product_and_photo(): void
    {
        $this->actingAs(User::factory()->create());
        $category = $this->category();
        Storage::disk('public')->put('products/delete.png', 'photo');
        $product = Product::create(array_merge($this->data($category), ['image' => 'products/delete.png']));

        $this->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        Storage::disk('public')->assertMissing('products/delete.png');
    }

    public function test_missing_products_return_not_found(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.products.edit', 99999))->assertNotFound();
        $this->put(route('admin.products.update', 99999), [])->assertNotFound();
        $this->delete(route('admin.products.destroy', 99999))->assertNotFound();
    }

    public function test_admin_can_delete_product_without_photo(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::create($this->data($this->category()));

        $this->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_failed_update_keeps_old_photo_and_removes_new_upload(): void
    {
        $this->actingAs(User::factory()->create());
        $category = $this->category();
        Storage::disk('public')->put('products/old.png', 'old');
        $product = Product::create(array_merge($this->data($category), ['image' => 'products/old.png']));
        $data = array_replace($this->data($category), ['name' => 'Brownie', 'image' => UploadedFile::fake()->image('new.png')]);
        Product::updating(function () {
            throw new RuntimeException('Update failed');
        });
        $this->withoutExceptionHandling();

        try {
            $this->put(route('admin.products.update', $product), $data);
            $this->fail('Expected update failure');
        } catch (RuntimeException $exception) {
            $this->assertSame('Update failed', $exception->getMessage());
        } finally {
            Product::flushEventListeners();
        }

        $this->assertSame('Cheesecake', $product->fresh()->name);
        $this->assertSame('products/old.png', $product->fresh()->image);
        $this->assertSame(['products/old.png'], Storage::disk('public')->allFiles());
    }

    public function test_failed_save_cleans_up_new_photo(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->data($this->category());
        $data['image'] = UploadedFile::fake()->image('new.png');
        Product::creating(function () {
            throw new RuntimeException('Save failed');
        });
        $this->withoutExceptionHandling();

        try {
            $this->post(route('admin.products.store'), $data);
            $this->fail('Expected save failure');
        } catch (RuntimeException $exception) {
            $this->assertSame('Save failed', $exception->getMessage());
        } finally {
            Product::flushEventListeners();
        }

        $this->assertDatabaseCount('products', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
