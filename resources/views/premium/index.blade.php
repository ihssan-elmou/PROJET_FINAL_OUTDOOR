@extends('layouts.partenaire')

@section('titre', 'Option Premium | OutDoor')

@section('partenaire')
@php
    $premiere = $annonces->first(fn ($a) => ! ($a->premium_fin && $a->premium_fin->gte(today())));
    $choisie = (int) old('annonce_id', $premiere?->id);
    $formuleChoisie = (int) old('formule', 15);
@endphp

    <div class="ep-titre">
        <div>
            <p class="ep-date">PLUS DE VISIBILITÉ</p>
            <h1>Option Premium</h1>
            <p class="ep-sous-titre">Mettez une annonce en avant pendant la durée de votre choix. Le premium démarre dès le paiement, dernier jour inclus.</p>
        </div>
        <p class="pm-compteur"><strong>{{ $nbPremiums }} / {{ $maxPremiums }}</strong> annonces premium</p>
    </div>

    @if ($annonces->isEmpty())
        <section class="ep-bloc">
            <p class="partenaire-vide">Vous n'avez aucune annonce active à mettre en avant.</p>
            <a href="{{ route('annonces.create') }}" class="btn">+ Déposer une annonce</a>
        </section>
    @else
        <form method="POST" action="{{ route('premium.store') }}" class="pm-grille">
            @csrf

            <section class="ep-bloc pm-formulaire">
                @if ($nbPremiums >= $maxPremiums)
                    <p class="alerte alerte-erreur">Vous avez atteint le maximum de {{ $maxPremiums }} annonces premium en même temps.</p>
                @endif

                <div class="champ">
                    <label for="annonce_id">Sélectionnez une annonce</label>
                    <select name="annonce_id" id="annonce_id" required>
                        <option value="">-- Choisir une annonce --</option>
                        @foreach ($annonces as $annonce)
                            @php $dejaPremium = $annonce->premium_fin && $annonce->premium_fin->gte(today()); @endphp
                            <option value="{{ $annonce->id }}"
                                    data-titre="{{ $annonce->titre }}"
                                    data-lieu="{{ $annonce->categorie?->nom }} · {{ $annonce->ville }}"
                                    data-prix="{{ number_format((float) $annonce->prix_jour, 0, ',', ' ') }}"
                                    data-photo="{{ $annonce->photo_principale?->url }}"
                                    data-url="{{ route('annonces.show', $annonce) }}"
                                    @selected($choisie === $annonce->id)
                                    @disabled($dejaPremium)>
                                {{ $annonce->titre }}@if ($dejaPremium) (premium jusqu'au {{ $annonce->premium_fin->format('d/m/Y') }})@endif
                            </option>
                        @endforeach
                    </select>
                    @error('annonce_id')
                        <p class="alerte alerte-erreur">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pm-formules">
                    @foreach ($formules as $jours => $prix)
                        <label class="pm-formule">
                            <input type="radio" name="formule" value="{{ $jours }}"
                                   @checked($formuleChoisie === (int) $jours) required>
                            @if ((int) $jours === 15)
                                <span class="pm-etiquette">Recommandé</span>
                            @endif
                            <span class="pm-jours">{{ $jours }} jours</span>
                            <span class="pm-prix">{{ number_format((float) $prix, 0, ',', ' ') }} MAD</span>
                            <span class="pm-parjour">soit {{ number_format((float) $prix / $jours, 1, ',', ' ') }} MAD/jour</span>
                        </label>
                    @endforeach
                </div>
                @error('formule')
                    <p class="alerte alerte-erreur">{{ $message }}</p>
                @enderror

                <h2 class="pm-sous-titre">Votre annonce Premium bénéficie de :</h2>
                <ul class="pm-avantages">
                    <li>Position prioritaire dans les résultats de recherche</li>
                    <li>Badge Premium distinctif</li>
                    <li>Présence sur la page d'accueil</li>
                </ul>

                <button type="submit" class="btn btn-large" @disabled($nbPremiums >= $maxPremiums)>{{ config('services.paiement.passerelle') === 'youcanpay' ? 'Payer en ligne et activer' : 'Simuler le paiement et activer' }}</button>
            </section>

            <aside class="ep-bloc pm-apercu" id="apercu" hidden>
                <p class="ep-date">APERÇU DE LA MISE EN AVANT</p>
                <article class="carte">
                    <div class="carte-image">
                        <img id="apercu-photo" src="" alt="" hidden>
                        <div class="carte-sans-photo" id="apercu-sans-photo" hidden>Pas de photo</div>
                        <span class="badge-premium">Premium</span>
                    </div>
                    <div class="carte-corps">
                        <p class="carte-lieu" id="apercu-lieu"></p>
                        <h3 class="carte-titre" id="apercu-titre"></h3>
                        <div class="carte-pied">
                            <strong id="apercu-prix"></strong>
                            <a href="#" id="apercu-lien" class="btn btn-contour">Voir l'annonce</a>
                        </div>
                    </div>
                </article>
            </aside>
        </form>
    @endif

    <section class="ep-bloc">
        <div class="ep-bloc-entete">
            <h2>Historique des paiements</h2>
        </div>

        @forelse ($historique as $paiement)
            <article class="ep-demande">
                <div class="ep-demande-info">
                    <strong>{{ $paiement->annonce?->titre ?? 'Annonce indisponible' }}</strong>
                    <small>{{ $paiement->reference }} · {{ ($paiement->date_paiement ?? $paiement->created_at)->format('d/m/Y') }}</small>
                </div>
                <div class="ep-demande-prix">
                    <strong>{{ number_format((float) $paiement->montant, 0, ',', ' ') }} MAD</strong>
                    @if ($paiement->statut === 'en_attente')
                        <a href="{{ route('premium.payer', $paiement) }}" class="btn btn-contour">Payer</a>
                    @elseif ($paiement->statut === 'rembourse')
                        <small>Remboursé</small>
                    @elseif ($paiement->statut !== 'paye')
                        <small>Non payé</small>
                    @endif
                </div>
            </article>
        @empty
            <p class="partenaire-vide">Aucun paiement premium pour le moment.</p>
        @endforelse
    </section>

@endsection

@push('scripts')
<script>
    (function () {
        var liste = document.getElementById('annonce_id');
        var zone = document.getElementById('apercu');
        if (!liste || !zone) return;

        var photo = document.getElementById('apercu-photo');
        var sansPhoto = document.getElementById('apercu-sans-photo');

        function majApercu() {
            var option = liste.options[liste.selectedIndex];

            if (!option || !option.value) {
                zone.hidden = true;
                return;
            }

            zone.hidden = false;
            document.getElementById('apercu-titre').textContent = option.dataset.titre;
            document.getElementById('apercu-lieu').textContent = option.dataset.lieu;
            document.getElementById('apercu-prix').textContent = option.dataset.prix + ' MAD / jour';
            document.getElementById('apercu-lien').setAttribute('href', option.dataset.url);

            if (option.dataset.photo) {
                photo.src = option.dataset.photo;
                photo.hidden = false;
                sansPhoto.hidden = true;
            } else {
                photo.hidden = true;
                sansPhoto.hidden = false;
            }
        }

        liste.addEventListener('change', majApercu);
        majApercu();
    })();
</script>
@endpush