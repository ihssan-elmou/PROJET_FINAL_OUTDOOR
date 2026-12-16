@extends('layouts.app')

@section('titre', 'Notifications | OutDoor')

@section('contenu')
<div class="conteneur conteneur-etroit">

    <header class="notif-entete">
        <div>
            <small class="surtitre">CENTRE D'ACTIVITÉ</small>
            <h1>Notifications</h1>
            <p class="texte-gris">Suivez vos réservations, messages et évaluations.</p>
        </div>

        @if ($nbNonLues > 0)
            <form method="POST" action="{{ route('notifications.toutLire') }}">
                @csrf
                <button type="submit" class="lien-bouton">Tout marquer comme lu</button>
            </form>
        @endif
    </header>

    @if ($notifications->isEmpty())
        <p class="notif-vide">Vous n'avez aucune notification pour le moment.</p>
    @else
        <ul class="notif-liste">
            @foreach ($notifications as $notification)
                <li class="notif-ligne {{ $notification->lue ? '' : 'non-lue' }}">
                    <span class="notif-icone" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                    </span>

                    <div class="notif-corps">
                        <p>{{ $notification->message }}</p>
                        <small>{{ $notification->date_envoi?->locale('fr')->diffForHumans() }}</small>
                    </div>

                    @unless ($notification->lue)
                        <form method="POST" action="{{ route('notifications.lire', $notification) }}">
                            @csrf
                            <button type="submit" class="notif-point" title="Marquer comme lu" aria-label="Marquer comme lu"></button>
                        </form>
                    @endunless
                </li>
            @endforeach
        </ul>

        <div class="pagination-zone">{{ $notifications->links('partials.pagination') }}</div>
    @endif
</div>
@endsection