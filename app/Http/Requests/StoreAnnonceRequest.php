<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnnonceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->est_partenaire;   // R1
    }

    public function rules(): array
    {
        $creation = $this->isMethod('post');

        return [
            'categorie_id'       => ['required', 'exists:categories,id'],
            'titre'              => ['required', 'string', 'max:120'],
            'description'        => ['nullable', 'string', 'max:5000'],
            'prix_jour'          => ['required', 'numeric', 'gt:0', 'max:99999'],
            'ville'              => ['required', 'string', 'max:60'],
            'latitude'           => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'          => ['nullable', 'numeric', 'between:-180,180'],
            'date_dispo'         => array_filter(['required', 'date', $creation ? 'after_or_equal:today' : null]),
            'date_fin_dispo'     => ['nullable', 'date', 'after_or_equal:date_dispo'],
            'capacite'           => ['nullable', 'integer', 'between:1,50'],
            'saison'             => ['required', Rule::in(['toutes_saisons', 'ete', 'hiver'])],
            'poids_kg'           => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'caution'            => ['nullable', 'numeric', 'min:0'],
            'livraison_possible' => ['nullable', 'boolean'],
            'frais_livraison'    => ['nullable', 'numeric', 'min:0'],

            // Photos : obligatoires à la création, facultatives à la modification
            'photos'             => [$creation ? 'required' : 'nullable', 'array', 'max:6'],
            'photos.*'           => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],   // 2 Mo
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
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'livraison_possible' => $this->boolean('livraison_possible'),
        ]);
    }
}