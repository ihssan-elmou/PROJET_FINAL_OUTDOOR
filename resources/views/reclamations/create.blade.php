@extends($espace === 'partenaire' ? 'layouts.partenaire' : 'layouts.app')

@section('titre', 'Déposer une réclamation | OutDoor')

@section($espace === 'partenaire' ? 'partenaire' : 'contenu')
<div class="conteneur">
    <h1>Déposer une réclamation</h1>
    @if ($errors->any())
    <div class="alerte alerte-ko">
        @foreach ($errors->all() as $erreur)
            <p>{{ $erreur }}</p>
        @endforeach
    </div>
@endif
    <p>Réservation : {{ $reservation->annonce->titre }}
       ({{ $reservation->date_debut->format('d/m/Y') }} au {{ $reservation->date_fin->format('d/m/Y') }})</p>

     <form method="POST" action="{{ route('reclamations.store', ['reservation' => $reservation, 'espace' => $espace]) }}" enctype="multipart/form-data">
        @csrf

        <p><a href="{{ route('etats.show', $reservation) }}">Voir l'état des lieux</a></p>

        <div class="champ">
            <label for="motif">Motif</label>
            <select id="motif" name="motif" required>
                <option value="">Choisir un motif</option>
                <option value="materiel_endommage" @selected(old('motif') === 'materiel_endommage')>Matériel endommagé</option>
                <option value="materiel_manquant" @selected(old('motif') === 'materiel_manquant')>Matériel manquant</option>
                <option value="non_conforme" @selected(old('motif') === 'non_conforme')>Non conforme à l’annonce</option>
                <option value="autre" @selected(old('motif') === 'autre')>Autre</option>
            </select>
            @error('motif')
                <div class="alerte alerte-ko">{{ $message }}</div>
            @enderror
        </div>

        <div class="champ">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5" required>{{ old('description') }}</textarea>
            @error('description')
                <div class="alerte alerte-ko">{{ $message }}</div>
            @enderror
        </div>

        <div class="champ">
            <label for="montant_demande">Montant demandé (MAD)</label>
            <input id="montant_demande" type="number" name="montant_demande" min="1" step="0.01" required
                   value="{{ old('montant_demande') }}">
            <small class="texte-gris">
                @if ($espace === 'partenaire')
                    Maximum : la caution ({{ $reservation->caution_montant }} MAD).
                @else
                    Maximum selon le motif : non conforme 100 % du prix, endommagé ou manquant 50 %, autre 20 %.
                @endif
            </small>
        </div>

        <div class="champ">
            <label for="photos">Photos de preuve (1 à 3)</label>
            <input id="photos" type="file" name="photos[]" accept="image/*" multiple required>
        </div>

        <button type="submit" class="btn btn-primaire">Envoyer la réclamation</button>
    </form>
</div>
@endsection
