<?php

namespace App\Models;

use App\Enums\ServiceGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Designation extends Model
{
    protected $fillable = ['name', 'service_group', 'level', 'form_template_id', 'is_active'];

    protected function casts(): array
    {
        return ['service_group' => ServiceGroup::class, 'level' => 'integer', 'is_active' => 'boolean'];
    }

    public function formTemplate(): BelongsTo
    {
        return $this->belongsTo(FormTemplate::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
