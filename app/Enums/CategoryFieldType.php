<?php

namespace App\Enums;

enum CategoryFieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Number = 'number';
    case Select = 'select';
    case MultiSelect = 'multi_select';
    case Checkbox = 'checkbox';
    case Date = 'date';

    /**
     * Whether the field type requires a predefined list of options.
     */
    public function requiresOptions(): bool
    {
        return in_array($this, [self::Select, self::MultiSelect], true);
    }
}
