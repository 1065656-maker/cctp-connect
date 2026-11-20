<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /** Lettres (accentuées comprises), espaces, apostrophes, points et tirets : pas de chiffres ni de balises. */
    public const REGLE_NOM = "regex:/^[\\p{L}\\p{M}\\s'’.\\-]+$/u";

    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'prenom' => ['required', 'string', 'max:100', self::REGLE_NOM],
            'nom' => ['required', 'string', 'max:100', self::REGLE_NOM],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'prenom.regex' => 'Le prénom ne doit contenir que des lettres, espaces, apostrophes ou tirets.',
            'nom.regex' => 'Le nom ne doit contenir que des lettres, espaces, apostrophes ou tirets.',
        ]);

        $user = User::create([
            'prenom' => trim($request->prenom),
            'nom' => trim($request->nom),
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Toute nouvelle inscription reçoit le rôle candidat (jamais choisi par le visiteur).
        $user->roles()->attach(Role::where('code', 'candidat')->value('id'));

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
