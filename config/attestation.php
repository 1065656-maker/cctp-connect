<?php

/*
 * Modèle d'attestation. À faire valider par le CCTP : tant que "modele_valide" est false,
 * l'attestation imprimée porte la mention « MODÈLE PROVISOIRE ».
 * Ne renseigner que des informations OFFICIELLES (null = « à confirmer »).
 */
return [
    'modele_valide' => false,
    'signataire_nom' => null,
    'signataire_fonction' => null,
];
