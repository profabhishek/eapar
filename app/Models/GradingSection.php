<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingSection extends Model
{
    protected $fillable = ['name', 'weight', 'sort_order'];

    protected function casts(): array
    {
        return ['weight' => 'integer', 'sort_order' => 'integer'];
    }

    public function parameters(): HasMany
    {
        return $this->hasMany(GradingParameter::class)->orderBy('sort_order');
    }
}
