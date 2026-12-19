<?php

namespace Tests\Feature;

use App\Models\Price;
use App\Models\PriceReport;
use App\Models\Product;
use App\Models\Retailer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['admin.dashboard', 'admin.products', 'admin.products.create', 'admin.retailers', 'admin.retailers.create', 'admin.prices', 'admin.users', 'admin.reports', 'admin.scraper.settings'];

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function productWithPrices(string $name = 'Milo 1kg', int $prices = 2): Product
    {
        $product = Product::create(['name' => $name, 'category' => 'Grocery']);
        foreach (['Mydin', 'Shopee'] as $i => $store) {
            if ($i < $prices) {
                Price::create(['product_id' => $product->id, 'retailer_id' => Retailer::firstOrCreate(['name' => $store])->id, 'amount' => 10 + $i, 'scraped_at' => now()]);
            }
        }

        return $product;
    }

    public function test_guests_are_sent_to_login_and_shoppers_are_forbidden(): void
    {
        foreach (self::PAGES as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }

        $shopper = User::factory()->create();
        foreach (self::PAGES as $route) {
            $this->actingAs($shopper)->get(route($route))->assertForbidden();
        }
    }

    public function test_every_admin_page_loads_with_the_section_menu(): void
    {
        $this->productWithPrices();

        foreach (self::PAGES as $route) {
            $this->actingAs($this->admin())->get(route($route))->assertOk()->assertSee('Admin sections');
        }
    }

    public function test_menu_highlights_the_current_page_and_shows_pending_reports(): void
    {
        $user = User::factory()->create();
        $product = $this->productWithPrices();
        PriceReport::create(['user_id' => $user->id, 'product_id' => $product->id, 'retailer_id' => Retailer::first()->id, 'reported_price' => 5, 'comment' => 'Cheaper in store', 'status' => 'pending']);

        $this->actingAs($this->admin())->get(route('admin.products'))->assertOk()->assertSee('aria-current="page"', false)->assertSee('bg-red-600 text-white text-xs font-bold px-1.5 py-0.5 align-middle">1<', false);
    }

    public function test_long_product_names_keep_the_action_links_reachable(): void
    {
        $long = $this->productWithPrices(str_repeat('Very long product name ', 8));

        $this->actingAs($this->admin())->get(route('admin.products'))
            ->assertOk()
            ->assertSee(route('admin.products.edit', $long), false)
            ->assertSee('overflow-x-auto', false);
    }

    public function test_delete_confirmation_names_the_product_and_counts_records_correctly(): void
    {
        $this->productWithPrices('Single Price Item', 1);

        $this->actingAs($this->admin())->get(route('admin.products'))->assertOk()->assertSee('1 record')->assertDontSee('1 records')->assertSee('Single Price Item');
    }

    public function test_deleting_a_product_removes_its_prices(): void
    {
        $product = $this->productWithPrices();

        $this->actingAs($this->admin())->delete(route('admin.products.delete', $product))->assertRedirect(route('admin.products'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseCount('prices', 0);
    }

    public function test_admins_can_promote_and_demote_others_but_not_themselves(): void
    {
        $admin = $this->admin();
        $shopper = User::factory()->create();

        $this->actingAs($admin)->patch(route('admin.users.toggleAdmin', $shopper));
        $this->assertTrue((bool) $shopper->fresh()->is_admin);

        $this->actingAs($admin)->patch(route('admin.users.toggleAdmin', $shopper));
        $this->assertFalse((bool) $shopper->fresh()->is_admin);

        $this->actingAs($admin)->patch(route('admin.users.toggleAdmin', $admin))->assertSessionHas('error');
        $this->assertTrue((bool) $admin->fresh()->is_admin);
    }

    public function test_role_change_asks_for_confirmation(): void
    {
        User::factory()->create(['name' => 'Aina Shopper']);

        $this->actingAs($this->admin())->get(route('admin.users'))->assertOk()->assertSee('onsubmit="return confirm(', false)->assertSee('Aina Shopper');
    }

    public function test_shoppers_cannot_change_roles_or_delete_products(): void
    {
        $product = $this->productWithPrices();
        $target = User::factory()->create();
        $shopper = User::factory()->create();

        $this->actingAs($shopper)->patch(route('admin.users.toggleAdmin', $target))->assertForbidden();
        $this->actingAs($shopper)->delete(route('admin.products.delete', $product))->assertForbidden();

        $this->assertFalse((bool) $target->fresh()->is_admin);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}
