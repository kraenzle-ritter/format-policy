<?php

/*
 * The check level of a file and what keeps it from the next (CheckLevel, CheckGap).
 */

return [
    'name' => 'Check level',
    'level' => [
        0 => 'unchecked',
        1 => 'stored',
        2 => 'identified',
        3 => 'validated',
        4 => 'accepted',
        5 => 'preferred',
    ],
    'gap' => [
        'virus_found' => 'Virus found',
        'checksum_mismatch' => 'The checksum does not match',
        'no_virus_check' => 'No virus check',
        'no_checksum' => 'No checksum',
        'unidentified' => 'Format not identified',
        'invalid' => 'Format validation failed',
        'inconsistent' => 'Extension, content and PRONOM id contradict each other',
        'not_validated' => 'Format validation not carried out',
        'not_validatable' => 'There is no validator for this format',
        'not_accepted' => 'Format not accepted on the format list',
        'not_listed' => 'Format not on the format list',
        'not_preferred' => 'Format accepted, but not preferred',
    ],
];
