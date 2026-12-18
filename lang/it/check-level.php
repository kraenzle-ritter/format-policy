<?php

/*
 * The check level of a file and what keeps it from the next (CheckLevel, CheckGap).
 */

return [
    'name' => 'Livello di controllo',
    'level' => [
        0 => 'non controllato',
        1 => 'archiviato',
        2 => 'identificato',
        3 => 'validato',
        4 => 'accettato',
        5 => 'preferito',
    ],
    'gap' => [
        'virus_found' => 'Virus trovato',
        'checksum_mismatch' => 'La somma di controllo non corrisponde',
        'no_virus_check' => 'Nessun controllo antivirus',
        'no_checksum' => 'Nessuna somma di controllo',
        'unidentified' => 'Formato non identificato',
        'invalid' => 'Validazione del formato non superata',
        'inconsistent' => 'L’estensione, il contenuto e l’identificativo PRONOM si contraddicono',
        'not_validated' => 'Validazione del formato non eseguita',
        'not_validatable' => 'Per questo formato non esiste uno strumento di validazione',
        'not_accepted' => 'Formato non accettato nell’elenco dei formati',
        'not_listed' => 'Formato non presente nell’elenco dei formati',
        'not_preferred' => 'Formato accettato, ma non preferito',
    ],
];
