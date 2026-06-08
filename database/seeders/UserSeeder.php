<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'John Doe',
                'email' => 'john@test.com'
            ],
            [
                'name' => 'Jane Doe',
                'email' => 'jane@test.com'
            ],
            [
                'name' => 'Mike',
                'email' => 'mike@test.com'
            ],
            [
                'name' => 'Sarah',
                'email' => 'sarah@test.com'
            ],[
                'name' => 'Alex',
                'email' => 'alex@test.com'
            ]
        ];

        $role = Role::where('name', 'user')->first();

        foreach ($users as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make('password'),
                ]
            );

            $user->roles()->syncWithoutDetaching([$role->id]);
        }
    }
}
