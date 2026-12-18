<?php

declare(strict_types=1);

namespace KraenzleRitter\FormatPolicy;

/**
 * How an archive's format list rates a format; a format that is not on the
 * list has none. The values are those of Anton's format list.
 */
enum FormatListLevel: string
{
    case Preferred = 'preferred';

    case Accepted = 'accepted';

    case NotAccepted = 'not_accepted';
}
