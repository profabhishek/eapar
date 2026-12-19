<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormTemplate extends Model
{
    protected $fillable = ['name', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'version' => 'integer'];
    }

    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class)->orderBy('sort_order');
    }

    public function gradingSections(): HasMany
    {
        return $this->hasMany(GradingSection::class)->orderBy('sort_order');
    }

    public function designations(): HasMany
    {
        return $this->hasMany(Designation::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Frozen definition stored on each APAR at initiation.
     * Shape: {template_id, template_name, version, fields[], grading[], bands[]}
     */
    public function toSnapshot(): array
    {
        $this->loadMissing(['fields', 'gradingSections.parameters']);

        return [
            'template_id' => $this->id,
            'template_name' => $this->name,
            'version' => $this->version,
            'fields' => $this->fields->map(fn (FormField $f) => [
                'key' => $f->field_key,
                'stage' => $f->stage->value,
                'type' => $f->type->value,
                'label' => $f->label,
                'help_text' => $f->help_text,
                'required' => (bool) $f->is_required,
                'options' => $f->options ?? [],
                'min' => $f->min_value !== null ? (float) $f->min_value : null,
                'max' => $f->max_value !== null ? (float) $f->max_value : null,
            ])->values()->all(),
            'grading' => $this->gradingSections->map(fn (GradingSection $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'weight' => (int) $s->weight,
                'parameters' => $s->parameters->map(fn (GradingParameter $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                ])->values()->all(),
            ])->values()->all(),
            'bands' => GradeBand::orderByDesc('min_score')->get()
                ->map(fn (GradeBand $b) => ['label' => $b->label, 'min' => (float) $b->min_score])
                ->values()->all(),
        ];
    }
}
