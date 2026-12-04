<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = config('bank-sampah.admin');
        $adminCredentials = array_map(
            static fn ($value): string => is_string($value) ? trim($value) : '',
            $admin
        );
        $adminCredentials['name'] = $adminCredentials['name'] !== ''
            ? $adminCredentials['name']
            : 'Administrator';

        if ($adminCredentials['email'] !== '' || $adminCredentials['password'] !== '') {
            if ($adminCredentials['email'] === '' || $adminCredentials['password'] === '') {
                throw new InvalidArgumentException(
                    'Set BANK_SAMPAH_ADMIN_EMAIL and BANK_SAMPAH_ADMIN_PASSWORD together. BANK_SAMPAH_ADMIN_NAME is optional.'
                );
            }

            if (strlen($adminCredentials['password']) < 12) {
                throw new InvalidArgumentException('BANK_SAMPAH_ADMIN_PASSWORD must contain at least 12 characters.');
            }

            User::updateOrCreate(
                ['email' => $adminCredentials['email']],
                [
                    'name' => $adminCredentials['name'],
                    'password' => $adminCredentials['password'],
                    'role' => User::ROLE_ADMIN,
                    'account_status' => User::ACCOUNT_APPROVED,
                ]
            );
        }

        foreach ([
            ['name' => 'Plastik', 'price_per_kg' => 2500],
            ['name' => 'Kertas', 'price_per_kg' => 1800],
            ['name' => 'Kardus', 'price_per_kg' => 2200],
            ['name' => 'Logam', 'price_per_kg' => 7000],
            ['name' => 'Botol kaca', 'price_per_kg' => 1000],
        ] as $category) {
            WasteCategory::firstOrCreate(['name' => $category['name']], $category);
        }
    }
}
