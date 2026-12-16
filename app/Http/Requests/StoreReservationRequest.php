<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'date_debut'        => ['required', 'date', 'after_or_equal:today'],
            'date_fin'          => ['required', 'date', 'after_or_equal:date_debut'],
            'mode_recuperation' => ['required', 'in:retrait,livraison'],
            'adresse_livraison' => ['required_if:mode_recuperation,livraison', 'nullable', 'string', 'max:255'],
        ];
    }
}