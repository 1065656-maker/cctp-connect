<?php

/*
 * Règles des candidatures.
 * ATTENTION : liste de pièces PROVISOIRE, à valider avec le CCTP (pièces exigées, caractère obligatoire).
 */
return [
    'pieces' => [
        'piece_identite' => ['libelle' => "Pièce d'identité", 'obligatoire' => true],
        'diplome' => ['libelle' => 'Dernier diplôme ou attestation', 'obligatoire' => true],
        'cv' => ['libelle' => 'Curriculum vitae', 'obligatoire' => false],
        'autre_justificatif' => ['libelle' => 'Autre justificatif (facultatif)', 'obligatoire' => false],
    ],

    'extensions' => ['pdf', 'jpg', 'jpeg', 'png'],
    'taille_max_ko' => 5120, // 5 Mo
];
