<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeedTest extends TestCase
{
    use RefreshDatabase;

    private function seedAs(string $environment, ?string $demoMode): void
    {
        $this->app['env'] = $environment;
        if ($demoMode === null) {
            putenv('DEMO_MODE');
            unset($_ENV['DEMO_MODE'], $_SERVER['DEMO_MODE']);
        } else {
            putenv("DEMO_MODE={$demoMode}");
            $_ENV['DEMO_MODE'] = $_SERVER['DEMO_MODE'] = $demoMode;
        }

        try {
            (new UserSeeder())->run();
        } finally {
            putenv('DEMO_MODE');
            unset($_ENV['DEMO_MODE'], $_SERVER['DEMO_MODE']);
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
}
