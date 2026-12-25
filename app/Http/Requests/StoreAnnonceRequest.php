<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnnonceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->est_partenaire;  
    }

    public function rules(): array
{
    $creation = $this->isMethod('post');
    $cautionMax = 10 * (is_numeric($this->input('prix_jour')) ? (float) $this->input('prix_jour') : 0);
    return [
        // Objet existant (appartenant au partenaire) ou nouvel objet créé depuis le formulaire
        'objet_id'     => ['nullable', Rule::exists('objets', 'id')->where('proprietaire_id', $this->user()->id)],
        'categorie_id' => ['required_without:objet_id', 'nullable', 'exists:categories,id'],
        'saison'       => ['required_without:objet_id', 'nullable', Rule::in(['toutes_saisons', 'ete', 'hiver'])],
        'capacite'     => ['nullable', 'integer', 'between:1,50'],
        'poids_kg'     => ['nullable', 'numeric', 'min:0', 'max:9999'],
        'marque'       => ['nullable', 'string', 'max:60'],
        'modele'       => ['nullable', 'string', 'max:60'],
        'etat'         => ['nullable', 'string', 'max:30'],

        'titre'              => ['required', 'string', 'max:120'],
        'description'        => ['nullable', 'string', 'max:5000'],
        'prix_jour'          => ['required', 'numeric', 'gt:0', 'max:99999'],
        'duree_min' => ['sometimes', 'required', 'integer', 'between:1,30'],
        'ville'              => ['required', 'string', 'max:60'],
        'latitude'           => ['nullable', 'numeric', 'between:-90,90'],
        'longitude'          => ['nullable', 'numeric', 'between:-180,180'],
        'date_dispo'         => array_filter(['required', 'date', $creation ? 'after_or_equal:today' : null]),
        'date_fin_dispo'     => ['nullable', 'date', 'after_or_equal:date_dispo'],
        'caution' => ['nullable', 'numeric', 'min:0', 'max:' . $cautionMax],
        'livraison_possible' => ['nullable', 'boolean'],
        'frais_livraison'    => ['nullable', 'numeric', 'min:0'],

        'photos'   => [$creation && blank($this->input('objet_id')) ? 'required' : 'nullable', 'array', 'max:6'],
        'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        'jours'   => ['nullable', 'array'],
        'jours.*' => ['integer', 'between:1,7', 'distinct'],
    ];
}

    public function messages(): array
    {
        return [
            'prix_jour.gt'     => 'Le prix par jour doit être supérieur à 0.',
            'photos.required'  => 'Ajoutez au moins une photo.',
            'photos.max'       => 'Six photos maximum.',
            'photos.*.mimes'   => 'Formats acceptés : JPG, PNG, WEBP.',
            'photos.*.max'     => 'Chaque photo doit faire moins de 2 Mo.',
            'duree_min.between' => 'La durée minimale doit être entre 1 et 30 jours.',
            'caution.max' => 'La caution ne doit pas dépasser 10 fois le prix par jour.',
        ];
    }

    public function after(): array
   {
    return [function ($validator) {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $min = (int) $this->input('duree_min', $this->route('annonce')?->duree_min ?? 1);
        $debut = $this->input('date_dispo');
        $fin = $this->input('date_fin_dispo');

        if ($debut && $fin && \Carbon\Carbon::parse($debut)->diffInDays(\Carbon\Carbon::parse($fin)) + 1 < $min) {
            $validator->errors()->add('date_fin_dispo', "La période de disponibilité doit durer au moins {$min} jours.");
        }
    }];
   }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'livraison_possible' => $this->boolean('livraison_possible'),
        ]);
    }
}