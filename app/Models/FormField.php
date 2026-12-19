<?php

namespace App\Models;

use App\Enums\FieldStage;
use App\Enums\FieldType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormField extends Model
{
    protected $fillable = [
        'stage', 'type', 'field_key', 'label', 'help_text', 'is_required',
        'options', 'min_value', 'max_value', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'stage' => FieldStage::class,
            'type' => FieldType::class,
            'is_required' => 'boolean',
            'options' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(FormTemplate::class, 'form_template_id');
    }
}
