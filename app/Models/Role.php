<?php

namespace App\Models;

use App\Enums\RoleName;
use App\Models\Concerns\Auditable;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int $id
 * @property string $name
 */
class Role extends SpatieRole
{
    use Auditable;

    public function isDefault(): bool
    {
        return RoleName::tryFrom($this->name) !== null;
    }
}
