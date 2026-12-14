<?php

namespace Tests\Feature;

use App\Models\Price;
use App\Models\PriceAlert;
use App\Models\Product;
use App\Models\Retailer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceAlertTest extends TestCase
{
    use RefreshDatabase;

    private function productWithPrice(float $amount): Product
    {
        $product = Product::create(['name' => 'Milo 1kg', 'category' => 'Grocery']);
        $retailer = Retailer::create(['name' => 'Shopee']);
        Price::create(['product_id' => $product->id, 'retailer_id' => $retailer->id, 'amount' => $amount, 'scraped_at' => now()]);

        return $product;
    }

    public function test_guest_cannot_set_an_alert(): void
    {
        $product = $this->productWithPrice(20);

        $this->post(route('product.alert', $product->id), ['target_price' => 15])->assertRedirect(route('login'));
        $this->assertDatabaseCount('price_alerts', 0);
    }

    public function test_user_can_set_update_and_remove_an_alert(): void
    {
        $user = User::factory()->create();
        $product = $this->productWithPrice(20);

        $this->actingAs($user)->post(route('product.alert', $product->id), ['target_price' => 15]);
        $this->assertDatabaseHas('price_alerts', ['user_id' => $user->id, 'product_id' => $product->id, 'target_price' => 15]);

        $this->actingAs($user)->post(route('product.alert', $product->id), ['target_price' => 12.5]);
        $this->assertDatabaseCount('price_alerts', 1);
        $this->assertDatabaseHas('price_alerts', ['target_price' => 12.5]);

        $this->actingAs($user)->delete(route('product.alert.remove', $product->id));
        $this->assertDatabaseCount('price_alerts', 0);
    }

    public function test_target_price_must_be_a_positive_number(): void
    {
        $user = User::factory()->create();
        $product = $this->productWithPrice(20);

        $this->actingAs($user)->post(route('product.alert', $product->id), ['target_price' => 'cheap'])->assertSessionHasErrors('target_price');
        $this->actingAs($user)->post(route('product.alert', $product->id), ['target_price' => 0])->assertSessionHasErrors('target_price');
        $this->assertDatabaseCount('price_alerts', 0);
    }

    public function test_users_cannot_remove_each_others_alerts(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $product = $this->productWithPrice(20);
        PriceAlert::create(['user_id' => $owner->id, 'product_id' => $product->id, 'target_price' => 15]);

        $this->actingAs($other)->delete(route('product.alert.remove', $product->id));

        $this->assertDatabaseCount('price_alerts', 1);
    }

    public function test_check_command_notifies_once_when_the_target_is_reached_and_rearms_after_a_rise(): void
    {
        $user = User::factory()->create();
        $product = $this->productWithPrice(20);
        $alert = PriceAlert::create(['user_id' => $user->id, 'product_id' => $product->id, 'target_price' => 15]);

        // Above target: nothing happens
        $this->artisan('alerts:check')->assertSuccessful();
        $this->assertNull($alert->fresh()->notified_at);

        // Price drops to the target: notified once
        $product->prices()->update(['amount' => 14.5]);
        $this->artisan('alerts:check')->assertSuccessful();
        $notifiedAt = $alert->fresh()->notified_at;
        $this->assertNotNull($notifiedAt);

        // Still at target: not notified again
        $this->artisan('alerts:check')->assertSuccessful();
        $this->assertEquals($notifiedAt, $alert->fresh()->notified_at);

        // Price rises above the target: alert re-arms for the next drop
        $product->prices()->update(['amount' => 18]);
        $this->artisan('alerts:check')->assertSuccessful();
        $this->assertNull($alert->fresh()->notified_at);
    }

    public function test_product_page_shows_the_right_alert_control(): void
    {
        $user = User::factory()->create();
        $product = $this->productWithPrice(20);

        $this->get(route('product.show', $product->id))->assertOk()->assertSee('Log in to set a price alert');

        $this->actingAs($user)->get(route('product.show', $product->id))->assertOk()->assertSee('Set alert');
    }
}
