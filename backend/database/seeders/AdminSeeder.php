<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Local-only accounts (TECH_STACK §6.4).
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['admin@konsumencerdas.test', 'Admin KonsumenCerdas', 'admin'],
            ['user@konsumencerdas.test', 'Pengguna Contoh', 'user'],
        ];

        foreach ($accounts as [$email, $name, $role]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password', 'research_consent' => true, 'consent_at' => now()],
            );
            $user->role = $role;
            $user->save();
        }
    }
}
