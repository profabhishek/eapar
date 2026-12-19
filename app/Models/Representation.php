<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Representation extends Model
{
    protected $fillable = [];

    protected $hidden = ['representation', 'decision', 'revised_score'];

    protected function casts(): array
    {
        return [
            'representation' => 'encrypted',
            'decision' => 'encrypted',
            'revised_score' => 'encrypted',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function apar(): BelongsTo
    {
        return $this->belongsTo(Apar::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
