<?php

/*
 * Contenu des emails envoyés aux candidats, un par événement de la candidature.
 * Les textes sont génériques : ils n'annoncent ni date, ni lieu, ni condition qui ne serait pas confirmée par le CCTP.
 * Tout changement de formulation se fait ici, à un seul endroit.
 */
return [
    'evenements' => [
        'soumise' => [
            'sujet' => 'Votre candidature a bien été reçue',
            'titre' => 'Candidature reçue',
            'message' => "Nous avons bien reçu votre candidature. Conservez votre numéro de dossier : il vous sera demandé pour toute question. Notre équipe va maintenant examiner votre dossier ; vous serez informé(e) à chaque étape.",
        ],
        'en_examen' => [
            'sujet' => "Votre candidature est en cours d'examen",
            'titre' => "Candidature en cours d'examen",
            'message' => "Votre dossier est actuellement examiné par notre équipe. Nous reviendrons vers vous dès qu'une décision sera prise.",
        ],
        'acceptee' => [
            'sujet' => 'Votre candidature est acceptée',
            'titre' => 'Candidature acceptée',
            'message' => "Nous avons le plaisir de vous informer que votre candidature est acceptée. Le Centre vous inscrira à une session ouverte de la formation ; vous recevrez un nouvel email dès que votre inscription sera confirmée.",
        ],
        'refusee' => [
            'sujet' => 'Réponse à votre candidature',
            'titre' => 'Candidature non retenue',
            'message' => "Après examen de votre dossier, nous ne sommes pas en mesure de donner une suite favorable à votre candidature. Pour obtenir plus d'informations, vous pouvez contacter le Centre aux coordonnées ci-dessous.",
        ],
        'complement' => [
            'sujet' => 'Complément de dossier demandé',
            'titre' => 'Complément de dossier demandé',
            'message' => "Votre dossier est incomplet ou nécessite une précision. Merci de le mettre à jour depuis votre espace, puis de le soumettre à nouveau.",
        ],
        'liste_attente' => [
            'sujet' => "Votre candidature est en liste d'attente",
            'titre' => "Candidature en liste d'attente",
            'message' => "Votre candidature est retenue mais, faute de place disponible pour le moment, elle est placée en liste d'attente. Nous vous contacterons si une place se libère.",
        ],
        'inscription_confirmee' => [
            'sujet' => 'Votre inscription est confirmée',
            'titre' => 'Inscription confirmée',
            'message' => "Votre inscription à la formation est définitivement confirmée. Retrouvez les informations de votre session dans la rubrique « Mes formations » de votre espace.",
        ],
    ],
];
