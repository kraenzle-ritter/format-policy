<?php

declare(strict_types=1);

namespace KraenzleRitter\FormatPolicy;

/**
 * Why a file has not reached the next `CheckLevel`.
 */
enum CheckGap: string
{
    case VirusFound = 'virus_found';
    case ChecksumMismatch = 'checksum_mismatch';
    case NoVirusCheck = 'no_virus_check';
    case NoChecksum = 'no_checksum';
    case Unidentified = 'unidentified';
    case Invalid = 'invalid';
    case Inconsistent = 'inconsistent';
    case NotValidated = 'not_validated';
    case NotValidatable = 'not_validatable';
    case NotAccepted = 'not_accepted';
    case NotListed = 'not_listed';
    case NotPreferred = 'not_preferred';

    public function label(): string
    {
        return __('format-policy::check-level.gap.'.$this->value);
    }
}
