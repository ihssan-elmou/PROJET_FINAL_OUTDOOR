@extends('layouts.admin')

@section('titre', 'Réclamations')

@section('contenu')
    <style>
        .tableau-ligne.ligne-reclamation { grid-template-columns: 1.4fr .8fr 1.2fr 2fr .9fr 1.6fr; }
        .ligne-reclamation .edition { display: flex; gap: .5rem; }
        .ligne-reclamation select { flex: 1; padding: .45rem; border: 1px solid var(--bordure); border-radius: 8px; font: inherit; }
    </style>

    <div class="ep-titre">
        <div>
            <p class="ep-date">Administration</p>
            <h1>Réclamations</h1>
            <p class="ep-sous-titre">{{ $reclamations->total() }} réclamation(s)</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.reclamations.index') }}" class="panneau">
        <div class="champ">
            <label for="statut">Statut</label>
            <select id="statut" name="statut" onchange="this.form.submit()">
                <option value="">Tous les statuts</option>
                @foreach ($statuts as $cle => $libelle)
                    <option value="{{ $cle }}" @selected($statut === $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="tableau">
        <div class="tableau-ligne tableau-entete ligne-reclamation">
            <span>AUTEUR</span><span>RÔLE</span><span>MOTIF</span><span>DESCRIPTION</span><span>DATE</span><span>STATUT</span>
        </div>

        @forelse ($reclamations as $reclamation)
            <div class="tableau-ligne ligne-reclamation">
                <span>{{ $reclamation->auteur->prenom }} {{ $reclamation->auteur->nom }}<br><small>{{ $reclamation->auteur->email }}</small></span>
                <span>{{ $reclamation->espace_auteur === 'partenaire' ? 'Partenaire' : 'Client' }}</span>
                <span>{{ $motifs[$reclamation->motif] ?? $reclamation->motif }}</span>
                <span>{{ \Illuminate\Support\Str::limit($reclamation->description, 120) }}</span>
                <span>{{ $reclamation->date_creation->format('d/m/Y') }}</span>
                <form method="POST" action="{{ route('admin.reclamations.statut', $reclamation) }}" class="edition">
                    @csrf
                    @method('PATCH')
                    <select name="statut" aria-label="Statut">
                        @foreach ($statuts as $cle => $libelle)
                            <option value="{{ $cle }}" @selected($reclamation->statut === $cle)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-contour">OK</button>
                </form>
            </div>
        @empty
            <p class="aucun-resultat">Aucune réclamation.</p>
        @endforelse
    </div>

    <div class="pagination-zone">{{ $reclamations->links('partials.pagination') }}</div>
@endsection