@extends('layouts.admin')

@section('titre', 'Réservations suspendues')

@section('contenu')
    <div class="ep-titre">
        <div>
            <p class="ep-date">Administration</p>
            <h1>Réservations suspendues</h1>
            <p class="ep-sous-titre">{{ $comptes->total() }} client(s) ne peuvent plus réserver pour le moment. Ils peuvent toujours se connecter.</p>
        </div>
    </div>

    <div class="tableau">
        <div class="tableau-ligne tableau-entete" style="grid-template-columns: 2fr 1fr 1fr;">
            <span>EMAIL</span><span>FIN DU BLOCAGE</span><span>ACTION</span>
        </div>

        @forelse ($comptes as $compte)
            <div class="tableau-ligne" style="grid-template-columns: 2fr 1fr 1fr;">
                <span>{{ $compte->email }}</span>
                <span>{{ $compte->reservations_bloquees_jusqua->format('d/m/Y') }}</span>
                <span>
                    <form method="POST" action="{{ route('admin.utilisateurs.debloquer', $compte) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-contour">Débloquer</button>
                    </form>
                </span>
            </div>
        @empty
                    <p class="aucun-resultat">Aucune réservation suspendue.</p>
        @endforelse
    </div>

    <div class="pagination-zone">{{ $comptes->links('partials.pagination') }}</div>
@endsection