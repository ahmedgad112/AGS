<?php

namespace App\Enums;

/** Who the company is signing with. */
enum ContractParty: string
{
    case Client = 'client';
    case Employee = 'employee';
    case Partner = 'partner';

    /** What a person also needs to see these: employment contracts show pay, referral ones show percentages. */
    public function permission(): ?Permission
    {
        return match ($this) {
            self::Client => null,
            self::Employee => Permission::EmployeesFinancials,
            self::Partner => Permission::ProjectsFinancials,
        };
    }
}
