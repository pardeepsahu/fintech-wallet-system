<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            $userRole = Role::where('name', 'user')->firstOrFail();

            $user->roles()->syncWithoutDetaching([$userRole->id]);

            Wallet::firstOrCreate(['user_id' => $user->id]);

            $token = $user->createToken('user-token')->plainTextToken;

            return [
                'user' => $user->load('roles'),
                'token' => $token,
            ];
        });
    }

    public function login(array $credentials): array
    {
        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['Invalid credentials.']]);
        }

        $tokenName = $user->roles()->where('name', 'admin')->exists() ? 'admin-token' : 'user-token';

        $token = $user->createToken($tokenName)->plainTextToken;

        return [
            'user' => $user->load('roles'),
            'token' => $token,
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}