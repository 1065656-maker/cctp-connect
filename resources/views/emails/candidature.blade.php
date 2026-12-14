<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 0;">
<tr><td align="center">
    <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:6px;overflow:hidden;">
        <tr><td style="background:#1e3a8a;color:#ffffff;padding:20px 28px;">
            <div style="font-size:22px;font-weight:bold;letter-spacing:.5px;">CCTP CONNECT</div>
            <div style="font-size:12px;color:#bfdbfe;margin-top:4px;">{{ $nomCentre }}</div>
        </td></tr>
        <tr><td style="padding:28px;">
            <h1 style="margin:0 0 16px;font-size:20px;color:#1e3a8a;">{{ $titre }}</h1>
            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Bonjour {{ $nomComplet }},</p>
            <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">{{ $texte }}</p>

            @if (filled($messageComplement))
                <div style="margin:0 0 20px;padding:12px 16px;background:#fef3c7;border-left:4px solid #f59e0b;font-size:14px;line-height:1.6;white-space:pre-line;">{{ $messageComplement }}</div>
            @endif

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;border:1px solid #e2e8f0;border-radius:4px;font-size:14px;">
                <tr><td style="padding:10px 14px;color:#64748b;width:38%;border-bottom:1px solid #e2e8f0;">Numéro de dossier</td><td style="padding:10px 14px;font-weight:bold;border-bottom:1px solid #e2e8f0;">{{ $numeroDossier ?? 'En cours d\'attribution' }}</td></tr>
                <tr><td style="padding:10px 14px;color:#64748b;border-bottom:1px solid #e2e8f0;">Formation</td><td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;">{{ $formation }}</td></tr>
                @if ($session)<tr><td style="padding:10px 14px;color:#64748b;border-bottom:1px solid #e2e8f0;">{{ $libelleSession }}</td><td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;">{{ $session }}</td></tr>@endif
                <tr><td style="padding:10px 14px;color:#64748b;">Statut</td><td style="padding:10px 14px;font-weight:bold;color:#1e3a8a;">{{ $statut }}</td></tr>
            </table>

            <p style="margin:0 0 24px;"><a href="{{ $lien }}" style="display:inline-block;background:#1e3a8a;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:4px;font-size:15px;">Voir ma candidature</a></p>
        </td></tr>
        <tr><td style="background:#f8fafc;padding:18px 28px;font-size:12px;line-height:1.6;color:#64748b;border-top:1px solid #e2e8f0;">
            <strong style="color:#334155;">{{ $nomCentre }}</strong><br>{{ $rattachement }}<br>
            @forelse ($contact as $cle => $valeur)
                {{ ['adresse' => 'Adresse', 'telephone' => 'Téléphone', 'email' => 'Email', 'horaires' => 'Horaires'][$cle] ?? $cle }} : {{ $valeur }}<br>
            @empty
                Coordonnées à confirmer par le CCTP.<br>
            @endforelse
            <span style="color:#94a3b8;">Cet email est envoyé automatiquement : merci de ne pas y répondre directement.</span>
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
