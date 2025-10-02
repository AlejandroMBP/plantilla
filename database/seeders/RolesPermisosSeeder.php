<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolesPermisosSeeder extends Seeder
{
    public function run(): void
    {
        // 1) Reset cache de Spatie
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $guard = 'web'; // ajusta si usas otro guard

        // 2) Crear permisos
        $nombresPermisos = [
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'permissions.view',
            'permissions.create',
            'permissions.edit',
            'permissions.delete',
        ];

        foreach ($nombresPermisos as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => $guard]);
        }

        // Helper para obtener modelos Permission por nombre
        $getPerms = fn(array $names) =>
            Permission::whereIn('name', $names)->where('guard_name', $guard)->get();

        // 3) Crear roles
        $rolAdmin     = Role::firstOrCreate(['name' => 'admin',             'guard_name' => $guard]);
        $rolVer       = Role::firstOrCreate(['name' => 'ver usuarios',      'guard_name' => $guard]);
        $rolCrear     = Role::firstOrCreate(['name' => 'crear usuarios',    'guard_name' => $guard]);
        $rolEditar    = Role::firstOrCreate(['name' => 'editar usuarios',   'guard_name' => $guard]);
        $rolEliminar  = Role::firstOrCreate(['name' => 'eliminar usuarios', 'guard_name' => $guard]);

        // 4) Asignar permisos con MODELOS, no solo strings
        $rolAdmin->syncPermissions(Permission::where('guard_name', $guard)->get());
        $rolVer->syncPermissions($getPerms(['users.view']));
        $rolCrear->syncPermissions($getPerms(['users.create']));
        $rolEditar->syncPermissions($getPerms(['users.edit']));
        $rolEliminar->syncPermissions($getPerms(['users.delete']));

        // 5) Usuario admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            ['name' => 'Administrador', 'password' => Hash::make('123456789')]
        );

        if (! $admin->hasRole('admin')) {
            $admin->assignRole($rolAdmin);
        }

        // 6) Reset cache otra vez
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}