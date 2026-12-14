<?php

namespace Tests\Feature;

use App\Models\Price;
use App\Models\Product;
use App\Models\Retailer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalogue(): void
    {
        $mydin = Retailer::create(['name' => 'Mydin']);
        $shopee = Retailer::create(['name' => 'Shopee']);
        $milo = Product::create(['name' => 'Milo 1kg', 'category' => 'Grocery']);
        $laptop = Product::create(['name' => 'Gaming Laptop X', 'category' => 'Gaming Laptop']);
        Price::create(['product_id' => $milo->id, 'retailer_id' => $mydin->id, 'amount' => 19.5, 'scraped_at' => now()]);
        Price::create(['product_id' => $milo->id, 'retailer_id' => $shopee->id, 'amount' => 18.9, 'scraped_at' => now()]);
        Price::create(['product_id' => $laptop->id, 'retailer_id' => $shopee->id, 'amount' => 3000, 'scraped_at' => now()]);
    }

    public function test_public_pages_load(): void
    {
        $this->seedCatalogue();
        $product = Product::first();

        foreach (['/', '/about', '/login', '/register', '/forgot-password', route('product.show', $product->id), '/search?query=milo&source=database'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_home_lists_every_product_with_category_filters_and_mobile_menu(): void
    {
        $this->seedCatalogue();

        $this->get('/')
            ->assertOk()
            ->assertSee('Milo 1kg')
            ->assertSee('Gaming Laptop X')
            ->assertSee('Gaming Laptop')
            ->assertSee('mobile-menu');
    }

    public function test_budget_and_profile_pages_need_login_and_load_for_a_user(): void
    {
        $user = User::factory()->create();

        $this->get('/budget-plan')->assertRedirect(route('login'));
        $this->get('/my-profile')->assertRedirect(route('login'));

        $this->actingAs($user)->get('/budget-plan')->assertOk();
        $this->actingAs($user)->get('/my-profile')->assertOk()->assertSee($user->email);
        $this->actingAs($user)->get('/profile')->assertOk();
    }

    public function test_the_removed_chat_page_route_is_gone(): void
    {
        $this->actingAs(User::factory()->create())->get('/chat')->assertNotFound();
    }

    public function test_login_keeps_the_email_after_a_failed_attempt(): void
    {
        $this->followingRedirects()
            ->from('/login')
            ->post('/login', ['email' => 'someone@example.com', 'password' => 'wrong-password', 'redirect_to' => 'user'])
            ->assertSee('value="someone@example.com"', false);
    }

    public function test_register_keeps_name_and_email_after_validation_errors(): void
    {
        $this->followingRedirects()
            ->from('/register')
            ->post('/register', ['name' => 'Aina', 'email' => 'aina@example.com', 'password' => 'longenough1', 'password_confirmation' => 'different12'])
            ->assertSee('value="Aina"', false)
            ->assertSee('value="aina@example.com"', false);
    }

    public function test_telegram_setup_endpoints_are_admin_only(): void
    {
        $this->get('/telegram/set-webhook')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/telegram/set-webhook')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/telegram/bot-info')->assertForbidden();
    }

    public function test_telegram_webhook_requires_the_secret_when_one_is_configured(): void
    {
        putenv('TELEGRAM_WEBHOOK_SECRET=s3cret');
        $_ENV['TELEGRAM_WEBHOOK_SECRET'] = 's3cret';

        try {
            $this->postJson('/telegram/webhook', [])->assertForbidden();
            $this->postJson('/telegram/webhook', [], ['X-Telegram-Bot-Api-Secret-Token' => 's3cret'])->assertOk();
        } finally {
            putenv('TELEGRAM_WEBHOOK_SECRET');
            unset($_ENV['TELEGRAM_WEBHOOK_SECRET']);
        }
    }
}
