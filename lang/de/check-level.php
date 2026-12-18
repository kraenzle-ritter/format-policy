<?php

/*
 * The check level of a file and what keeps it from the next (CheckLevel, CheckGap).
 */

return [
    'name' => 'Prüfstufe',
    'level' => [
        0 => 'ungeprüft',
        1 => 'gespeichert',
        2 => 'erkannt',
        3 => 'geprüft',
        4 => 'akzeptiert',
        5 => 'bevorzugt',
    ],
    'gap' => [
        'virus_found' => 'Virus gefunden',
        'checksum_mismatch' => 'Die Prüfsumme stimmt nicht',
        'no_virus_check' => 'Keine Virenprüfung',
        'no_checksum' => 'Keine Prüfsumme',
        'unidentified' => 'Format nicht erkannt',
        'invalid' => 'Formatprüfung nicht bestanden',
        'inconsistent' => 'Endung, Inhalt und PRONOM-ID widersprechen sich',
        'not_validated' => 'Formatprüfung nicht durchgeführt',
        'not_validatable' => 'Für dieses Format gibt es kein Prüfwerkzeug',
        'not_accepted' => 'Format auf der Formatliste nicht akzeptiert',
        'not_listed' => 'Format nicht auf der Formatliste',
        'not_preferred' => 'Format akzeptiert, aber nicht bevorzugt',
    ],
];
