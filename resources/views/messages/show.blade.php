@extends('layouts.app')

@section('titre', 'Conversation')

@section('contenu')

@php
    $utilisateur = auth()->user();

    // Déterminer avec qui l'utilisateur discute.
    $proprietaire = $annonce->objet->proprietaire;

    $contact = $utilisateur->id == $client->id
        ? $proprietaire
        : $client;

    $nomContact = trim(($contact->prenom ?? '') . ' ' . ($contact->nom ?? ''));

    $initiales = strtoupper(
        substr($contact->prenom ?? '', 0, 1) .
        substr($contact->nom ?? '', 0, 1)
    );
@endphp

<div class="conversation-page">

    {{-- En-tête --}}
    <div class="conversation-entete">

        <a href="{{ route('messages.index') }}" class="conversation-retour">
            ← Retour aux messages
        </a>

        <div class="conversation-contact">

            <div class="conversation-avatar">
                {{ $initiales ?: '?' }}
            </div>

            <div>
                <h1>{{ $nomContact ?: 'Utilisateur' }}</h1>

                <p>
                    {{ $annonce->objet->libelle ?? 'Annonce' }}
                </p>
            </div>

        </div>

    </div>

    {{-- Zone des messages --}}
    <div class="conversation-corps">

        <div class="conversation-annonce-info">
            <span>Conversation concernant :</span>
            <strong>{{ $annonce->objet->libelle ?? 'Annonce' }}</strong>
        </div>

        <div class="conversation-messages" id="conversation-messages">

            @forelse ($messages as $message)

                @php
                    $estMonMessage = $message->expediteur_id == $utilisateur->id;
                @endphp

                <div class="message-ligne {{ $estMonMessage ? 'message-moi' : 'message-autre' }}">

                    <div class="message-bulle">

                        <p>{{ $message->contenu }}</p>

                        <span class="message-heure">
                            {{ $message->date_envoi?->format('H:i') }}
                        </span>

                    </div>

                </div>

            @empty

                <div class="conversation-vide">
                    <h3>Commencez la conversation</h3>
                    <p>
                        Envoyez votre premier message pour échanger avec
                        {{ $contact->prenom ?? 'cet utilisateur' }}.
                    </p>
                </div>

            @endforelse

        </div>

        {{-- Formulaire d'envoi --}}
        <form
            action="{{ route('messages.store', [
                'annonce' => $annonce->id,
                'client' => $client->id
            ]) }}"
            method="POST"
            class="conversation-formulaire"
        >

            @csrf

            <textarea
                name="contenu"
                rows="2"
                placeholder="Écrivez votre message..."
                required
                maxlength="5000"
            >{{ old('contenu') }}</textarea>

            <button type="submit" class="conversation-envoyer">
                Envoyer
                <span>➤</span>
            </button>

        </form>

        @error('contenu')
            <p class="erreur-message">{{ $message }}</p>
        @enderror

    </div>

</div>

@endsection

@push('scripts')
<script>
    // Faire défiler automatiquement vers le dernier message.
    const zoneMessages = document.getElementById('conversation-messages');

    if (zoneMessages) {
        zoneMessages.scrollTop = zoneMessages.scrollHeight;
    }
</script>
@endpush