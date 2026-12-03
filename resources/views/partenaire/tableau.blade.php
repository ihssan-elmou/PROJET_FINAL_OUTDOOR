@extends('layouts.partenaire')

@section('titre', 'Espace partenaire | OutDoor')

@section('partenaire')
    @if ($section === 'tableau')
        <section class="partenaire-section-titre">
            <h2>Tableau de bord</h2>
            <p>Voici ce qui se passe avec vos équipements.</p>
        </section>

        <div class="partenaire-statistiques">
            <article class="partenaire-stat">
                <span>Annonces actives</span>
                <strong>{{ $nbAnnoncesActives }}</strong>
                <small>Vos équipements publiés</small>
            </article>
            <article class="partenaire-stat">
                <span>En attente</span>
                <strong>{{ $demandes->count() }}</strong>
                <small>Demandes à traiter</small>
            </article>
            <article class="partenaire-stat">
                <span>Revenu du mois</span>
                <strong>{{ number_format((float) $revenuMois, 0, ',', ' ') }} MAD</strong>
                <small>Réservations confirmées</small>
            </article>
            <article class="partenaire-stat">
                <span>Note moyenne</span>
                <strong>{{ $noteMoyenne !== null ? number_format((float) $noteMoyenne, 1, ',', ' ') : '—' }}</strong>
                <small>Sur {{ $nbAvis }} avis</small>
            </article>
        </div>

        <div class="partenaire-grille-principale">
            <section class="partenaire-bloc partenaire-demandes">
                <div class="partenaire-bloc-entete">
                    <div>
                        <h2>Demandes à traiter</h2>
                        <p>Les demandes de réservation reçues</p>
                    </div>
                    <a href="{{ route('partenaire.tableau', ['section' => 'annonces']) }}">Mes annonces</a>
                </div>

                @forelse ($demandes as $r)
                    <article class="partenaire-ligne-demande">
                        <div class="partenaire-date">
                            <strong>{{ $r->date_debut->format('d') }}</strong>
                            <span>{{ $r->date_debut->translatedFormat('M') }}</span>
                        </div>
                        <div class="partenaire-ligne-info">
                            <strong>{{ $r->annonce?->titre ?? 'Annonce indisponible' }}</strong>
                            <span>{{ $r->client?->surnom ?? 'Client' }} · {{ $r->date_debut->format('d/m/Y') }} au {{ $r->date_fin->format('d/m/Y') }}</span>
                            <small>Total : {{ number_format((float) $r->prix_total, 2, ',', ' ') }} MAD</small>
                        </div>
                        <div class="partenaire-actions">
                            <form method="POST" action="{{ route('partenaire.reservations.confirmer', $r) }}">
                                @csrf
                                <button type="submit" class="btn">Confirmer</button>
                            </form>
                            <form method="POST" action="{{ route('partenaire.reservations.refuser', $r) }}">
                                @csrf
                                <button type="submit" class="btn btn-contour">Refuser</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="partenaire-vide">Aucune demande en attente pour le moment.</p>
                @endforelse
            </section>

            <section class="partenaire-bloc partenaire-prochaines">
                <div class="partenaire-bloc-entete">
                    <div>
                        <h2>Prochaines réservations</h2>
                        <p>Les départs à venir</p>
                    </div>
                </div>
                @forelse ($prochainesReservations as $reservation)
                    <article class="partenaire-reservation">
                        <div class="partenaire-date">
                            <strong>{{ $reservation->date_debut->format('d') }}</strong>
                            <span>{{ $reservation->date_debut->translatedFormat('M') }}</span>
                        </div>
                        <div>
                            <strong>{{ $reservation->annonce?->titre ?? 'Annonce indisponible' }}</strong>
                            <span>{{ $reservation->client?->surnom ?? 'Client' }}</span>
                            <small class="{{ $reservation->statut === \App\Enums\StatutReservation::Confirmee ? 'statut-confirmee' : 'statut-attente' }}">
                                {{ $reservation->statut === \App\Enums\StatutReservation::Confirmee ? 'Confirmée' : 'En attente' }}
                            </small>
                        </div>
                    </article>
                @empty
                    <p class="partenaire-vide">Aucune réservation à venir.</p>
                @endforelse
            </section>
        </div>

        <section class="partenaire-bloc partenaire-activite">
            <div class="partenaire-bloc-entete">
                <div>
                    <h2>Activité récente</h2>
                    <p>Les dernières réservations reçues</p>
                </div>
            </div>
            <div class="partenaire-activite-liste">
                @forelse ($activiteRecente as $activite)
                    <article>
                        <strong>{{ $activite->statut === \App\Enums\StatutReservation::Confirmee ? 'Réservation confirmée' : 'Nouvelle demande de réservation' }}</strong>
                        <span>{{ $activite->annonce?->titre ?? 'Annonce indisponible' }} · {{ $activite->client?->surnom ?? 'Client' }}</span>
                    </article>
                @empty
                    <p class="partenaire-vide">Votre activité récente apparaîtra ici.</p>
                @endforelse
            </div>
        </section>
    @else
        <section class="partenaire-section-titre">
            <h2>Mes annonces</h2>
            <p>Gérez les équipements que vous proposez à la location.</p>
        </section>

        @if ($annonces->isEmpty())
            <section class="partenaire-bloc partenaire-vide-annonces">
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