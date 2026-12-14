<?php

namespace App\Http\Requests;

use App\Models\Salle;
use App\Models\SessionFormation;
use Illuminate\Support\Carbon;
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
            'reference' => ['nullable', 'string', 'max:40'],
            'modalite' => ['nullable', 'in:presentiel,distance,hybride'],
            'lieu' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_debut.required' => 'La date de début de la session est obligatoire.',
            'date_fin.required' => 'La date de fin de la session est obligatoire.',
            'date_fin.after' => 'La date de fin doit être postérieure à la date de début.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            // On ne peut pas déplacer la période d'une session en laissant des séances en dehors.
            $session = $this->route('session');
            if ($session instanceof SessionFormation && $session->seances()->exists()) {
                $debut = Carbon::parse($this->input('date_debut'))->toDateString();
                $fin = Carbon::parse($this->input('date_fin'))->toDateString();
                if ($session->seances()->where(fn ($s) => $s->where('date', '<', $debut)->orWhere('date', '>', $fin))->exists()) {
                    $validator->errors()->add('date_debut', "Des séances sont déjà programmées en dehors de cette période : supprimez-les ou élargissez la période.");

                    return;
                }
            }

            if ($this->filled('salle_id')) {
                $salle = Salle::find($this->integer('salle_id'));
                if ($salle && $this->integer('capacite_max') > $salle->capacite) {
                    $validator->errors()->add('capacite_max', "La capacité dépasse celle de la salle ({$salle->capacite} places).");
                }
            }
        }];
    }
}
