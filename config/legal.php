<?php

/*
 * Pages « Mentions légales » et « Politique de confidentialité ».
 * RÈGLE : uniquement des informations OFFICIELLES fournies par le CCTP (null = « à confirmer par le CCTP »).
 * Passer 'valide' à true UNIQUEMENT après relecture par le service juridique du Centre :
 * tant qu'il vaut false, un bandeau signale que le texte n'est pas encore validé.
 */
return [
    'valide' => false,

    'editeur' => ['nom' => null, 'adresse' => null, 'email' => null, 'telephone' => null],
    'directeur_publication' => null,
    'hebergeur' => ['nom' => null, 'adresse' => null],

    'responsable_traitement' => null,   // personne ou service responsable des données personnelles
    'contact_donnees' => null,          // email ou adresse pour exercer ses droits
    'duree_conservation' => null,       // durées de conservation officielles, en toutes lettres
    'reglementation' => null,           // texte ou loi applicable, à préciser par le Centre
    'autorite_controle' => null,        // autorité de protection des données à citer
];
