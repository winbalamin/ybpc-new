<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\AgmImporter;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        try {
            $counts = app(AgmImporter::class)->import();
            $this->command?->info("Imported {$counts['shareholders']} shareholders and {$counts['users']} users from agm.");
        } catch (\Throwable $exception) {
            $this->command?->warn('Legacy agm import skipped: '.$exception->getMessage());
        }

        if (! User::query()->exists()) {
            User::query()->create([
                'fullname' => 'Administrator',
                'username' => 'admin',
                'password' => 'password',
                'user_active' => 'Y',
                'login_attempt' => 0,
            ]);
            $this->command?->info('Created default admin account (username: admin, password: password).');
        }
    }
}
