<?php

namespace Tests\Feature;

use App\Models\Price;
use App\Models\Product;
use App\Models\Retailer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private Retailer $mydin;
    private Retailer $shopee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mydin = Retailer::create(['name' => 'Mydin']);
        $this->shopee = Retailer::create(['name' => 'Shopee']);

        $this->product('Milo Regular 1kg', 'Grocery', ['Mydin' => 19.5, 'Shopee' => 18.9]);
        $this->product('Milo 3in1 Sachets', 'Grocery', ['Mydin' => 12.0]);
        $this->product('Nescafé Classic 100g', 'Grocery', ['Mydin' => 9.5, 'Shopee' => 8.9]);
        $this->product('Gaming Laptop X', 'Gaming Laptop', ['Shopee' => 3000]);
        $this->product('Unpriced Gadget', 'Gadget', []);
    }

    private function product(string $name, string $category, array $prices): Product
    {
        $product = Product::create(['name' => $name, 'category' => $category]);
        foreach ($prices as $store => $amount) {
            Price::create([
                'product_id' => $product->id,
                'retailer_id' => ($store === 'Mydin' ? $this->mydin : $this->shopee)->id,
                'amount' => $amount,
                'scraped_at' => now(),
            ]);
        }

        return $product;
    }

    public function test_any_word_searches_the_database_without_calling_shopee(): void
    {
        $this->get('/search?query=laptop')
            ->assertOk()
            ->assertSee('Gaming Laptop X')
            ->assertDontSee('Milo Regular')
            ->assertSee('Search Shopee');
    }

    public function test_every_word_must_match(): void
    {
        $this->get('/search?query=milo sachets')->assertOk()->assertSee('Milo 3in1 Sachets')->assertDontSee('Milo Regular 1kg');
    }

    public function test_coffee_also_finds_related_brands(): void
    {
        $this->get('/search?query=coffee')->assertOk()->assertSee('Nescafé Classic 100g');
    }

    public function test_percent_and_underscore_are_treated_as_plain_characters(): void
    {
        $this->get('/search?query=%25')->assertOk()->assertSee('No products found')->assertDontSee('Milo Regular');
        $this->get('/search?query=_')->assertOk()->assertSee('No products found');
    }

    public function test_category_filter_and_counts(): void
    {
        $this->get('/search?query=milo&category=Grocery')->assertOk()->assertSee('2 products');
        $this->get('/search?query=milo&category=Gadget')->assertOk()->assertSee('No products found')->assertSee('Search all categories');
    }

    public function test_sorting_by_lowest_price_puts_cheapest_first(): void
    {
        $this->get('/search?query=milo&sort=price')->assertOk()->assertSeeInOrder(['Milo 3in1 Sachets', 'Milo Regular 1kg']);
        $this->get('/search?query=milo&sort=saving')->assertOk()->assertSeeInOrder(['Milo Regular 1kg', 'Milo 3in1 Sachets']);
    }

    public function test_cheapest_store_is_used_for_add_to_plan_and_saving_is_shown(): void
    {
        $this->actingAs(User::factory()->create())->get('/search?query=nescaf')
            ->assertOk()
            ->assertSee('Save RM 0.60 by buying at Shopee')
            ->assertSee('name="retailer" value="Shopee"', false)
            ->assertSee('name="price" value="8.90"', false);
    }

    public function test_guests_see_a_login_link_instead_of_add_to_plan(): void
    {
        $this->get('/search?query=milo')->assertOk()->assertSee('Log in to add')->assertDontSee('name="price"', false);
    }

    public function test_empty_search_offers_categories(): void
    {
        $this->get('/search')->assertOk()->assertSee('pick a category')->assertSee('Gaming Laptop');
    }

    public function test_browsing_a_category_without_a_query_works(): void
    {
        $this->get('/search?category=Gaming Laptop')->assertOk()->assertSee('Gaming Laptop X')->assertDontSee('Milo');
    }

    public function test_shopee_search_never_hides_the_database_results(): void
    {
        $this->get('/search?query=laptop&shopee=1')->assertOk()->assertSee('Gaming Laptop X');
    }
}
