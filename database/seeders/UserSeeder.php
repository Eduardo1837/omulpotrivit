<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('parola123');

        $users = [
            // --- Existing showcase accounts (preserved) ---
            [
                'name' => 'Eduard-Valentin Aparaschivei',
                'email' => 'eduard@master.usv',
                'phone' => '0700112233',
                'city' => 'Suceava',
                'role' => 'admin',
            ],
            [
                'name' => 'Andrei Popescu',
                'email' => 'andrei@example.com',
                'phone' => '0711223344',
                'city' => 'Suceava',
                'role' => 'user',
            ],
            [
                'name' => 'Maria Ionescu',
                'email' => 'maria@example.com',
                'phone' => '0799887766',
                'city' => 'Botoșani',
                'role' => 'user',
            ],

            // --- Additional realistic Romanian users (12 new -> 15 total) ---
            [
                'name' => 'Elena Dumitrescu',
                'email' => 'elena.dumitrescu@example.com',
                'phone' => '0722334455',
                'city' => 'Iași',
                'role' => 'user',
            ],
            [
                'name' => 'Alexandru Marinescu',
                'email' => 'alex.marinescu@example.com',
                'phone' => '0733445566',
                'city' => 'Cluj-Napoca',
                'role' => 'user',
            ],
            [
                'name' => 'Ioana Radu',
                'email' => 'ioana.radu@example.com',
                'phone' => '0744556677',
                'city' => 'București',
                'role' => 'user',
            ],
            [
                'name' => 'Mihai Gheorghe',
                'email' => 'mihai.gheorghe@example.com',
                'phone' => '0755667788',
                'city' => 'Brașov',
                'role' => 'user',
            ],
            [
                'name' => 'Cristina Stanciu',
                'email' => 'cristina.stanciu@example.com',
                'phone' => '0766778899',
                'city' => 'Timișoara',
                'role' => 'user',
            ],
            [
                'name' => 'Vlad Moldovan',
                'email' => 'vlad.moldovan@example.com',
                'phone' => '0721998877',
                'city' => 'Suceava',
                'role' => 'user',
            ],
            [
                'name' => 'Raluca Diaconu',
                'email' => 'raluca.diaconu@example.com',
                'phone' => '0731887766',
                'city' => 'Iași',
                'role' => 'user',
            ],
            [
                'name' => 'Bogdan Enache',
                'email' => 'bogdan.enache@example.com',
                'phone' => '0741776655',
                'city' => 'București',
                'role' => 'user',
            ],
            [
                'name' => 'Diana Munteanu',
                'email' => 'diana.munteanu@example.com',
                'phone' => '0751665544',
                'city' => 'Sibiu',
                'role' => 'user',
            ],
            [
                'name' => 'Cătălin Nistor',
                'email' => 'catalin.nistor@example.com',
                'phone' => '0761554433',
                'city' => 'Oradea',
                'role' => 'user',
            ],
            // Free-plan / client-only users (0 listings — useful for testing quota & reviews)
            [
                'name' => 'Sorina Petrescu',
                'email' => 'sorina.petrescu@example.com',
                'phone' => '0724112233',
                'city' => 'Constanța',
                'role' => 'user',
            ],
            [
                'name' => 'Răzvan Tudor',
                'email' => 'razvan.tudor@example.com',
                'phone' => '0734223344',
                'city' => 'Botoșani',
                'role' => 'user',
            ],
        ];

        foreach ($users as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'password' => $password,
                ])
            );

            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
        }
    }
}
