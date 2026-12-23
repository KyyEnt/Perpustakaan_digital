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
        $roleIds = $this->ensureRoles();

        $accounts = [
            [
                'nama' => 'Admin Perpustakaan',
                'email' => 'admin@perpustakaan.id',
                'password' => Hash::make('password123'),
                'role_id' => $roleIds['admin'],
                'status' => 'active',
                'last_login' => now(),
            ],
            [
                'nama' => 'Petugas Perpustakaan',
                'email' => 'petugas@perpustakaan.id',
                'password' => Hash::make('password123'),
                'role_id' => $roleIds['petugas'],
                'status' => 'active',
                'last_login' => now(),
            ],
            [
                'nama' => 'Anggota Perpustakaan',
                'email' => 'anggota@perpustakaan.id',
                'password' => Hash::make('password123'),
                'role_id' => $roleIds['anggota'],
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

    /**
     * @return array<string, int>
     */
    private function ensureRoles(): array
    {
        $roles = ['admin', 'petugas', 'anggota'];
        $roleIds = [];

        if (!Schema::hasTable('roles')) {
            return [
                'admin' => 1,
                'petugas' => 2,
                'anggota' => 3,
            ];
        }

        $roleColumns = Schema::getColumnListing('roles');
        $hasTimestamps = in_array('created_at', $roleColumns, true)
            && in_array('updated_at', $roleColumns, true);

        foreach ($roles as $roleName) {
            $existing = DB::table('roles')->where('role', $roleName)->first();

            if ($existing) {
                $roleIds[$roleName] = (int) $existing->id;
                continue;
            }

            $payload = ['role' => $roleName];
            if ($hasTimestamps) {
                $payload['created_at'] = now();
                $payload['updated_at'] = now();
            }

            $roleIds[$roleName] = (int) DB::table('roles')->insertGetId($payload);
        }

        return $roleIds;
    }
}