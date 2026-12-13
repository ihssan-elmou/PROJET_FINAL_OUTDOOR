@extends('layouts.admin')

@section('titre', 'Paramètres')

@php
    $groupes = [
        'Réservations' => ['expiration_demande_heures', 'annulation_tardive_jours', 'paiement_delai_heures'],
        'Remboursements' => ['remboursement_total_jours', 'remboursement_partiel_jours', 'remboursement_partiel_pct'],
        'Premium, avis et commission' => ['premium_prix_7j', 'premium_prix_15j', 'premium_prix_30j', 'avis_delai_jours', 'commission_pct'],
        'Réclamations et caution' => [
            'caution_delai_heures',
            'reclamation_non_conforme_pct', 'reclamation_manquant_pct',
            'reclamation_endommage_pct', 'reclamation_autre_pct',
        ],
    ];
@endphp
@php
    $classes = collect($groupes)->flatten()->all();
    $autres = array_values(array_diff(array_keys($definitions), $classes));
    if ($autres) { $groupes['Autres'] = $autres; }
@endphp

@section('contenu')
    <style>
        .param-page { max-width: 880px; }
        .param-carte {
            background: #fff;
            border: 1px solid #e5e2da;
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.25rem;
        }
        .param-carte h2 { margin: 0 0 1.1rem; font-size: 1.1rem; color: #2f5d2a; }
        .param-grille {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1.1rem 1.5rem;
        }
        .param-grille .champ { margin: 0; }
        .param-grille label { display: block; font-weight: 600; font-size: .92rem; margin-bottom: .35rem; }
        .param-grille input { width: 100%; box-sizing: border-box; }
        .param-grille small { display: block; margin-top: .3rem; color: #7a7a72; }
        .param-actions { display: flex; justify-content: flex-end; }
    </style>

    <div class="param-page">
        <h1>Paramètres</h1>
        <p class="ep-sous-titre">Les modifications s’appliquent à partir de leur enregistrement. Les plafonds de réclamation ne changent pas les réclamations déjà déposées.</p>

        <form method="POST" action="{{ route('admin.parametres.update') }}">
            @csrf
            @method('PUT')

            @foreach ($groupes as $titre => $cles)
                <section class="param-carte">
                    <h2>{{ $titre }}</h2>
                    <div class="param-grille">
                        @foreach ($cles as $cle)
                            @continue(! isset($definitions[$cle]))
                            @php $def = $definitions[$cle]; @endphp
                            <div class="champ">
                                <label for="{{ $cle }}">{{ $def['libelle'] }}</label>
                                <input type="number" id="{{ $cle }}" name="{{ $cle }}"
                                       value="{{ old($cle, $valeurs[$cle]) }}"
                                       min="{{ $def['min'] }}" max="{{ $def['max'] }}" required>
                                <small>Entre {{ $def['min'] }} et {{ $def['max'] }} · défaut : {{ $def['defaut'] }}</small>
                                @error($cle)
                                    <div class="alerte alerte-erreur">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div class="param-actions">
                <button type="submit" class="btn btn-primaire">Enregistrer les paramètres</button>
            </div>
        </form>
    </div>
@endsection