<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'label', 'module'])]
class Permission extends Model
{
    use Auditable;

    protected string $auditModule = 'permissions';
}
