<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['role', 'permission_id'])]
class RolePermission extends Model
{
    use Auditable;

    protected string $auditModule = 'rolePermissions';
}
