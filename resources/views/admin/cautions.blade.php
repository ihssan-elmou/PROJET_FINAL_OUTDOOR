@extends('layouts.admin')

@section('titre', 'Litiges de caution')

@section('contenu')
    <div class="ep-titre">
        <div>
            <p class="ep-date">Administration</p>
            <h1>Litiges de caution</h1>
            <p class="ep-sous-titre">{{ $enLitige->count() }} demande(s) à traiter</p>
        </div>
    </div>

    @forelse ($enLitige as $r)
        <section class="panneau" style="margin-bottom:1.25rem">
            <h2 style="margin-top:0">{{ $r->annonce->titre }}</h2>
            <p>
                Client : <strong>{{ $r->client->prenom }} {{ $r->client->nom }}</strong> ·
                Partenaire : <strong>{{ $r->annonce->objet->proprietaire->prenom }} {{ $r->annonce->objet->proprietaire->nom }}</strong><br>
                Location du {{ $r->date_debut->format('d/m/Y') }} au {{ $r->date_fin->format('d/m/Y') }}<br>
                Caution : <strong>{{ number_format((float) $r->caution_montant, 2, ',', ' ') }} MAD</strong> ·
                Montant demandé : <strong>{{ number_format((float) $r->caution_montant_demande, 2, ',', ' ') }} MAD</strong>
            </p>
            <p><em>Motif du partenaire :</em> {{ $r->caution_motif }}</p>

            <form method="POST" action="{{ route('admin.cautions.decider', $r) }}">
                @csrf
                @method('PATCH')

                <div class="champ">
                    <label for="decision-{{ $r->id }}">Décision</label>
                    <select name="decision" id="decision-{{ $r->id }}" required>
                        <option value="accorder">Accorder (tout ou partie)</option>
                        <option value="refuser">Refuser (libérer la caution)</option>
                    </select>
                </div>
                <div class="champ">
                    <label for="montant-{{ $r->id }}">Montant retenu (MAD, maximum {{ number_format((float) $r->caution_montant_demande, 2, ',', ' ') }})</label>
                    <input type="number" step="0.01" min="0.01" max="{{ $r->caution_montant_demande }}"
                           name="montant" id="montant-{{ $r->id }}" value="{{ $r->caution_montant_demande }}">
                </div>
                <div class="champ">
                    <label for="motif-{{ $r->id }}">Motif de la décision</label>
                    <textarea name="motif" id="motif-{{ $r->id }}" rows="2" required></textarea>
                </div>
                <button type="submit" class="btn btn-primaire">Enregistrer la décision</button>
            </form>
        </section>
    @empty
        <p class="aucun-resultat">Aucun litige de caution en cours.</p>
    @endforelse

    @if ($errors->any())
        <div class="alerte alerte-erreur">
            @foreach ($errors->all() as $erreur)<p>{{ $erreur }}</p>@endforeach
        </div>
    @endif

    <h2>Décisions récentes</h2>
    <div class="tableau">
        <div class="tableau-ligne tableau-entete">
            <span>ANNONCE</span><span>CLIENT</span><span>RÉSULTAT</span><span>MONTANT RETENU</span><span>DATE</span>
        </div>
        @forelse ($traitees as $r)
            <div class="tableau-ligne">
                <span>{{ $r->annonce->titre }}</span>
                <span>{{ $r->client->prenom }} {{ $r->client->nom }}</span>
                <span><span class="badge-statut {{ $r->caution_statut->badge() }}">{{ $r->caution_statut->libelle() }}</span></span>
                <span>{{ number_format((float) $r->caution_montant_retenu, 2, ',', ' ') }} MAD</span>
                <span>{{ $r->caution_traitee_le?->format('d/m/Y') }}</span>
            </div>
        @empty
            <p class="aucun-resultat">Aucune décision pour le moment.</p>
        @endforelse
    </div>
    <div class="pagination-zone">{{ $traitees->links('partials.pagination') }}</div>
@endsection