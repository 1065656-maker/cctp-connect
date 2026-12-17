<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::get('/formations', [\App\Http\Controllers\FormationController::class, 'index'])->name('formations.index');
Route::get('/formations/{slug}', [\App\Http\Controllers\FormationController::class, 'show'])->name('formations.show');

Route::get('/', [\App\Http\Controllers\PageController::class, 'accueil'])->name('accueil');
Route::get('/a-propos', [\App\Http\Controllers\PageController::class, 'apropos'])->name('apropos');
Route::get('/contact', [\App\Http\Controllers\PageController::class, 'contact'])->name('contact');
Route::post('/contact', [\App\Http\Controllers\PageController::class, 'envoyerContact'])
    ->middleware('throttle:5,1')->name('contact.envoyer');

Route::middleware(['auth', 'can:formations.gerer'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('formations', \App\Http\Controllers\Admin\FormationController::class)->except(['show', 'destroy']);
    Route::patch('formations/{formation}/statut', [\App\Http\Controllers\Admin\FormationController::class, 'changerStatut'])
        ->name('formations.statut');
});

Route::middleware('auth')->group(function () {
    Route::get('/candidatures', [\App\Http\Controllers\CandidatureController::class, 'index'])->name('candidatures.index');
    Route::post('/formations/{slug}/candidater', [\App\Http\Controllers\CandidatureController::class, 'creer'])->name('candidatures.creer');
    Route::get('/candidatures/{candidature}', [\App\Http\Controllers\CandidatureController::class, 'show'])->name('candidatures.show');
    Route::put('/candidatures/{candidature}', [\App\Http\Controllers\CandidatureController::class, 'update'])->name('candidatures.update');
    Route::post('/candidatures/{candidature}/soumettre', [\App\Http\Controllers\CandidatureController::class, 'soumettre'])->name('candidatures.soumettre');
    Route::post('/candidatures/{candidature}/documents', [\App\Http\Controllers\CandidatureController::class, 'televerser'])
        ->middleware('throttle:20,1')->name('candidatures.documents.store');
    Route::get('/candidatures/{candidature}/documents/{document}', [\App\Http\Controllers\CandidatureController::class, 'telecharger'])->name('candidatures.documents.show');
    Route::delete('/candidatures/{candidature}/documents/{document}', [\App\Http\Controllers\CandidatureController::class, 'supprimer'])->name('candidatures.documents.destroy');
});

Route::get('/calendrier', [\App\Http\Controllers\CalendrierController::class, 'index'])->name('calendrier');

Route::middleware(['auth', 'can:sessions.gerer'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('salles', \App\Http\Controllers\Admin\SalleController::class)->except(['show', 'destroy']);
    Route::resource('sessions', \App\Http\Controllers\Admin\SessionController::class)->except(['show', 'destroy']);
});

Route::middleware(['auth', 'can:utilisateurs.gerer'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('formateurs', \App\Http\Controllers\Admin\FormateurController::class)->except(['show', 'destroy']);
});

Route::middleware('auth')->post('/notifications/lues', [\App\Http\Controllers\NotificationController::class, 'toutesLues'])->name('notifications.lues');

Route::middleware(['auth', 'can:candidatures.voir'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('candidatures', [\App\Http\Controllers\Admin\CandidatureController::class, 'index'])->name('candidatures.index');
    Route::get('candidatures/{candidature}', [\App\Http\Controllers\Admin\CandidatureController::class, 'show'])->name('candidatures.show');
    Route::middleware('can:candidatures.decider')->group(function () {
        Route::patch('candidatures/{candidature}/statut', [\App\Http\Controllers\Admin\CandidatureController::class, 'changerStatut'])->name('candidatures.statut');
        Route::put('candidatures/{candidature}/observations', [\App\Http\Controllers\Admin\CandidatureController::class, 'observations'])->name('candidatures.observations');
    });
});

Route::middleware('auth')->get('/mes-formations', [\App\Http\Controllers\MesFormationsController::class, 'index'])->name('mes-formations');

Route::middleware(['auth', 'can:sessions.gerer'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('sessions/{session}/participants', [\App\Http\Controllers\Admin\InscriptionController::class, 'participants'])->name('sessions.participants');
    Route::patch('inscriptions/{inscription}/annuler', [\App\Http\Controllers\Admin\InscriptionController::class, 'annuler'])->name('inscriptions.annuler');
});

Route::middleware(['auth', 'can:candidatures.decider'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('candidatures/{candidature}/inscrire', [\App\Http\Controllers\Admin\InscriptionController::class, 'store'])->name('candidatures.inscrire');
});

