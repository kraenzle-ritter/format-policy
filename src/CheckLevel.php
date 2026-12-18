<?php

declare(strict_types=1);

namespace KraenzleRitter\FormatPolicy;

/**
 * How far a file in the archive has passed the checks, from 0 to 5; each
 * level requires the one before it. `CheckRating` finds it.
 */
enum CheckLevel: int
{
    /** The virus check or the checksum is missing, or failed. */
    case Unchecked = 0;

    /** Checksum kept, no virus found. */
    case Stored = 1;

    /** Format identified by PRONOM id. */
    case Identified = 2;

    /** Valid for its format; extension, content and PRONOM id agree. */
    case Validated = 3;

    /** The archive's format list accepts the format. */
    case Accepted = 4;

    /** The archive's format list prefers the format. */
    case Preferred = 5;

    public function label(): string
    {
        return __('format-policy::check-level.level.'.$this->value);
    }
}
