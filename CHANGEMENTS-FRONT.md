# Refonte front-end et expérience utilisateur

Aucune modification du back-end (contrôleurs, modèles, routes, migrations) : uniquement les vues, le CSS, le JS, la configuration Tailwind et les traductions. Les 273 tests existants passent.

## Installation après récupération

```bash
npm install          # nouvelle dépendance : @fontsource-variable/manrope (police auto-hébergée)
npm run build        # ou npm run dev
php artisan view:clear
```

Pensez à ajouter `APP_LOCALE=fr` dans votre `.env` (c'est déjà la valeur par défaut dans `config/app.php` et `.env.example`).

## Identité visuelle
- Palette de marque bleu nuit + or appliquée partout via `tailwind.config.js` : les classes `blue-*`, `indigo-*` et `gray-*` existantes adoptent automatiquement l'identité, y compris dans les écrans d'administration non réécrits.
- Police Manrope auto-hébergée (plus d'appel à fonts.bunny.net : plus rapide, conforme RGPD).
- Classes réutilisables dans `resources/css/app.css` : `btn-primaire`, `btn-accent`, `btn-secondaire`, `btn-fantome`, `carte`, `carte-interactive`, `pastille`, `etiquette`, `surtitre`, `titre-section`, `lien`, `vide`…
- Monogramme provisoire (`components/application-logo`) à remplacer par le logo officiel s'il existe.
- Nouveaux composants : `x-marque`, `x-icone`, `x-statut-candidature`, `x-champ-mot-de-passe`.

## Site public
- En-tête fixe avec lien actif signalé, **menu mobile** (il n'y en avait pas), lien d'évitement « Aller au contenu ».
- Accueil : bannière alignée sur la grille, recherche intégrée, encart « Prochaines rentrées », domaines indiquant le nombre de formations ou « Bientôt disponible ».
- Catalogue : carte entièrement cliquable, filtres appliqués dès qu'on change une liste, pastilles des filtres actifs supprimables une par une, état vide utile.
- Fiche formation : repères clés en tête, objectifs/programme en listes, jauge de places par session, encart de candidature collant sur grand écran et bouton en haut de page sur mobile.

## Espace connecté
- Navigation complète (avant : un seul lien « Dashboard ») : candidatures, formations, emploi du temps, espace formateur, menu Administration filtré selon les permissions, cloche de notifications, menu utilisateur.
- Tableau de bord : prochaine action mise en avant (« Reprendre mon dossier »), résumé des candidatures, notifications, accès rapides ; l'administration passe en premier pour le personnel, avec compteurs (candidatures à traiter, emails en échec, nouvelles demandes).
- Candidature : parcours en étapes, liste de contrôle et pourcentage de complétude avant soumission, envoi d'une pièce dès sa sélection, erreur de taille affichée sur la page (plus d'`alert`), confirmation avant soumission et avant suppression.
- **Correction d'un piège** : le texte de motivation non enregistré était perdu quand on envoyait une pièce ou qu'on soumettait. Il est maintenant enregistré automatiquement avant, et le navigateur prévient si on quitte la page avec des modifications non enregistrées.

## Connexion / inscription
- Écrans en français (ils étaient en anglais), mise en page deux colonnes, bouton « Afficher le mot de passe ».
- Traductions françaises : `lang/fr.json`, `lang/fr/{validation,auth,passwords,pagination}.php` (les messages d'erreur de validation étaient en anglais).

## Confort et accessibilité
- Anti double-clic sur les formulaires (bouton désactivé pendant l'envoi).
- `data-confirmer="…"` sur un formulaire pour demander une confirmation (utilisé pour archiver une formation, supprimer un support, une annonce, un document).
- Compteur de caractères (`data-compteur-pour`), titres d'onglet automatiques dans l'espace connecté, focus clavier visible, respect de « réduire les animations ».

## Pistes pour la suite
- Les écrans d'administration profitent de la nouvelle palette mais gardent leur mise en page : ils peuvent adopter les mêmes composants.
- `package.json` déclare à la fois Tailwind 3 et `@tailwindcss/vite` (Tailwind 4) ; seul Tailwind 3 est utilisé, le second peut être retiré.