Route::middleware(['auth', 'role:formateur'])->prefix('formateur')->name('formateur.')->group(function () {
    $c = \App\Http\Controllers\Formateur\SessionController::class;
    Route::get('sessions', [$c, 'index'])->name('sessions.index');
    Route::get('sessions/{session}', [$c, 'show'])->name('sessions.show');
    Route::post('sessions/{session}/supports', [$c, 'storeSupport'])->middleware('throttle:20,1')->name('supports.store');
    Route::delete('sessions/{session}/supports/{support}', [$c, 'destroySupport'])->name('supports.destroy');
    Route::post('sessions/{session}/annonces', [$c, 'storeAnnonce'])->name('annonces.store');
    Route::delete('sessions/{session}/annonces/{annonce}', [$c, 'destroyAnnonce'])->name('annonces.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/mes-formations/{session}', [\App\Http\Controllers\MesFormationsController::class, 'show'])->name('mes-formations.show');
    Route::get('/sessions/{session}/supports/{support}', [\App\Http\Controllers\SupportController::class, 'telecharger'])->name('supports.telecharger');
});

Route::get('/actualites', [\App\Http\Controllers\ActualiteController::class, 'index'])->name('actualites.index');
Route::get('/actualites/{slug}', [\App\Http\Controllers\ActualiteController::class, 'show'])->name('actualites.show');

Route::middleware(['auth', 'can:contenus.gerer'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('actualites', \App\Http\Controllers\Admin\ActualiteController::class)
        ->parameters(['actualites' => 'actualite'])->except(['show', 'destroy']);
    Route::patch('actualites/{actualite}/statut', [\App\Http\Controllers\Admin\ActualiteController::class, 'changerStatut'])->name('actualites.statut');
});

Route::get('/verification', [\App\Http\Controllers\VerificationController::class, 'formulaire'])->name('verification.formulaire');
Route::post('/verification', [\App\Http\Controllers\VerificationController::class, 'rechercher'])
    ->middleware('throttle:20,1')->name('verification.rechercher');
Route::get('/verification/{code}', [\App\Http\Controllers\VerificationController::class, 'afficher'])
    ->where('code', '[a-fA-F0-9]{32}')->middleware('throttle:30,1')->name('verification.afficher');

Route::middleware('auth')->get('/attestations/{attestation}', [\App\Http\Controllers\AttestationController::class, 'show'])->name('attestations.show');

Route::middleware(['auth', 'can:sessions.gerer'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('inscriptions/{inscription}/attestation', [\App\Http\Controllers\Admin\AttestationController::class, 'delivrer'])->name('attestations.delivrer');
    Route::post('sessions/{session}/attestations', [\App\Http\Controllers\Admin\AttestationController::class, 'delivrerTous'])->name('attestations.delivrer-tous');
    Route::patch('attestations/{attestation}/revoquer', [\App\Http\Controllers\Admin\AttestationController::class, 'revoquer'])->name('attestations.revoquer');
});

Route::middleware(['auth', 'can:statistiques.voir'])->get('/admin/statistiques', [\App\Http\Controllers\Admin\StatistiqueController::class, 'index'])->name('admin.statistiques');

Route::middleware(['auth', 'can:candidatures.voir'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('emails', [\App\Http\Controllers\Admin\EmailLogController::class, 'index'])->name('emails.index');
    Route::post('emails/{emailLog}/reessayer', [\App\Http\Controllers\Admin\EmailLogController::class, 'reessayer'])
        ->middleware('can:candidatures.decider')->name('emails.reessayer');
});

Route::get('/entreprises', [\App\Http\Controllers\EntrepriseController::class, 'index'])->name('entreprises');
Route::post('/entreprises', [\App\Http\Controllers\EntrepriseController::class, 'envoyer'])
    ->middleware('throttle:5,1')->name('entreprises.envoyer');

Route::middleware(['auth', 'can:entreprises.gerer'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('entreprises', [\App\Http\Controllers\Admin\DemandeEntrepriseController::class, 'index'])->name('entreprises.index');
    Route::get('entreprises/{demande}', [\App\Http\Controllers\Admin\DemandeEntrepriseController::class, 'show'])->name('entreprises.show');
    Route::put('entreprises/{demande}', [\App\Http\Controllers\Admin\DemandeEntrepriseController::class, 'update'])->name('entreprises.update');
});

