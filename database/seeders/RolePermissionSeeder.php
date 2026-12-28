<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionRecord;
use Spatie\Permission\Models\Role as RoleRecord;
use Spatie\Permission\PermissionRegistrar;

/** Copies App\Enums\Role and App\Enums\Permission into the database. */
class RolePermissionSeeder extends Seeder
{
    public function run(PermissionRegistrar $registrar): void
    {
        $registrar->forgetCachedPermissions();

        foreach (Permission::cases() as $permission) {
            PermissionRecord::findOrCreate($permission->value);
        }

        foreach (Role::cases() as $role) {
            RoleRecord::findOrCreate($role->value)->syncPermissions($role->permissions());
        }
    }
}
