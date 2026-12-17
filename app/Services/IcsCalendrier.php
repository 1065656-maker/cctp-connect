<?php

namespace App\Services;

use App\Models\Seance;
use Illuminate\Support\Collection;

/** Export iCalendar (.ics) : s'ouvre dans Google Agenda, Outlook, Apple Calendrier… Heures « flottantes » : celles du Centre. */
class IcsCalendrier
{
    public function generer(Collection $seances, string $nomCalendrier): string
    {
        $hote = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'cctp-connect';
        $lignes = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//CCTP CONNECT//Emploi du temps//FR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->echapper($nomCalendrier),
        ];

        foreach ($seances as $seance) {
            $session = $seance->session;
            $titre = $session->formation->titre.($seance->theme ? ' : '.$seance->theme : '');
            $lieu = $session->salle?->nom ?? $session->lieu;
            $description = collect([
                $session->reference ? 'Session '.$session->reference : null,
                'Modalité : '.$session->libelleModalite(),
                $session->formateur ? 'Formateur : '.$session->formateur->user->name : null,
            ])->filter()->implode("\n");

            array_push(
                $lignes,
                'BEGIN:VEVENT',
                'UID:seance-'.$seance->id.'@'.$hote,
                'DTSTAMP:'.gmdate('Ymd\THis\Z'),
                'DTSTART:'.$this->horodatage($seance, $seance->heure_debut),
                'DTEND:'.$this->horodatage($seance, $seance->heure_fin),
                'SUMMARY:'.$this->echapper($titre),
            );
            if ($lieu) {
                $lignes[] = 'LOCATION:'.$this->echapper($lieu);
            }
            array_push($lignes, 'DESCRIPTION:'.$this->echapper($description), 'END:VEVENT');
        }
        $lignes[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([$this, 'plier'], $lignes))."\r\n";
    }

    private function horodatage(Seance $seance, string $heure): string
    {
        return $seance->jour()->format('Ymd').'T'.str_replace(':', '', substr($heure, 0, 5)).'00';
    }

    /** Échappement des textes (RFC 5545) : barre oblique, point-virgule, virgule et retours à la ligne. */
    private function echapper(string $texte): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\\;', '\\,', '\\n', '\\n', '\\n'], $texte);
    }

    /** Une ligne ne dépasse pas 75 octets : les suites commencent par une espace, sans couper un caractère accentué. */
    private function plier(string $ligne): string
    {
        $limite = 75;
        $morceaux = [];
        while (strlen($ligne) > $limite) {
            $morceau = mb_strcut($ligne, 0, $limite, 'UTF-8');
            $morceaux[] = $morceau;
            $ligne = substr($ligne, strlen($morceau));
            $limite = 74;
        }
        $morceaux[] = $ligne;

        return implode("\r\n ", $morceaux);
    }
}
