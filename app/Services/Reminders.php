<?php

namespace App\Services;

use App\Enums\AparStage;
use App\Enums\CycleStatus;
use App\Enums\Role;
use App\Models\Apar;
use App\Models\User;
use App\Notifications\AparNotification;
use App\Support\Audit;

/**
 * Reminder emails: a few days before each due date (cycle "reminder_days") and daily for overdue APARs.
 * Each APAR is reminded at most once per day.
 */
class Reminders
{
    /** Run daily by the scheduler. */
    public function sendDaily(): int
    {
        $sent = 0;
        $apars = Apar::with(['cycle', 'employee', 'reportingOfficer', 'reviewingOfficer'])
            ->whereIn('stage', [AparStage::SelfAppraisal->value, AparStage::Reporting->value, AparStage::Reviewing->value, AparStage::AdminReview->value])
            ->whereHas('cycle', fn ($q) => $q->where('status', CycleStatus::Active->value))
            ->get();

        foreach ($apars as $apar) {
            $due = $apar->dueDate();
            if (! $due) {
                continue;
            }
            $daysLeft = (int) now()->startOfDay()->diffInDays($due->copy()->startOfDay(), false);
            $isReminderDay = in_array($daysLeft, $apar->cycle->reminderDayList(), true);
            if (($daysLeft < 0 || $isReminderDay) && $this->remind($apar, $daysLeft)) {
                $sent++;
            }
        }
        if ($sent) {
            Audit::log('reminders.sent', "Daily reminders sent: {$sent}");
        }

        return $sent;
    }

    /** "Send reminder to all overdue" button. */
    public function sendOverdue(bool $manual): int
    {
        $sent = 0;
        Apar::with(['cycle', 'employee', 'reportingOfficer', 'reviewingOfficer'])
            ->whereHas('cycle', fn ($q) => $q->where('status', CycleStatus::Active->value))
            ->overdue()->get()
            ->each(function (Apar $apar) use (&$sent) {
                if ($this->remind($apar, (int) now()->startOfDay()->diffInDays($apar->dueDate()->copy()->startOfDay(), false))) {
                    $sent++;
                }
            });
        Audit::log('reminders.sent', ($manual ? 'Manual' : 'Scheduled')." overdue reminders sent: {$sent}");

        return $sent;
    }

    private function remind(Apar $apar, int $daysLeft): bool
    {
        if ($apar->last_reminded_at && $apar->last_reminded_at->isToday()) {
            return false;
        }
        $recipients = match ($apar->stage) {
            AparStage::SelfAppraisal => collect([$apar->employee]),
            AparStage::Reporting => collect([$apar->reportingOfficer]),
            AparStage::Reviewing => collect([$apar->reviewingOfficer]),
            AparStage::AdminReview => User::active()->where('role', Role::Admin->value)->get(),
            default => collect(),
        };
        $recipients = $recipients->filter()->filter(fn ($u) => $u->is_active);
        // Escalate overdue officer stages to the next level as well.
        if ($daysLeft < -7 && $apar->stage === AparStage::Reporting && $apar->reviewingOfficer?->is_active) {
            $recipients->push($apar->reviewingOfficer);
        }
        if ($recipients->isEmpty()) {
            return false;
        }

        $what = $daysLeft < 0
            ? 'is overdue by '.abs($daysLeft).' day(s)'
            : ($daysLeft === 0 ? 'is due today' : "is due in {$daysLeft} day(s)");
        foreach ($recipients->unique('id') as $u) {
            $u->notify(new AparNotification(
                "Reminder: APAR of {$apar->employee->name} {$what}",
                ["Action on the APAR {$apar->cycle->name} of {$apar->employee->name} ({$apar->stage->label()}) {$what}.",
                    'Due date: '.$apar->dueDate()->format('d M Y').'.'],
                'Open e-APAR', route('apars.show', $apar)
            ));
        }
        $apar->forceFill(['last_reminded_at' => now()])->saveQuietly();

        return true;
    }
}
