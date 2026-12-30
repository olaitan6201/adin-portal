<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'application_id',
    'document_type',
    'file_path',
    'original_name',
    'mime_type',
    'file_size',
    'status',
    'rejection_note',
    'reviewed_by',
    'reviewed_at',
])]
class ApplicationDocument extends Model
{
    use Auditable;

    protected string $auditModule = 'applicationDocuments';

    protected function casts(): array
    {
        return [
            'document_type' => DocumentType::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
