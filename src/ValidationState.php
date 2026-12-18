<?php

declare(strict_types=1);

namespace KraenzleRitter\FormatPolicy;

/**
 * What is known of a file's validity for its format.
 */
enum ValidationState: string
{
    case Valid = 'valid';

    case Invalid = 'invalid';

    /** There is a validator, but it has not run or could not finish. */
    case NotValidated = 'not_validated';

    /** There is no validator for the format. */
    case NotValidatable = 'not_validatable';
}
