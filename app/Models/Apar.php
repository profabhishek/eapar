<?php

namespace App\Models;

use App\Enums\AparStage;
use App\Enums\TransferStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One APAR of one employee for one cycle.
 *
 * Confidential columns use Laravel's "encrypted" casts (AES-256 with APP_KEY), so grades and
 * remarks are unreadable in the database, backups and dumps without the application key.
 */
class Apar extends Model
{
    // Only non-confidential bookkeeping may be mass-assigned; workflow fields are set by AparWorkflow.
    protected $fillable = [];

    protected $hidden = [
        'employee_data', 'reporting_data', 'reporting_grades', 'reporting_score', 'reviewing_data',
        'reviewing_grades', 'reviewing_score', 'final_score', 'final_grade', 'return_remark', 'form_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'stage' => AparStage::class,
            'form_snapshot' => 'array',
            'employee_data' => 'encrypted:array',
            'reporting_data' => 'encrypted:array',
            'reporting_grades' => 'encrypted:array',
            'reporting_score' => 'encrypted',
            'reviewing_data' => 'encrypted:array',
            'reviewing_grades' => 'encrypted:array',
            'reviewing_score' => 'encrypted',
            'final_score' => 'encrypted',
            'final_grade' => 'encrypted',
            'return_remark' => 'encrypted',
            'self_submitted_at' => 'datetime',
            'reporting_submitted_at' => 'datetime',
            'reviewing_submitted_at' => 'datetime',
            'accepted_at' => 'datetime',
            'disclosed_at' => 'datetime',
            'representation_due' => 'date',
            'finalised_at' => 'datetime',
            'last_reminded_at' => 'datetime',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AparCycle::class, 'apar_cycle_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function reportingOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporting_officer_id');
    }

    public function reviewingOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewing_officer_id');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(AparTransfer::class)->latest();
    }

    public function pendingTransfer(): HasOne
    {
        return $this->hasOne(AparTransfer::class)->where('status', TransferStatus::Pending->value);
    }

    public function representation(): HasOne
    {
        return $this->hasOne(Representation::class);
    }

    /** Custom fields of the frozen form for one stage. */
    public function fieldsFor(string $stage): array
    {
        return array_values(array_filter(
            $this->form_snapshot['fields'] ?? [],
            fn (array $f) => $f['stage'] === $stage
        ));
    }

    public function grading(): array
    {
        return $this->form_snapshot['grading'] ?? [];
    }

    public function scopeOverdue(Builder $q): Builder
    {
        $today = now()->toDateString();

        return $q->whereHas('cycle', function (Builder $c) use ($today) {
            $c->where(function (Builder $w) use ($today) {
                $w->where(fn ($x) => $x->where('apars.stage', AparStage::SelfAppraisal->value)->where('self_appraisal_due', '<', $today))
                    ->orWhere(fn ($x) => $x->where('apars.stage', AparStage::Reporting->value)->where('reporting_due', '<', $today))
                    ->orWhere(fn ($x) => $x->where('apars.stage', AparStage::Reviewing->value)->where('reviewing_due', '<', $today))
                    ->orWhere(fn ($x) => $x->where('apars.stage', AparStage::AdminReview->value)->where('admin_due', '<', $today));
            });
        });
    }

    public function isOverdue(): bool
    {
        $due = $this->cycle?->dueDateFor($this->stage);

        return $due !== null && $due->lt(now()->startOfDay());
    }

    public function dueDate(): ?CarbonInterface
    {
        return $this->cycle?->dueDateFor($this->stage);
    }
}
