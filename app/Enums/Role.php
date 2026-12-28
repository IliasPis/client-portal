<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Staff = 'staff';
    case Client = 'client';

    /** @return list<self> */
    public static function staffSide(): array
    {
        return [self::SuperAdmin, self::Admin, self::Staff];
    }

    /** @return list<Permission> */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => Permission::cases(),
            self::Admin => $this->allExcept(Permission::ViewAuditLog),
            self::Staff => $this->allExcept(
                Permission::ViewAuditLog,
                Permission::ManageSettings,
                Permission::ViewServiceCosts,
            ),
            // What a client may reach follows from the client they belong
            // to and from their ContactRights, never from a permission.
            self::Client => [],
        };
    }

    /** @return list<Permission> */
    private function allExcept(Permission ...$withheld): array
    {
        return array_values(array_filter(
            Permission::cases(),
            fn (Permission $permission) => ! in_array($permission, $withheld, true),
        ));
    }
}
