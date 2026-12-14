@extends('layouts.public')

@section('title', 'Politique de confidentialité — CCTP CONNECT')

@section('content')
    @php $val = fn ($v) => filled($v) ? e($v) : '<span class="text-slate-400">À confirmer par le CCTP</span>'; @endphp

    <h1 class="text-3xl font-bold text-blue-900">Politique de confidentialité</h1>
    @unless (config('legal.valide'))
        <p class="mt-4 rounded border border-yellow-300 bg-yellow-50 p-3 text-sm text-yellow-800">Ce texte décrit le fonctionnement réel de la plateforme, mais il n'a pas encore été validé par le service juridique du CCTP. Les informations marquées « à confirmer » seront complétées par le Centre.</p>
    @endunless

    <div class="mt-6 space-y-6 rounded-lg bg-white p-6 text-sm text-slate-700 shadow-sm">
        <section>
            <h2 class="text-xl font-semibold text-slate-900">Responsable du traitement</h2>
            <p class="mt-2"><strong>{!! $val(config('legal.responsable_traitement') ?: config('cctp.nom')) !!}</strong></p>
            <p class="mt-1">Contact pour exercer vos droits : <strong>{!! $val(config('legal.contact_donnees') ?: config('cctp.contact.email')) !!}</strong></p>
        </section>

        <section>
            <h2 class="text-xl font-semibold text-slate-900">Données collectées</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li><strong>Compte</strong> : prénom, nom, adresse email, mot de passe (conservé uniquement sous forme chiffrée irréversible), date de dernière connexion.</li>
                <li><strong>Profil</strong> : numéro de téléphone et situation (étudiant, professionnel), lorsque vous les renseignez.</li>
                <li><strong>Candidature</strong> : lettre de motivation, pièces justificatives (par exemple pièce d'identité, diplôme, curriculum vitae) et suivi de votre dossier.</li>
                <li><strong>Formation</strong> : inscriptions aux sessions, attestations délivrées, supports et annonces mis à disposition.</li>
                <li><strong>Formulaires</strong> : messages envoyés via la page Contact et demandes envoyées par les entreprises.</li>
                <li><strong>Journaux</strong> : actions sensibles du personnel (décisions, modifications) et journal des emails envoyés (destinataire et objet, jamais le contenu).</li>
            </ul>
        </section>

        <section>
            <h2 class="text-xl font-semibold text-slate-900">Finalités</h2>
            <p class="mt-2">Ces données servent à gérer votre candidature et votre inscription, organiser les sessions, vous informer par email de l'avancement de votre dossier, délivrer et vérifier des attestations, répondre à vos demandes, produire des statistiques d'activité du Centre et sécuriser la plateforme.</p>
        </section>

        <section>
            <h2 class="text-xl font-semibold text-slate-900">Qui peut voir vos données</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>Le <strong>personnel habilité du Centre</strong>, selon son rôle (les droits d'accès sont contrôlés côté serveur).</li>
                <li>Les <strong>formateurs</strong> voient uniquement le nom et l'adresse email des participants inscrits à leurs propres sessions.</li>
                <li>Vos <strong>pièces justificatives</strong> sont stockées dans un espace privé, jamais accessible publiquement, et ne sont consultables que par vous et le personnel habilité.</li>
                <li>La page publique de <strong>vérification d'attestation</strong> n'affiche que le numéro, la formation, les dates et un nom masqué (initiales).</li>
            </ul>
        </section>

        <section>
            <h2 class="text-xl font-semibold text-slate-900">Durée de conservation</h2>
            <p class="mt-2">{!! $val(config('legal.duree_conservation')) !!}</p>
            <p class="mt-2">Le journal des emails est conçu pour être purgé automatiquement au bout de 12 mois.</p>
        </section>

        <section>
            <h2 class="text-xl font-semibold text-slate-900">Vos droits</h2>
            <p class="mt-2">Vous pouvez demander l'accès à vos données, leur rectification ou leur effacement. Vous pouvez corriger votre prénom, votre nom et votre email depuis la page <em>Profil</em>. La suppression de votre compte depuis cette même page efface vos données personnelles ; lorsque votre compte est lié à un historique (candidatures, inscriptions, attestations), il est <strong>anonymisé</strong> : vos données personnelles et vos pièces justificatives sont effacées, et seul l'historique non nominatif est conservé pour les statistiques du Centre.</p>
            <p class="mt-2">Pour toute autre demande : <strong>{!! $val(config('legal.contact_donnees') ?: config('cctp.contact.email')) !!}</strong>.</p>
            <p class="mt-2">Réglementation applicable : {!! $val(config('legal.reglementation')) !!}. Autorité de contrôle : {!! $val(config('legal.autorite_controle')) !!}.</p>
        </section>

        <section>
            <h2 class="text-xl font-semibold text-slate-900">Sécurité</h2>
            <p class="mt-2">Les mots de passe sont chiffrés, l'accès aux fonctions du personnel est limité par rôle, les téléversements de fichiers sont contrôlés, les actions sensibles sont journalisées et les échanges sont protégés par HTTPS lorsque la plateforme est déployée en production.</p>
        </section>
    </div>
@endsection
