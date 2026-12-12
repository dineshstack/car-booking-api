<?php

namespace App\Enums;

enum Gender: string
{
    case Male = 'male';
    case Female = 'female';
    case Other = 'other';
    case PreferNotToSay = 'prefer_not_to_say';

    /**
     * The text people see, such as "Prefer not to say".
     */
    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
