<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Attestation {{ $attestation->numero }}</title>
    @vite('resources/js/app.js')
    <style>
        @page { size: A4; margin: 18mm; }
        body { font-family: Georgia, 'Times New Roman', serif; color: #1e293b; margin: 0; background: #f1f5f9; }
        .page { max-width: 800px; margin: 24px auto; background: #fff; padding: 48px 56px; border: 6px double #1e3a8a; }
        h1 { text-align: center; color: #1e3a8a; font-size: 30px; letter-spacing: 2px; margin: 24px 0; text-transform: uppercase; }
        .entete { text-align: center; font-size: 14px; color: #475569; }
        .nom { text-align: center; font-size: 28px; font-weight: bold; margin: 24px 0; }
        p.texte { text-align: center; font-size: 17px; line-height: 1.7; }
        .pied { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 48px; gap: 24px; }
        .qr svg { width: 120px; height: 120px; }
        .petit { font-size: 11px; color: #64748b; word-break: break-all; }
        .alerte { padding: 10px 14px; margin-bottom: 16px; font-family: Arial, sans-serif; font-size: 13px; border-radius: 4px; }
        .provisoire { background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; }
        .revoquee { background: #fee2e2; color: #991b1b; border: 1px solid #ef4444; font-weight: bold; }
        .actions { text-align: center; margin: 16px; font-family: Arial, sans-serif; }
        .actions button { padding: 10px 22px; font-size: 15px; background: #1e3a8a; color: #fff; border: 0; border-radius: 4px; cursor: pointer; }
        @media print { body { background: #fff; } .page { margin: 0; border-width: 6px; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="actions no-print">
        <button onclick="window.print()">Imprimer / Enregistrer en PDF</button>
        <a href="{{ url()->previous() }}" style="margin-left:16px">Retour</a>
    </div>

    <div class="page">
        @unless ($attestation->estValide())
            <div class="alerte revoquee">Cette attestation a été révoquée et n'est plus valide.</div>
        @endunless
        @unless (config('attestation.modele_valide'))
            <div class="alerte provisoire">MODÈLE PROVISOIRE : mise en page et texte à faire valider par le CCTP avant toute délivrance officielle.</div>
        @endunless

        <div class="entete">
            <strong>{{ config('cctp.nom') }}</strong><br>
            {{ config('cctp.rattachement') }}
        </div>

        <h1>Attestation de suivi de formation</h1>

        <p class="texte">Il est attesté que</p>
        <div class="nom">{{ $attestation->nom_apprenant }}</div>
        <p class="texte">
            a suivi la formation<br>
            <strong>« {{ $attestation->intitule_formation }} »</strong><br>
            du {{ $attestation->date_debut->format('d/m/Y') }} au {{ $attestation->date_fin->format('d/m/Y') }}.
        </p>

        <div class="pied">
            <div>
                <p style="margin:0">Délivrée le {{ $attestation->delivree_le->format('d/m/Y') }}</p>
                <p style="margin:0" class="petit">N° {{ $attestation->numero }}</p>
                <div style="margin-top:36px">
                    @if (config('attestation.signataire_nom'))
                        <strong>{{ config('attestation.signataire_nom') }}</strong><br>
                        {{ config('attestation.signataire_fonction') }}
                    @else
                        <span class="petit">Signataire à confirmer par le CCTP</span>
                    @endif
                </div>
            </div>
            <div class="qr" style="text-align:center">
                <div data-qr="{{ $attestation->urlVerification() }}" style="width:120px;height:120px;margin:0 auto"></div>
                <div class="petit">Vérifier l'authenticité :<br>{{ $attestation->urlVerification() }}</div>
            </div>
        </div>
    </div>
</body>
</html>
