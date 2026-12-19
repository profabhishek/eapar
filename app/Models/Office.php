<?php

namespace App\Models;

use App\Enums\OfficeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Office extends Model
{
    protected $fillable = ['name', 'type', 'city', 'country', 'is_active'];

    protected function casts(): array
    {
        return ['type' => OfficeType::class, 'is_active' => 'boolean'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
