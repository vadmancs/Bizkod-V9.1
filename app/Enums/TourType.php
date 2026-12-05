<?php

namespace App\Enums;

enum TourType: string
{
    case Private = 'private';
    case Group = 'group';

    public function label(): string
    {
        return $this === self::Private ? 'Private tour' : 'Group tour';
    }
}
