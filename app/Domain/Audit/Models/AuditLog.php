<?php

namespace App\Domain\Audit\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'action', 'entity_type', 'entity_id',
        'ip_address', 'user_agent', 'request_body', 'response_status',
        'source',
        'previous_hash', 'current_hash',
    ];

    protected function casts(): array
    {
        return [
            'request_body' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Phase 0 L1-08 : hash chaine SHA-256.
     * current_hash = sha256(previous_hash + payload serialise deterministique).
     */
    public function computeCurrentHash(string $previousHash): string
    {
        $payload = json_encode([
            'id' => $this->id,
            'user_id' => $this->user_id,
            'action' => $this->action,
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'ip_address' => $this->ip_address,
            'request_body' => $this->request_body,
            'response_status' => $this->response_status,
            'source' => $this->source,
            'created_at' => $this->created_at?->toIso8601String(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        return hash('sha256', $previousHash . $payload);
    }

    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';
}
