@extends('layouts.partenaire')

@section('titre', 'Espace partenaire | OutDoor')

@section('partenaire')
@if ($section === 'tableau')

    <div class="ep-titre">
        <div>
            <p class="ep-date">{{ now()->translatedFormat('l j F Y') }}</p>
            <h1>Bonjour {{ auth()->user()->prenom }},</h1>
            <p class="ep-sous-titre">Voici ce qui se passe avec vos locations aujourd'hui.</p>
        </div>
        <a href="{{ route('annonces.create') }}" class="btn ep-bouton">+ Déposer une annonce</a>
    </div>

    <div class="ep-stats">
        <article class="ep-stat">
            <div>
                <span>Annonces actives</span>
                <strong>{{ $nbAnnoncesActives }}</strong>
                <small>Vos équipements publiés</small>
            </div>

        </article>

        <article class="ep-stat">
            <div>
                <span>Demandes à traiter</span>
                <strong>{{ $demandes->count() }}</strong>
                <small>Réponse sous {{ \App\Models\Parametre::valeur('expiration_demande_heures') }} heures</small>
            </div>

        </article>

        <article class="ep-stat">
            <div>
              <span>Revenu net du mois (après commission)</span>
                <strong>{{ number_format((float) $revenuMois, 0, ',', ' ') }} MAD</strong>
                <small>Réservations confirmées</small>
            </div>

        </article>

        <article class="ep-stat">
            <div>
                <span>Note moyenne</span>
                <strong>{{ $noteMoyenne !== null ? number_format((float) $noteMoyenne, 1, ',', ' ') : '—' }}</strong>
                <small>Sur {{ $nbAvis }} avis</small>
            </div>

        </article>
    </div>

    <div class="ep-grille">
        <section class="ep-bloc">
            <div class="ep-bloc-entete">
                <h2>Demandes à traiter</h2>
                @if (Route::has('partenaire.reservations'))
                    <a href="{{ route('partenaire.reservations') }}">Voir toutes →</a>
                @endif
            </div>

            @forelse ($demandes as $r)
                <article class="ep-demande">
                    <span class="ep-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($r->client?->surnom ?? 'C', 0, 1)) }}</span>

                    <div class="ep-demande-info">
                        <strong>{{ $r->client?->surnom ?? 'Client' }}</strong>
                        <small>{{ $r->annonce?->titre ?? 'Annonce indisponible' }} · {{ $r->date_debut->format('d/m') }} – {{ $r->date_fin->format('d/m/Y') }}</small>
                    </div>

                    <div class="ep-demande-prix">
                        <strong>{{ number_format((float) $r->prix_total, 0, ',', ' ') }} MAD</strong>
                        @if ($r->date_expiration)
                            <small>{{ max(0, (int) now()->diffInHours(\Illuminate\Support\Carbon::parse($r->date_expiration), false)) }} h restantes</small>
                        @endif
                    </div>

                    <div class="ep-demande-actions">
    <form method="POST" action="{{ route('partenaire.reservations.confirmer', $r) }}">
        @csrf
        <button type="submit" class="ep-oui" title="Confirmer" aria-label="Confirmer la demande">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
        </button>
    </form>
    <form method="POST" action="{{ route('partenaire.reservations.refuser', $r) }}">
        @csrf
        <button type="submit" class="ep-non" title="Refuser" aria-label="Refuser la demande">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </form>
</div>
                </article>
            @empty
                <p class="partenaire-vide">Aucune demande en attente pour le moment.</p>
            @endforelse
        </section>

        <section class="ep-bloc">
            <div class="ep-bloc-entete">
                <h2>Revenus</h2>
                <span class="texte-gris">Ce mois</span>
            </div>

            <p class="ep-revenu-total">{{ number_format((float) $revenuMois, 0, ',', ' ') }} MAD</p>

            @isset($revenusParMois)
                @php $max = max(1, collect($revenusParMois)->max('montant')); @endphp
                <div class="ep-barres">
                    @foreach ($revenusParMois as $m)
                        <div class="ep-barre-col">
                            <div class="ep-barre" style="height: {{ round($m['montant'] / $max * 80) }}%"></div>
                            <span>{{ $m['mois'] }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="partenaire-vide">Le revenu est calculé sur les réservations confirmées du mois.</p>
            @endisset
        </section>
    </div>

    <section class="ep-bloc">
        <div class="ep-bloc-entete">
            <h2>Prochaines réservations</h2>
        </div>
        @forelse ($prochainesReservations as $reservation)
            <article class="ep-demande">
                <span class="ep-avatar">{{ $reservation->date_debut->format('d') }}</span>
                <div class="ep-demande-info">
                    <strong>{{ $reservation->annonce?->titre ?? 'Annonce indisponible' }}</strong>
                    <small>{{ $reservation->client?->surnom ?? 'Client' }} · {{ $reservation->date_debut->translatedFormat('d M') }}</small>
                </div>
                <small class="{{ $reservation->statut === \App\Enums\StatutReservation::Confirmee ? 'statut-confirmee' : 'statut-attente' }}">
                    {{ $reservation->statut === \App\Enums\StatutReservation::Confirmee ? 'Confirmée' : 'En attente' }}
                </small>
            </article>
        @empty
            <p class="partenaire-vide">Aucune réservation à venir.</p>
        @endforelse
    </section>

@else

    <div class="ep-titre">
        <div>
            <h1>Mes annonces</h1>
            <p class="ep-sous-titre">Gérez les équipements que vous proposez à la location.</p>
        </div>
        <a href="{{ route('annonces.create') }}" class="btn ep-bouton">+ Déposer une annonce</a>
    </div>

    @if ($annonces->isEmpty())
        <section class="ep-bloc partenaire-vide-annonces">
            <h2>Aucune annonce pour le moment</h2>
            <p>Ajoutez votre premier équipement pour commencer.</p>
            <a href="{{ route('annonces.create') }}" class="btn">+ Ajouter une annonce</a>
        </section>
    @else
        <div class="partenaire-annonces-grille">
            @foreach ($annonces as $annonce)
                <article class="partenaire-carte-annonce">
                    <a class="partenaire-photo-annonce" href="{{ route('annonces.edit', $annonce) }}">
                        @if ($annonce->photo_principale)
                            <img src="{{ $annonce->photo_principale->url }}" alt="{{ $annonce->titre }}" loading="lazy">
                        @else
                            <span>Pas de photo</span>
                        @endif
                    </a>
                    <div class="partenaire-carte-corps">
                        <span class="partenaire-categorie">{{ $annonce->categorie?->nom ?? 'Sans catégorie' }} · {{ $annonce->ville }}</span>
                        <h3>{{ $annonce->titre }}</h3>
                        <p class="partenaire-prix">{{ number_format((float) $annonce->prix_jour, 0, ',', ' ') }} MAD <span>/ jour</span></p>
                        <p class="partenaire-statut {{ $annonce->archivee ? 'archivee' : 'active' }}">{{ $annonce->archivee ? 'Archivée' : 'Active' }}</p>
                        <div class="partenaire-carte-actions">
                            <a href="{{ route('annonces.edit', $annonce) }}" class="btn btn-contour">Modifier</a>
                            @unless ($annonce->archivee)
                                <form method="POST" action="{{ route('annonces.destroy', $annonce) }}" onsubmit="return confirm('Archiver cette annonce ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-contour">Archiver</button>
                                </form>
                            @endunless
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="pagination-zone">{{ $annonces->links('partials.pagination') }}</div>
    @endif

@endif
@endsection