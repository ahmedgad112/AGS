<?php

namespace App\Enums;

/** Every permission the application checks, named `resource.ability`. */
enum Permission: string
{
    case AdminAccess = 'admin.access';
    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case RolesView = 'roles.view';
    case RolesCreate = 'roles.create';
    case RolesUpdate = 'roles.update';
    case RolesDelete = 'roles.delete';
    case SettingsView = 'settings.view';
    case SettingsUpdate = 'settings.update';
    case AuditView = 'audit.view';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
