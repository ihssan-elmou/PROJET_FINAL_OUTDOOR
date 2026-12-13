<article class="ligne">

    <div class="ligne-corps">

        <strong>
            {{ $reclamation->reservation->annonce->titre }}
        </strong>

        <small class="texte-gris">
            @php
                $motifs = [
                    'materiel_endommage' => 'Matériel endommagé',
                    'materiel_manquant' => 'Matériel manquant',
                    'non_conforme' => 'Non conforme',
                    'autre' => 'Autre',
                ];
            @endphp

            {{ $motifs[$reclamation->motif] ?? $reclamation->motif }}
            · {{ number_format($reclamation->montant_demande, 2, ',', ' ') }} MAD demandés
            · Le {{ $reclamation->date_creation->format('d/m/Y') }}
        </small>

        <p>{{ $reclamation->description }}</p>

        {{-- Photos justificatives --}}
        @foreach ($reclamation->photos as $photo)
            <a href="{{ asset($photo->chemin) }}" target="_blank">
                <img src="{{ asset($photo->chemin) }}"
                     alt="Preuve"
                     width="90">
            </a>
        @endforeach

        {{-- Réponse --}}
        @if ($reclamation->reponse)
            <p>
                <strong>
                    Réponse :
                    {{ $reclamation->reponse === 'acceptee' ? 'Acceptée' : 'Contestée' }}
                </strong>

                {{ $reclamation->reponse_texte }}
            </p>
        @endif

        {{-- Décision administrative --}}
        @if ($reclamation->statut === 'cloturee')
            <p>
                <strong>
                    {{ $reclamation->montant_accorde }} MAD accordés.
                </strong>
                {{ $reclamation->reponse_admin }}
            </p>

        @elseif ($recue && ! $reclamation->reponse && $reclamation->date_limite_reponse?->isFuture())

            <p>
                Répondez avant le
                {{ $reclamation->date_limite_reponse->format('d/m/Y H:i') }}.
            </p>

            <form method="POST"
                  action="{{ route('reclamations.repondre', $reclamation) }}"
                  enctype="multipart/form-data">

                @csrf

                <div class="champ">
                    <label for="texte-{{ $reclamation->id }}">
                        Explication (obligatoire pour contester)
                    </label>

                    <textarea id="texte-{{ $reclamation->id }}"
                              name="reponse_texte"
                              rows="3"></textarea>
                </div>

                <input type="file"
                       name="photos[]"
                       accept="image/*"
                       multiple>

                <button class="btn" name="reponse" value="acceptee">
                    J'accepte
                </button>

                <button class="btn btn-contour" name="reponse" value="contestee">
                    Je conteste
                </button>

            </form>
        @endif

    </div>

    <span class="badge-statut badge-neutre">
        {{ $reclamation->statut === 'cloturee' ? 'Traitée' : 'En attente' }}
    </span>

</article>