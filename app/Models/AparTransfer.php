<?php

namespace App\Models;

use App\Enums\TransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AparTransfer extends Model
{
    protected $fillable = [];

    protected function casts(): array
    {
        return ['status' => TransferStatus::class, 'responded_at' => 'datetime'];
    }

    public function apar(): BelongsTo
    {
        return $this->belongsTo(Apar::class);
    }

    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function roleLabel(): string
    {
        return $this->officer_role === 'reviewing' ? 'Reviewing Officer' : 'Reporting Officer';
    }
}
