<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F01 - Historique des revisions post-validation (RG-F01-09).
 * Pas de workflow : chaque revision est tracee avec motif obligatoire.
 */
class ProgramRevision extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'program_id',
        'program_line_id',
        'target',
        'motif',
        'before_data',
        'after_data',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'before_data' => 'array',
            'after_data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public const TARGETS = ['program', 'line_create', 'line_update', 'line_delete'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function programLine(): BelongsTo
    {
        return $this->belongsTo(ProgramLine::class, 'program_line_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