Route::middleware(['auth', 'can:sessions.gerer'])->prefix('admin')->name('admin.')->group(function () {
    $c = \App\Http\Controllers\Admin\SeanceController::class;
    Route::get('sessions/{session}/seances', [$c, 'index'])->name('sessions.seances');
    Route::post('sessions/{session}/seances', [$c, 'store'])->name('seances.store');
    Route::post('sessions/{session}/seances/generer', [$c, 'generer'])->name('seances.generer');
    Route::delete('sessions/{session}/seances/{seance}', [$c, 'destroy'])->name('seances.destroy');
});

Route::get('/mentions-legales', [\App\Http\Controllers\LegalController::class, 'mentions'])->name('legal.mentions');
Route::get('/confidentialite', [\App\Http\Controllers\LegalController::class, 'confidentialite'])->name('legal.confidentialite');

Route::middleware(['auth', 'can:utilisateurs.gerer'])->prefix('admin')->name('admin.')->group(function () {
    $c = \App\Http\Controllers\Admin\UtilisateurController::class;
    Route::get('utilisateurs', [$c, 'index'])->name('utilisateurs.index');
    Route::get('utilisateurs/creer', [$c, 'create'])->name('utilisateurs.create');
    Route::post('utilisateurs', [$c, 'store'])->name('utilisateurs.store');
    Route::get('utilisateurs/{utilisateur}', [$c, 'show'])->name('utilisateurs.show');
    Route::put('utilisateurs/{utilisateur}', [$c, 'update'])->name('utilisateurs.update');
    Route::put('utilisateurs/{utilisateur}/roles', [$c, 'roles'])->name('utilisateurs.roles');
    Route::patch('utilisateurs/{utilisateur}/statut', [$c, 'statut'])->name('utilisateurs.statut');
    Route::post('utilisateurs/{utilisateur}/reinitialiser', [$c, 'reinitialiser'])->name('utilisateurs.reinitialiser');
    Route::post('utilisateurs/{utilisateur}/anonymiser', [$c, 'anonymiser'])->name('utilisateurs.anonymiser');
});

Route::get('/documents', [\App\Http\Controllers\DocumentController::class, 'index'])->name('documents.index');
Route::get('/documents/{document}/telecharger', [\App\Http\Controllers\DocumentController::class, 'telecharger'])->name('documents.telecharger');

Route::middleware(['auth', 'can:contenus.gerer'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('contenus', [\App\Http\Controllers\Admin\ContenuController::class, 'edit'])->name('contenus.edit');
    Route::put('contenus', [\App\Http\Controllers\Admin\ContenuController::class, 'update'])->name('contenus.update');
    Route::resource('partenaires', \App\Http\Controllers\Admin\PartenaireController::class)
        ->parameters(['partenaires' => 'partenaire'])->except(['show', 'create']);
    Route::resource('documents', \App\Http\Controllers\Admin\DocumentPublicController::class)
        ->parameters(['documents' => 'document'])->only(['index', 'store', 'update', 'destroy']);
});

Route::middleware('auth')->group(function () {
    Route::get('/mon-emploi-du-temps', [\App\Http\Controllers\EmploiDuTempsController::class, 'index'])->name('emploi-du-temps');
    Route::get('/mon-emploi-du-temps/agenda.ics', [\App\Http\Controllers\EmploiDuTempsController::class, 'ics'])->name('emploi-du-temps.ics');
});

Route::middleware(['auth', 'role:formateur'])->prefix('formateur')->name('formateur.')->group(function () {
    Route::get('emploi-du-temps', [\App\Http\Controllers\Formateur\EmploiDuTempsController::class, 'index'])->name('emploi-du-temps');
    Route::get('emploi-du-temps/agenda.ics', [\App\Http\Controllers\Formateur\EmploiDuTempsController::class, 'ics'])->name('emploi-du-temps.ics');
});

Route::middleware('auth')->group(function () {
    Route::get('/mon-emploi-du-temps', [\App\Http\Controllers\EmploiDuTempsController::class, 'index'])->name('emploi-du-temps');
    Route::get('/mon-emploi-du-temps/agenda.ics', [\App\Http\Controllers\EmploiDuTempsController::class, 'ics'])->name('emploi-du-temps.ics');
});

Route::middleware(['auth', 'role:formateur'])->prefix('formateur')->name('formateur.')->group(function () {
    Route::get('emploi-du-temps', [\App\Http\Controllers\Formateur\EmploiDuTempsController::class, 'index'])->name('emploi-du-temps');
    Route::get('emploi-du-temps/agenda.ics', [\App\Http\Controllers\Formateur\EmploiDuTempsController::class, 'ics'])->name('emploi-du-temps.ics');
});
