<?php

namespace App\Support;

/**
 * Who comes on a tour: adults pay the full price, children pay less,
 * babies are free and do not take a place.
 */
final readonly class Party
{
    public function __construct(
        public int $adults,
        public int $children = 0,
        public int $babies = 0,
    ) {}

    /** Paying people – these count against the tour's limits. */
    public function seats(): int
    {
        return $this->adults + $this->children;
    }

    /** Everybody, babies included. */
    public function people(): int
    {
        return $this->adults + $this->children + $this->babies;
    }

    /** "2 adults, 1 child, 1 baby" */
    public function label(): string
    {
        return self::describe($this->adults, $this->children, $this->babies);
    }

    public static function describe(int $adults, int $children, int $babies = 0): string
    {
        $parts = [$adults.' '.($adults === 1 ? 'adult' : 'adults')];
        if ($children > 0) {
            $parts[] = $children.' '.($children === 1 ? 'child' : 'children');
        }
        if ($babies > 0) {
            $parts[] = $babies.' '.($babies === 1 ? 'baby' : 'babies');
        }

        return implode(', ', $parts);
    }
}
