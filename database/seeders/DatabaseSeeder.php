<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@spendly.app'],
            ['name' => 'Demo User', 'password' => Hash::make('password')]
        );

        static::seedDefaultCategories($user->id);
    }

    public static function seedDefaultCategories(int $userId): void
    {
        $defaults = [
            ['name' => 'Food & Dining',  'type' => 'expense', 'color' => '#f59e0b'],
            ['name' => 'Transport',      'type' => 'expense', 'color' => '#3b82f6'],
            ['name' => 'Housing',        'type' => 'expense', 'color' => '#8b5cf6'],
            ['name' => 'Entertainment',  'type' => 'expense', 'color' => '#ec4899'],
            ['name' => 'Healthcare',     'type' => 'expense', 'color' => '#ef4444'],
            ['name' => 'Education',      'type' => 'expense', 'color' => '#06b6d4'],
            ['name' => 'Shopping',       'type' => 'expense', 'color' => '#f97316'],
            ['name' => 'Utilities',      'type' => 'expense', 'color' => '#14b8a6'],
            ['name' => 'Other Expense',  'type' => 'expense', 'color' => '#6b7280'],
            ['name' => 'Salary',         'type' => 'income',  'color' => '#10b981'],
            ['name' => 'Freelance',      'type' => 'income',  'color' => '#6C47FF'],
            ['name' => 'Investments',    'type' => 'income',  'color' => '#84cc16'],
            ['name' => 'Other Income',   'type' => 'income',  'color' => '#22d3ee'],
        ];

        foreach ($defaults as $cat) {
            Category::firstOrCreate(
                [
                    'user_id' => $userId,
                    'name'    => $cat['name'],
                    'type'    => $cat['type'],
                ],
                [
                    'user_id'    => $userId,
                    'name'       => $cat['name'],
                    'type'       => $cat['type'],
                    'color'      => $cat['color'],
                    'icon'       => 'circle',
                    'is_default' => true,
                ]
            );
        }
    }
}