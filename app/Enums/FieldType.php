<?php

namespace App\Enums;

enum FieldType: string
{
    case Heading = 'heading';
    case Text = 'text';
    case Textarea = 'textarea';
    case Number = 'number';
    case Date = 'date';
    case Email = 'email';
    case Select = 'select';
    case Radio = 'radio';
    case Checkboxes = 'checkboxes';
    case YesNo = 'yes_no';

    public function label(): string
    {
        return match ($this) {
            self::Heading => 'Section heading (no input)',
            self::Text => 'Short text',
            self::Textarea => 'Long text (paragraph)',
            self::Number => 'Number',
            self::Date => 'Date',
            self::Email => 'Email',
            self::Select => 'Dropdown (choose one)',
            self::Radio => 'Radio buttons (choose one)',
            self::Checkboxes => 'Checkboxes (choose many)',
            self::YesNo => 'Yes / No',
        };
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::Select, self::Radio, self::Checkboxes], true);
    }

    public function isInput(): bool
    {
        return $this !== self::Heading;
    }

    /** What min/max mean for this type, or null if not used. */
    public function limitMeaning(): ?string
    {
        return match ($this) {
            self::Text, self::Textarea => 'length',
            self::Number => 'value',
            self::Checkboxes => 'selections',
            default => null,
        };
    }

    /** Hard upper limits enforced whatever the admin sets. */
    public function defaultMaxLength(): int
    {
        return match ($this) {
            self::Textarea => 5000,
            default => 255,
        };
    }
}
