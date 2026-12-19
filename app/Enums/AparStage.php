<?php

namespace App\Enums;

enum AparStage: string
{
    case SelfAppraisal = 'self_appraisal';
    case Reporting = 'reporting';
    case Reviewing = 'reviewing';
    case AdminReview = 'admin_review';
    case Disclosed = 'disclosed';
    case Representation = 'representation';
    case Finalised = 'finalised';

    public function label(): string
    {
        return match ($this) {
            self::SelfAppraisal => 'Self-appraisal',
            self::Reporting => 'With Reporting Officer',
            self::Reviewing => 'With Reviewing Officer',
            self::AdminReview => 'With Administration',
            self::Disclosed => 'Disclosed to employee',
            self::Representation => 'Representation under consideration',
            self::Finalised => 'Finalised',
        };
    }

    public function step(): int
    {
        return match ($this) {
            self::SelfAppraisal => 1,
            self::Reporting => 2,
            self::Reviewing => 3,
            self::AdminReview => 4,
            self::Disclosed => 5,
            self::Representation => 6,
            self::Finalised => 7,
        };
    }

    /** Grades and officer remarks may be shown to the employee only from these stages. */
    public function isDisclosedToEmployee(): bool
    {
        return in_array($this, [self::Disclosed, self::Representation, self::Finalised], true);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::SelfAppraisal => 'text-bg-warning',
            self::Reporting, self::Reviewing => 'text-bg-primary',
            self::AdminReview => 'text-bg-info',
            self::Disclosed, self::Representation => 'text-bg-secondary',
            self::Finalised => 'text-bg-success',
        };
    }
}
