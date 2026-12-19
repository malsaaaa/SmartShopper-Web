<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run()
    {
        $production = app()->environment('production');
        $demoSite = filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN);

        if ($production) {
            // Never create the well-known demo admin. The owner's admin comes from the environment.
            $this->createAdminFromEnvironment();

            // A public demo site also gets the shopper account.
            if ($demoSite) {
                $this->createShopper();
            } else {
                $this->command?->warn('Skipping demo users in production.');
            }

            return;
        }

        $this->createAdmin('Admin', 'admin@smartshopper.com', 'admin123');
        $this->createShopper();
    }

    private function createAdminFromEnvironment(): void
    {
        $email = trim((string) env('ADMIN_EMAIL', ''));
        $password = (string) env('ADMIN_PASSWORD', '');

        if ($email === '' && $password === '') {
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $this->command?->warn('ADMIN_EMAIL must be a valid email and ADMIN_PASSWORD at least 8 characters. No admin created.');
            return;
        }

        $this->createAdmin('Admin', $email, $password);
    }

    private function createAdmin(string $name, string $email, string $password): void
    {
        $admin = User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => bcrypt($password), 'is_admin' => true]
        );

        Budget::firstOrCreate(['user_id' => $admin->id], ['limit_amount' => 10000.00, 'current_spending' => 0.00]);
    }

    private function createShopper(): void
    {
        $user = User::create([
            'name' => 'Test Student',
            'email' => 'student@test.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);

        // Budget limit: RM 500
        Budget::create(['user_id' => $user->id, 'limit_amount' => 500.00, 'current_spending' => 0.00]);
    }
}
