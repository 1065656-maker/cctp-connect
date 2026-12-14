<?php

namespace App\Mail;

use App\Models\Candidature;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CandidatureStatutMail extends Mailable
{
    public function __construct(public Candidature $candidature, public string $evenement)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: config("emails.evenements.{$this->evenement}.sujet"));
    }

    public function content(): Content
    {
        $user = $this->candidature->user;
        $texte = config("emails.evenements.{$this->evenement}");
        $contact = array_filter(config('cctp.contact', []));

        // Session concernée : l'inscription confirmée si elle existe, sinon la session souhaitée par le candidat
        $session = $this->evenement === 'inscription_confirmee'
            ? ($this->candidature->inscription?->session ?? $this->candidature->sessionSouhaitee)
            : $this->candidature->sessionSouhaitee;
        $session?->loadMissing('salle');
        $sessionTexte = $session
            ? 'Du '.$session->date_debut->format('d/m/Y').' au '.$session->date_fin->format('d/m/Y')
                .' ('.$session->libelleModalite().($session->salle ? ', '.$session->salle->nom : '').')'
            : null;

        return new Content(
            view: 'emails.candidature',
            text: 'emails.candidature-text',
            with: [
                'nomComplet' => trim(($user->prenom ?? '').' '.($user->nom ?? '')) ?: $user->name,
                'numeroDossier' => $this->candidature->numero_dossier,
                'formation' => $this->candidature->formation->titre,
                'session' => $sessionTexte,
                'libelleSession' => $this->evenement === 'inscription_confirmee' ? 'Session' : 'Session souhaitée',
                'statut' => $this->candidature->libelleStatut(),
                'titre' => $texte['titre'],
                'texte' => $texte['message'],
                // Le message du Centre n'est joint que pour une demande de complément
                'messageComplement' => $this->evenement === 'complement' ? $this->candidature->message_complement : null,
                'lien' => route('candidatures.show', $this->candidature),
                'contact' => $contact,
                'nomCentre' => config('cctp.nom'),
                'rattachement' => config('cctp.rattachement'),
            ],
        );
    }
}
