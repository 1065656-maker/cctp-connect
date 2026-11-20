<?php

namespace App\Jobs;

use App\Mail\CandidatureStatutMail;
use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class EnvoyerEmailCandidature implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $emailLogId)
    {
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(): void
    {
        $log = EmailLog::with('candidature.user', 'candidature.formation')->find($this->emailLogId);

        // Idempotent : un email déjà envoyé n'est jamais renvoyé, même si la tâche est rejouée.
        if (! $log || $log->statut_envoi === 'envoye') {
            return;
        }

        $log->increment('tentatives');

        try {
            Mail::to($log->destinataire)->send(new CandidatureStatutMail($log->candidature, $log->evenement));
            $log->update(['statut_envoi' => 'envoye', 'envoye_le' => now(), 'erreur' => null]);
        } catch (Throwable $e) {
            $definitif = config('queue.default') === 'sync' || $this->attempts() >= $this->tries;
            $log->update([
                'statut_envoi' => $definitif ? 'echoue' : 'en_attente',
                'erreur' => Str::limit($e->getMessage(), 500),
            ]);

            if (! $definitif) {
                throw $e; // la file réessaiera plus tard
            }
        }
    }

    public function failed(Throwable $e): void
    {
        EmailLog::whereKey($this->emailLogId)->update(['statut_envoi' => 'echoue', 'erreur' => Str::limit($e->getMessage(), 500)]);
    }
}
