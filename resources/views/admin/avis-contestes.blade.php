@extends('layouts.admin')

@section('titre', 'Avis contestés')

@section('contenu')
    <style>
        .avis-page { max-width: 880px; }
        .avis-carte {
            background: #fff;
            border: 1px solid #e5e2da;
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.25rem;
        }
        .avis-entete { display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: .75rem; }
        .avis-entete h2 { margin: 0; font-size: 1.1rem; color: #2f5d2a; }
        .avis-date { color: #6b6b6b; font-size: .9rem; }
        .avis-bloc { background: #f6f4ee; border-radius: 12px; padding: 1rem; margin: .75rem 0; }
        .avis-bloc p { margin: .25rem 0; }
        .avis-actions { display: flex; gap: .75rem; flex-wrap: wrap; margin-top: .75rem; }
    </style>

    <div class="avis-page">
        <h1>Avis contestés</h1>
        <p class="ep-sous-titre">Examinez les faits, puis masquez ou conservez l’avis. La décision est définitive. Vous ne pouvez ni modifier ni supprimer un avis.</p>

        @php $cibles = ['objet' => 'le matériel', 'partenaire' => 'le partenaire', 'client' => 'le client']; @endphp

        @forelse ($contestations as $c)
            @php
                $avis = $c->evaluation;
                $reservation = $avis->reservation;
                $sac = $errors->getBag('contestation_'.$c->id);
            @endphp

            <section class="avis-carte">
                <div class="avis-entete">
                    <h2>{{ \App\Models\ContestationAvis::MOTIFS[$c->motif] ?? $c->motif }}</h2>
                    <span class="avis-date">Contesté le {{ $c->created_at->format('d/m/Y') }}</span>
                </div>

                @if ($c->details)
                    <p><strong>Précisions :</strong> {{ $c->details }}</p>
                @endif

                <div class="avis-bloc">
                    <p><strong>Avis sur {{ $cibles[$avis->cible] ?? $avis->cible }} : {{ $avis->note }}/5</strong></p>
                    <p>{{ $avis->commentaire ?: 'Aucun commentaire.' }}</p>
                </div>

                <p><strong>Avis écrit par :</strong> {{ $avis->auteur->prenom }} {{ $avis->auteur->nom }} ({{ $avis->auteur->email }})</p>
                <p><strong>Contesté par :</strong> {{ $c->auteur->prenom }} {{ $c->auteur->nom }} ({{ $c->auteur->email }})</p>
                <p><strong>Réservation :</strong>
                    {{ $reservation->annonce->titre ?? 'Annonce #'.$reservation->annonce_id }},
                    du {{ $reservation->date_debut->format('d/m/Y') }} au {{ $reservation->date_fin->format('d/m/Y') }}
                    (client : {{ $reservation->client->prenom }} {{ $reservation->client->nom }})
                </p>

                @php
                    $autres = $autresAvis->get($reservation->id, collect())->where('id', '!=', $avis->id);
                    $etatsRes = $etats->get($reservation->id, collect())->keyBy('moment');
                    $reclamationsRes = $reclamations->get($reservation->id, collect());
                    $motifsReclamation = ['materiel_endommage' => 'Matériel endommagé', 'materiel_manquant' => 'Matériel manquant', 'non_conforme' => 'Non conforme', 'autre' => 'Autre'];
                @endphp

                <div class="avis-bloc">
                    <p><strong>Éléments pour décider</strong></p>

                    <p><em>Autre avis de cette réservation</em></p>
                    @forelse ($autres as $autre)
                        <p>Sur {{ $cibles[$autre->cible] ?? $autre->cible }} : {{ $autre->note }}/5, par {{ $autre->auteur->prenom }} {{ $autre->auteur->nom }}
                            — {{ $autre->commentaire ?: 'sans commentaire' }}</p>
                    @empty
                        <p>Aucun autre avis.</p>
                    @endforelse

                    <p><em>États des lieux</em></p>
                    @foreach (['depart' => 'Départ', 'retour' => 'Retour'] as $moment => $titreMoment)
                        @php $etat = $etatsRes->get($moment); @endphp
                        @if ($etat)
                            @php
                                $problemes = collect(['endommage' => 'matériel endommagé', 'manquant' => 'pièces manquantes', 'non_conforme' => 'non conforme'])
                                    ->filter(fn ($libelle, $cle) => $etat->$cle)->values();
                            @endphp
                            <p>
                                {{ $titreMoment }} : {{ $problemes->isEmpty() ? 'rien à signaler' : $problemes->implode(', ') }}
                                @if ($etat->commentaire) — « {{ $etat->commentaire }} » @endif
                                — {{ count($etat->photos ?? []) }} photo(s)
                                — {{ ['valide' => 'validé par l’autre partie', 'desaccord' => 'en désaccord'][$etat->reponse] ?? 'pas encore de réponse' }}
                            </p>
                        @else
                            <p>{{ $titreMoment }} : pas d’état des lieux.</p>
                        @endif
                    @endforeach

                    <p><em>Réclamations sur cette réservation</em></p>
                    @forelse ($reclamationsRes as $r)
                        <p>{{ $motifsReclamation[$r->motif] ?? $r->motif }}, déposée par {{ $r->espace_auteur }}, statut « {{ $r->statut }} »,
                            {{ number_format($r->montant_demande, 0, ',', ' ') }} MAD demandés
                            @if ($r->montant_accorde !== null), {{ number_format($r->montant_accorde, 0, ',', ' ') }} MAD accordés @endif</p>
                    @empty
                        <p>Aucune réclamation.</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('admin.avis-contestes.decider', $c) }}">
                    @csrf
                    @method('PATCH')

                    <div class="champ">
                        <label for="reponse-{{ $c->id }}">Motif de votre décision</label>
                        <textarea id="reponse-{{ $c->id }}" name="reponse_admin" rows="2" maxlength="255" required>{{ $sac->any() ? old('reponse_admin') : '' }}</textarea>
                    </div>

                    @if ($sac->any())
                        <div class="alerte alerte-erreur">{{ $sac->first() }}</div>
                    @endif

                    <div class="avis-actions">
                        <button type="submit" name="decision" value="masquer" class="btn btn-primaire"
                                onclick="return confirm('Masquer cet avis ? Il disparaîtra de la fiche et de la note.')">
                            Masquer l’avis
                        </button>
                        <button type="submit" name="decision" value="conserver" class="btn btn-contour">
                            Conserver l’avis
                        </button>
                    </div>
                </form>
            </section>
        @empty
            <p>Aucun avis contesté à examiner.</p>
        @endforelse

        {{ $contestations->links() }}
    </div>
@endsection