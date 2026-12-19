<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeedTest extends TestCase
{
    use RefreshDatabase;

    private function seedAs(string $environment, ?string $demoMode, array $extra = []): void
    {
        $this->app['env'] = $environment;
        $vars = ['DEMO_MODE' => $demoMode] + $extra;

        foreach ($vars as $key => $value) {
            if ($value === null) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                putenv("{$key}={$value}");
                $_ENV[$key] = $_SERVER[$key] = $value;
            }
        }

        try {
            (new UserSeeder())->run();
        } finally {
            foreach (array_keys($vars) as $key) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            }
        }
    }

    public function test_local_seed_creates_the_admin_and_the_shopper(): void
    {
        $this->seedAs('local', null);

        $this->assertDatabaseHas('users', ['email' => 'admin@smartshopper.com', 'is_admin' => true]);
        $this->assertDatabaseHas('users', ['email' => 'student@test.com']);
    }

    public function test_production_seed_creates_no_demo_users(): void
    {
        $this->seedAs('production', null);

        $this->assertSame(0, User::count());
    }

    public function test_public_demo_site_gets_the_shopper_but_never_an_admin(): void
    {
        $this->seedAs('production', 'true');

        $this->assertDatabaseHas('users', ['email' => 'student@test.com']);
        $this->assertSame(0, User::where('is_admin', true)->count());
    }

    public function test_demo_site_gets_an_admin_only_when_credentials_are_in_the_environment(): void
    {
        $this->seedAs('production', 'true', ['ADMIN_EMAIL' => 'owner@example.com', 'ADMIN_PASSWORD' => 'a-long-password']);

        $admin = User::where('email', 'owner@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue((bool) $admin->is_admin);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('a-long-password', $admin->password));
        $this->assertDatabaseMissing('users', ['email' => 'admin@smartshopper.com']);
        $this->assertDatabaseHas('users', ['email' => 'student@test.com']);
    }

    public function test_weak_or_invalid_admin_credentials_are_ignored(): void
    {
        $this->seedAs('production', 'true', ['ADMIN_EMAIL' => 'owner@example.com', 'ADMIN_PASSWORD' => 'short']);
        $this->assertSame(0, User::where('is_admin', true)->count());

        $this->seedAs('production', null, ['ADMIN_EMAIL' => 'not-an-email', 'ADMIN_PASSWORD' => 'a-long-password']);
        $this->assertSame(0, User::where('is_admin', true)->count());
    }

    public function test_production_without_demo_mode_creates_only_the_configured_admin(): void
    {
        $this->seedAs('production', null, ['ADMIN_EMAIL' => 'owner@example.com', 'ADMIN_PASSWORD' => 'a-long-password']);

        $this->assertSame(1, User::count());
        $this->assertSame(1, User::where('is_admin', true)->count());
    }
}
