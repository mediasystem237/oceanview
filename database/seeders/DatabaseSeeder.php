<?php

namespace Database\Seeders;

use App\Models\HotelSetting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', config('mail.admin_address'));
        $password = env('ADMIN_PASSWORD');

        if (! $password) {
            $password = Str::password(16);
            $this->command?->warn("ADMIN_PASSWORD non défini dans .env — mot de passe généré pour {$email} : {$password}");
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Gérant Ocean View',
                'password' => $password,
                'role' => User::ROLE_MANAGER,
                'email_verified_at' => now(),
                'invitation_accepted_at' => now(),
            ],
        );

        HotelSetting::current();
    }
}
