@extends('layouts.admin')

@section('titre', 'Paramètres')

@php
    $groupes = [
        'Réservations' => ['expiration_demande_heures', 'annulation_tardive_jours', 'paiement_delai_heures'],
        'Remboursements' => ['remboursement_total_jours', 'remboursement_partiel_jours', 'remboursement_partiel_pct'],
        'Avis' => ['avis_delai_jours'],
        'Prix premium par défaut' => ['premium_prix_7j', 'premium_prix_15j', 'premium_prix_30j'],
        'Commission' => ['commission_pct'],
        'Réclamations et caution' => [
            'caution_delai_heures',
            'reclamation_non_conforme_pct', 'reclamation_manquant_pct',
            'reclamation_endommage_pct', 'reclamation_autre_pct',
        ],
    ];

    $classees = collect($groupes)->flatten()->all();
    $autres = array_values(array_diff(array_keys($definitions), $classees));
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
        .param-carte h2 { margin: 0 0 .75rem; font-size: 1.1rem; color: #2f5d2a; }
        .param-ligne {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: .6rem 0;
            border-bottom: 1px solid #eeece6;
        }
        .param-ligne label { margin: 0; font-weight: 600; }
        .param-ligne input { width: 120px; flex-shrink: 0; box-sizing: border-box; }
        .param-table { width: 100%; border-collapse: collapse; }
        .param-table th, .param-table td { padding: .5rem; text-align: left; border-bottom: 1px solid #eeece6; white-space: nowrap; }
        .param-table input { width: 90px; box-sizing: border-box; }
        .param-defilement { overflow-x: auto; }
        .param-actions { display: flex; justify-content: flex-end; margin-bottom: 1.25rem; }
    </style>

    <div class="param-page">
        <h1>Paramètres</h1>
        <p class="ep-sous-titre">Les modifications s’appliquent à partir de leur enregistrement. Les plafonds de réclamation ne changent pas les réclamations déjà déposées.</p>

        <form method="POST" action="{{ route('admin.parametres.update') }}">
            @csrf
            @method('PUT')

            @foreach ($groupes as $titre => $champs)
                <section class="param-carte">
                    <h2>{{ $titre }}</h2>
                    @foreach ($champs as $cle)
                        <div class="param-ligne">
                            <label for="{{ $cle }}">{{ $definitions[$cle]['libelle'] }}</label>
                            <input type="number" id="{{ $cle }}" name="{{ $cle }}"
                                   value="{{ old($cle, $valeurs[$cle]) }}"
                                   min="{{ $definitions[$cle]['min'] }}"
                                   max="{{ $definitions[$cle]['max'] }}" required>
                        </div>
                        @error($cle)
                            <div class="alerte alerte-erreur">{{ $message }}</div>
                        @enderror
                    @endforeach
                </section>
            @endforeach

            <div class="param-actions">
                <button type="submit" class="btn btn-primaire">Enregistrer les paramètres</button>
            </div>
        </form>

        <section class="param-carte" id="tarifs">
            <h2>Prix premium par catégorie (DH)</h2>
            <p>Case vide : le prix par défaut s’applique.</p>
            <div class="param-defilement">
                <table class="param-table">
                    <thead>
                        <tr>
                            <th>Catégorie</th>
                            <th>7 jours</th>
                            <th>15 jours</th>
                            <th>30 jours</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $categorie)
                            @php $sac = $errors->getBag('tarif_'.$categorie->id); @endphp
                            <tr>
                                <td>{{ $categorie->parent_id ? '— ' : '' }}{{ $categorie->nom }}</td>
                                @foreach ([7, 15, 30] as $jours)
                                    @php $actuel = $tarifs->get($categorie->id.'-'.$jours)?->prix; @endphp
                                    <td>
                                        <input type="number" min="1" max="10000"
                                               form="tarif-{{ $categorie->id }}"
                                               name="prix[{{ $jours }}]"
                                               aria-label="{{ $categorie->nom }}, {{ $jours }} jours"
                                               value="{{ $sac->any() ? old('prix.'.$jours) : $actuel }}"
                                               placeholder="{{ $valeurs['premium_prix_'.$jours.'j'] }}">
                                    </td>
                                @endforeach
                                <td>
                                    <form id="tarif-{{ $categorie->id }}" method="POST"
                                          action="{{ route('admin.parametres.tarifs.update', $categorie) }}">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="btn btn-primaire">Enregistrer</button>
                                    </form>
                                </td>
                            </tr>
                            @if ($sac->any())
                                <tr><td colspan="5"><div class="alerte alerte-erreur">{{ $sac->first() }}</div></td></tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection