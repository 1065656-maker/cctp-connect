<?php

namespace App\Http\Requests;

use App\Http\Controllers\Auth\RegisteredUserController;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'prenom' => ['required', 'string', 'max:100', RegisteredUserController::REGLE_NOM],
            'nom' => ['required', 'string', 'max:100', RegisteredUserController::REGLE_NOM],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'prenom.regex' => 'Le prénom ne doit contenir que des lettres, espaces, apostrophes ou tirets.',
            'nom.regex' => 'Le nom ne doit contenir que des lettres, espaces, apostrophes ou tirets.',
        ];
    }
}
