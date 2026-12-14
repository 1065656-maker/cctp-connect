CCTP CONNECT — {!! $nomCentre !!}

{!! $titre !!}

Bonjour {!! $nomComplet !!},

{!! $texte !!}
@if (filled($messageComplement))

Message du Centre :
{!! $messageComplement !!}
@endif

Numéro de dossier : {!! $numeroDossier ?? "En cours d'attribution" !!}
Formation : {!! $formation !!}
@if ($session)
{!! $libelleSession !!} : {!! $session !!}
@endif
Statut : {!! $statut !!}

Voir ma candidature : {!! $lien !!}

--
{!! $nomCentre !!} — {!! $rattachement !!}
@forelse ($contact as $cle => $valeur)
{!! ['adresse' => 'Adresse', 'telephone' => 'Téléphone', 'email' => 'Email', 'horaires' => 'Horaires'][$cle] ?? $cle !!} : {!! $valeur !!}
@empty
Coordonnées à confirmer par le CCTP.
@endforelse
Cet email est envoyé automatiquement : merci de ne pas y répondre directement.
