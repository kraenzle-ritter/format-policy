<?php

/*
 * The check level of a file and what keeps it from the next (CheckLevel, CheckGap).
 */

return [
    'name' => 'Niveau de contrôle',
    'level' => [
        0 => 'non contrôlé',
        1 => 'enregistré',
        2 => 'identifié',
        3 => 'validé',
        4 => 'accepté',
        5 => 'privilégié',
    ],
    'gap' => [
        'virus_found' => 'Virus trouvé',
        'checksum_mismatch' => 'La somme de contrôle ne correspond pas',
        'no_virus_check' => 'Aucun contrôle antivirus',
        'no_checksum' => 'Aucune somme de contrôle',
        'unidentified' => 'Format non identifié',
        'invalid' => 'Validation du format échouée',
        'inconsistent' => 'L’extension, le contenu et l’identifiant PRONOM se contredisent',
        'not_validated' => 'Validation du format non effectuée',
        'not_validatable' => 'Il n’existe pas d’outil de validation pour ce format',
        'not_accepted' => 'Format non accepté dans la liste des formats',
        'not_listed' => 'Format absent de la liste des formats',
        'not_preferred' => 'Format accepté, mais non privilégié',
    ],
];
