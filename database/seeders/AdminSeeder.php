<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Create the initial super admin if it does not exist yet.
     */
    public function run(): void
    {
        $email = config('munaqasa.super_admin.email');

        if (Admin::where('email', $email)->exists()) {
            return;
        }

        $password = config('munaqasa.super_admin.password');
        $generatedPassword = blank($password);

        if ($generatedPassword) {
            $password = Str::password(16);
        }

        Admin::create([
            'name' => config('munaqasa.super_admin.name'),
            'email' => $email,
            'password' => $password,
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        if ($generatedPassword) {
            $this->command?->warn("Super admin created: {$email} / {$password} (change it after first login).");
        }
    }
}
