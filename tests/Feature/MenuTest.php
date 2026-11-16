<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    private function category(string $name = 'Tatlılar', bool $active = true, int $order = 1): Category
    {
        return Category::create(['name' => $name, 'slug' => uniqid('category-'), 'is_active' => $active, 'sort_order' => $order]);
    }

    private function product(Category $category, string $name = 'Cheesecake', bool $available = true): Product
    {
        return Product::create(['category_id' => $category->id, 'name' => $name, 'description' => 'Çikolata soslu', 'price' => '185.50', 'is_available' => $available]);
    }

    public function test_guests_can_view_products_without_marketing_sections(): void
    {
        $this->product($this->category());

        $this->get(route('menu.index'))->assertOk()->assertSee('Cheesecake')->assertSee('Tatlılar')->assertSee('185,50 TL')->assertSee(asset('resto/img/urun-varsayilan.png'), false)->assertSee('Ürün görseli bulunmuyor')->assertDontSee('flexslider')->assertDontSee('Reservation')->assertDontSee('Book a Table');
    }

    public function test_inactive_and_empty_categories_are_hidden_and_categories_are_sorted(): void
    {
        $this->product($this->category('Son kategori', true, 5), 'Son ürün');
        $this->product($this->category('İlk kategori', true, 1), 'İlk ürün');
        $this->product($this->category('Gizli kategori', false), 'Gizli ürün');
        $this->category('Boş kategori');

        $this->get(route('menu.index'))->assertOk()->assertSeeInOrder(['İlk kategori', 'Son kategori'])->assertDontSee('Gizli kategori')->assertDontSee('Gizli ürün')->assertDontSee('Boş kategori');
    }

    public function test_unavailable_products_remain_visible_with_badge(): void
    {
        $this->product($this->category(), 'Tiramisu', false);

        $this->get(route('menu.index'))->assertOk()->assertSee('Tiramisu')->assertSee('Tükendi');
    }

    public function test_search_filters_products_and_preserves_search_text(): void
    {
        $this->product($this->category(), 'Cheesecake');
        $this->product($this->category('İçecekler'), 'Limonata');

        $this->get(route('menu.index', ['search' => 'Cheese']))->assertOk()->assertSee('Cheesecake')->assertSee('value="Cheese"', false)->assertDontSee('Limonata')->assertDontSee('İçecekler');
    }

    public function test_empty_menu_and_empty_search_show_messages(): void
    {
        $this->get(route('menu.index'))->assertOk()->assertSee('Menümüz hazırlanıyor.');
        $this->get(route('menu.index', ['search' => 'Bulunmayan']))->assertOk()->assertSee('Aramanıza uygun ürün bulunamadı.')->assertSee('Tüm ürünleri göster');
    }

    public function test_product_content_is_escaped_and_photo_uses_storage_url(): void
    {
        $product = $this->product($this->category(), '<script>alert(1)</script>');
        $product->update(['image' => 'products/sample.jpg']);

        $this->get(route('menu.index'))->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertSee(asset('storage/products/sample.jpg'), false);
    }

    public function test_search_array_does_not_break_menu(): void
    {
        $this->get(route('menu.index', ['search' => ['test']]))->assertOk();
    }

    public function test_product_detail_triggers_include_data_for_available_and_unavailable_products(): void
    {
        $category = $this->category();
        $this->product($category, 'Cheesecake');
        $this->product($category, 'Tiramisu', false);

        $response = $this->get(route('menu.index'))->assertOk();
        $response->assertSee('data-bs-target="#product-detail"', false)
            ->assertSee('data-product-name="Cheesecake"', false)
            ->assertSee('data-product-name="Tiramisu"', false)
            ->assertSee('data-product-description="Çikolata soslu"', false)
            ->assertSee('data-product-price="185,50 TL"', false)
            ->assertSee('data-product-available="1"', false)
            ->assertSee('data-product-available="0"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'id="product-detail"'));
    }
}
