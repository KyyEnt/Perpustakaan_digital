<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roleId = $this->resolveRoleId();

        $accounts = [
            [
                'nama' => 'Anggota Perpustakaan',
                'email' => 'anggota@perpustakaan.id',
                'password' => Hash::make('password123'),
                'role_id' => $roleId,
                'status' => 'active',
                'last_login' => now(),
            ],
            [
                'nama' => 'Pustakawan Admin',
                'email' => 'pustakawan@perpustakaan.id',
                'password' => Hash::make('password123'),
                'role_id' => $roleId,
                'status' => 'active',
                'last_login' => now(),
            ],
        ];

        $hasDeletedAt = Schema::hasColumn('users', 'deleted_at');

        foreach ($accounts as $account) {
            if ($hasDeletedAt) {
                $account['deleted_at'] = null;
            }

            User::updateOrCreate(
                ['email' => $account['email']],
                $account
            );
        }
    }

    private function resolveRoleId(): int
    {
        if (!Schema::hasTable('roles')) {
            return 1;
        }

        $existingRole = DB::table('roles')->orderBy('id')->first();
        if ($existingRole) {
            return (int) $existingRole->id;
        }

        $roleColumns = Schema::getColumnListing('roles');
        $payload = [];

        foreach (['nama', 'nama_role', 'name', 'title'] as $col) {
            if (in_array($col, $roleColumns, true)) {
                $payload[$col] = 'Anggota';
                break;
            }
        }

        if (in_array('created_at', $roleColumns, true)) {
            $payload['created_at'] = now();
        }
        if (in_array('updated_at', $roleColumns, true)) {
            $payload['updated_at'] = now();
        }

        return (int) DB::table('roles')->insertGetId($payload);
    }
}