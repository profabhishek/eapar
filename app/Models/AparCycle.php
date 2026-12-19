<?php

namespace App\Models;

use App\Enums\AparStage;
use App\Enums\CycleStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AparCycle extends Model
{
    protected $fillable = [
        'name', 'period_from', 'period_to', 'self_appraisal_due', 'reporting_due', 'reviewing_due',
        'admin_due', 'reviewing_enabled', 'representation_enabled', 'representation_days', 'reminder_days', 'status',
    ];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'self_appraisal_due' => 'date',
            'reporting_due' => 'date',
            'reviewing_due' => 'date',
            'admin_due' => 'date',
            'reviewing_enabled' => 'boolean',
            'representation_enabled' => 'boolean',
            'representation_days' => 'integer',
            'status' => CycleStatus::class,
        ];
    }

    public function apars(): HasMany
    {
        return $this->hasMany(Apar::class);
    }

    public function isActive(): bool
    {
        return $this->status === CycleStatus::Active;
    }

    /** Due date for the stage an APAR is in, or null when nothing is pending with a person. */
    public function dueDateFor(AparStage $stage): ?CarbonInterface
    {
        return match ($stage) {
            AparStage::SelfAppraisal => $this->self_appraisal_due,
            AparStage::Reporting => $this->reporting_due,
            AparStage::Reviewing => $this->reviewing_due,
            AparStage::AdminReview => $this->admin_due,
            default => null,
        };
    }

    /** @return int[] */
    public function reminderDayList(): array
    {
        return collect(explode(',', (string) $this->reminder_days))
            ->map(fn ($d) => (int) trim($d))->filter(fn ($d) => $d > 0)->unique()->values()->all();
    }
}
