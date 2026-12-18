<?php

declare(strict_types=1);

namespace KraenzleRitter\FormatPolicy;

/**
 * A file's `CheckLevel` and what keeps it from the next one.
 *
 * It sums up checks that were made elsewhere and makes none itself. The level
 * is an evaluation, not a preservation event: it changes when the file is
 * checked again or the archive changes its format list, and may be computed
 * anew at any time. It rates the file, not its content: a blurred scan may
 * have the highest level.
 */
final readonly class CheckRating
{
    private function __construct(
        public CheckLevel $level,
        public ?CheckGap $gap,
    ) {}

    /**
     * Give the latest outcome of each check.
     *
     * @param  bool|null  $fixity  the checksum is kept and was right when last compared; null: there is none
     * @param  bool|null  $virusFree  null: not checked
     * @param  string|null  $pronomId  null, blank or Siegfried's `UNKNOWN`: not identified
     * @param  bool  $consistent  false: extension, content and PRONOM id contradict each other
     * @param  FormatListLevel|null  $listed  null: not on the archive's format list
     */
    public static function of(
        ?bool $fixity,
        ?bool $virusFree,
        ?string $pronomId,
        ValidationState $validation,
        bool $consistent,
        ?FormatListLevel $listed,
    ): self {
        // Within a level, what was found wrong comes before what is missing.
        return match (true) {
            $virusFree === false => new self(CheckLevel::Unchecked, CheckGap::VirusFound),
            $fixity === false => new self(CheckLevel::Unchecked, CheckGap::ChecksumMismatch),
            $virusFree === null => new self(CheckLevel::Unchecked, CheckGap::NoVirusCheck),
            $fixity === null => new self(CheckLevel::Unchecked, CheckGap::NoChecksum),

            self::isUnidentified($pronomId) => new self(CheckLevel::Stored, CheckGap::Unidentified),

            $validation === ValidationState::Invalid => new self(CheckLevel::Identified, CheckGap::Invalid),
            ! $consistent => new self(CheckLevel::Identified, CheckGap::Inconsistent),
            $validation === ValidationState::NotValidated => new self(CheckLevel::Identified, CheckGap::NotValidated),
            $validation === ValidationState::NotValidatable => new self(CheckLevel::Identified, CheckGap::NotValidatable),

            $listed === null => new self(CheckLevel::Validated, CheckGap::NotListed),
            $listed === FormatListLevel::NotAccepted => new self(CheckLevel::Validated, CheckGap::NotAccepted),
            $listed === FormatListLevel::Accepted => new self(CheckLevel::Accepted, CheckGap::NotPreferred),

            default => new self(CheckLevel::Preferred, null),
        };
    }

    private static function isUnidentified(?string $pronomId): bool
    {
        return in_array(strtoupper(trim((string) $pronomId)), ['', 'UNKNOWN', 'UNKNOWN-FORMAT'], true);
    }
}
