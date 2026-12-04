<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            ['name' => 'Free', 'description' => 'Uji coba 7 hari', 'price' => 0, 'quota' => 100, 'max_devices' => 1, 'duration_days' => 7],
            ['name' => 'Lite', 'description' => 'Untuk usaha kecil', 'price' => 25000, 'quota' => 1000, 'max_devices' => 1, 'duration_days' => 30],
            ['name' => 'Regular', 'description' => 'Broadcast & autoreply rutin', 'price' => 66000, 'quota' => 10000, 'max_devices' => 2, 'duration_days' => 30],
            ['name' => 'Pro', 'description' => 'Volume besar, banyak nomor', 'price' => 150000, 'quota' => 50000, 'max_devices' => 5, 'duration_days' => 30],
        ];
        foreach ($packages as $package) {
            Package::updateOrCreate(['name' => $package['name']], $package + ['is_active' => true]);
        }

        if (! User::where('role', 'admin')->exists()) {
            $email = env('GATEWAY_ADMIN_EMAIL', 'admin@mygateway.test');
            $password = env('GATEWAY_ADMIN_PASSWORD') ?: Str::password(16, symbols: false);

            User::create([
                'name' => 'Administrator',
                'email' => $email,
                'password' => $password,
                'role' => 'admin',
            ]);

            $this->command?->warn("Admin dibuat: $email / $password  (simpan dan ganti password ini)");
        }
    }
}
