<?php

namespace App\Enums;

/** Roles that ship with the platform. Administrators may add their own beside these. */
enum RoleName: string
{
    case SuperAdmin = 'Super Admin';
    case Admin = 'Admin';
    case ProjectManager = 'Project Manager';
    case Developer = 'Developer';
    case Designer = 'Designer';
    case Accountant = 'Accountant';
    case SupportEmployee = 'Support Employee';
    case Client = 'Client';
}
