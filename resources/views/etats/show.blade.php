@extends($espace === 'partenaire' ? 'layouts.partenaire' : 'layouts.app')

@section('titre', 'État des lieux | OutDoor')

@section($espace === 'partenaire' ? 'partenaire' : 'contenu')
<div class="conteneur">
    <h1>État des lieux</h1>
    <p>{{ $reservation->annonce->titre }}, du {{ $reservation->date_debut->format('d/m/Y') }}
       au {{ $reservation->date_fin->format('d/m/Y') }}</p>

    @if ($errors->any())
        <div class="alerte alerte-ko">
            @foreach ($errors->all() as $erreur)
                <p>{{ $erreur }}</p>
            @endforeach
        </div>
    @endif

    @foreach (['depart' => 'Au départ', 'retour' => 'Au retour'] as $moment => $titre)
        <section>
            <h2>{{ $titre }}</h2>

            @if ($etat = $etats->get($moment))
                <ul>
                    <li>Objet abîmé : {{ $etat->endommage ? 'oui' : 'non' }}</li>
                    <li>Pièces manquantes : {{ $etat->manquant ? 'oui' : 'non' }}</li>
                    <li>Différent de l'annonce : {{ $etat->non_conforme ? 'oui' : 'non' }}</li>
                </ul>
                <p>{{ $etat->commentaire }}</p>
                @foreach ($etat->photos ?? [] as $photo)
                    <a href="{{ asset($photo) }}" target="_blank"><img src="{{ asset($photo) }}" alt="Photo" width="120"></a>
                @endforeach

                <p>
                    @if ($etat->reponse === 'valide') Validé par les deux.
                    @elseif ($etat->reponse === 'desaccord') Désaccord.
                    @else En attente de validation.
                    @endif
                </p>

                @if (! $etat->reponse && (int) $etat->auteur_id !== (int) auth()->id())
                    <form method="POST" action="{{ route('etats.repondre', [$reservation, $etat]) }}">
                        @csrf
                        <button class="btn" name="reponse" value="valide">Je valide</button>
                        <button class="btn btn-contour" name="reponse" value="desaccord">Je ne suis pas d'accord</button>
                    </form>
                @endif
            @elseif ($ouverts[$moment])
                <form method="POST" action="{{ route('etats.store', $reservation) }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="moment" value="{{ $moment }}">
                    <p><label><input type="checkbox" name="endommage" value="1"> Objet abîmé</label></p>
                    <p><label><input type="checkbox" name="manquant" value="1"> Pièces manquantes</label></p>
                    <p><label><input type="checkbox" name="non_conforme" value="1"> Différent de l'annonce</label></p>
                    <div class="champ">
                        <label for="commentaire-{{ $moment }}">Détails</label>
                        <textarea id="commentaire-{{ $moment }}" name="commentaire" rows="3"></textarea>
                    </div>
                    <div class="champ">
                        <label for="photos-{{ $moment }}">Photos (1 à 4)</label>
                        <input id="photos-{{ $moment }}" type="file" name="photos[]" accept="image/*" multiple required>
                    </div>
                    <button class="btn">Enregistrer</button>
                </form>
            @else
                <p class="texte-gris">Pas d'état des lieux. Le formulaire n'est pas ouvert à cette date.</p>
            @endif
        </section>
    @endforeach
</div>
@endsection
