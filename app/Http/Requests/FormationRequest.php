<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FormationRequest extends FormRequest
{
    /** L'accès est déjà contrôlé par la route (permission formations.gerer). */
    public function authorize(): bool
    {
        return $this->user()?->can('formations.gerer') ?? false;
    }

    /** Une case non cochée n'est pas envoyée par le navigateur : on la convertit en faux. */
    protected function prepareForValidation(): void
    {
        $this->merge(['mise_en_avant' => $this->boolean('mise_en_avant')]);
    }

    public function rules(): array
    {
        return [
            'categorie_id' => ['required', 'integer', 'exists:categories,id'],
            'titre' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'objectifs' => ['nullable', 'string', 'max:10000'],
            'programme' => ['nullable', 'string', 'max:20000'],
            'competences' => ['nullable', 'string', 'max:10000'],
            'prerequis' => ['nullable', 'string', 'max:10000'],
            'public_cible' => ['required', 'in:etudiants,professionnels,tous'],
            'niveau' => ['nullable', 'in:debutant,intermediaire,avance'],
            'mise_en_avant' => ['boolean'],
            'duree_heures' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'modalite' => ['nullable', 'in:presentiel,distance,hybride'],
            'cout' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'categorie_id' => 'catégorie',
            'titre' => 'titre',
            'public_cible' => 'public cible',
            'niveau' => 'niveau',
            'duree_heures' => 'durée',
            'cout' => 'coût',
        ];
    }
}
