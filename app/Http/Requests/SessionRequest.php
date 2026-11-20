<?php

namespace App\Http\Requests;

use App\Models\Salle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sessions.gerer') ?? false;
    }

    public function rules(): array
    {
        return [
            'formation_id' => ['required', 'integer', 'exists:formations,id'],
            'formateur_id' => ['nullable', 'integer', 'exists:formateurs,id'],
            'salle_id' => ['nullable', 'integer', 'exists:salles,id'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after:date_debut'],
            'capacite_max' => ['required', 'integer', 'min:1', 'max:1000'],
            'statut' => ['required', 'in:planifiee,ouverte,complete,terminee,annulee'],
        ];
    }

    public function messages(): array
    {
        return ['date_fin.after' => 'La date de fin doit être postérieure à la date de début.'];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('salle_id')) {
                return;
            }
            $salle = Salle::find($this->integer('salle_id'));
            if ($salle && $this->integer('capacite_max') > $salle->capacite) {
                $validator->errors()->add('capacite_max', "La capacité dépasse celle de la salle ({$salle->capacite} places).");
            }
        }];
    }
}
