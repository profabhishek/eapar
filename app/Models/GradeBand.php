<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeBand extends Model
{
    protected $fillable = ['label', 'min_score'];

    protected function casts(): array
    {
        return ['min_score' => 'decimal:2'];
    }
}
