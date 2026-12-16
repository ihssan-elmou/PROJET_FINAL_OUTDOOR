@extends('layouts.app')

@section('titre', 'Paiement sécurisé | OutDoor')

@section('contenu')

<style>
    .paiement-page {
        max-width: 650px;
        margin: 3rem auto;
        padding: 0 1rem 3rem;
    }

    .paiement-entete {
        text-align: center;
        margin-bottom: 2rem;
    }

    .paiement-entete h1 {
        color: var(--vert-fonce);
        font-size: 1.8rem;
        margin-bottom: 0.5rem;
    }

    .paiement-entete p {
        color: var(--gris);
        margin: 0;
    }

    .paiement-carte {
        background: #fff;
        border: 1px solid var(--bordure);
        border-radius: 18px;
        padding: 2rem;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.05);
    }

    .paiement-montant {
        background: var(--vert-clair);
        border-radius: 12px;
        padding: 1.2rem;
        text-align: center;
        margin-bottom: 1.8rem;
    }

    .paiement-montant span {
        display: block;
        color: var(--gris);
        font-size: 0.9rem;
        margin-bottom: 0.4rem;
    }

    .paiement-montant strong {
        display: block;
        color: var(--vert-fonce);
        font-size: 2rem;
    }

    .paiement-section-titre {
        color: var(--texte);
        font-size: 1.1rem;
        margin-bottom: 1rem;
    }

    #carte-paiement {
        padding: 1rem;
        border: 1px solid var(--bordure);
        border-radius: 12px;
        margin-bottom: 1.5rem;
        min-height: 100px;
    }

    .paiement-bouton {
        width: 100%;
        padding: 0.9rem 1.5rem;
        border: none;
        border-radius: 999px;
        background: var(--vert);
        color: white;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s, transform 0.2s;
    }

    .paiement-bouton:hover {
        background: var(--vert-fonce);
        transform: translateY(-1px);
    }

    .paiement-bouton:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }

    .paiement-securite {
        text-align: center;
        color: var(--gris);
        font-size: 0.85rem;
        margin-top: 1.2rem;
    }

    #erreur-paiement {
        margin-bottom: 1rem;
    }

    @media (max-width: 600px) {
        .paiement-page {
            margin-top: 1.5rem;
        }

        .paiement-carte {
            padding: 1.2rem;
        }

        .paiement-entete h1 {
            font-size: 1.5rem;
        }

        .paiement-montant strong {
            font-size: 1.7rem;
        }
    }
</style>

<div class="paiement-page">

    <div class="paiement-entete">
        <h1>Finaliser mon paiement</h1>
        <p>{{ $sousTitre ?? 'Quelques étapes pour confirmer votre réservation.' }}</p>
    </div>

    <div class="paiement-carte">

        <div class="paiement-montant">
            <span>Montant total à payer</span>

            <strong>
                {{ number_format($paiement->montant, 2, ',', ' ') }} MAD
            </strong>
        </div>

        <h2 class="paiement-section-titre">
            Informations de paiement
        </h2>

        <div id="carte-paiement"></div>

        <div
            id="erreur-paiement"
            class="alerte alerte-erreur"
            style="display:none"
        ></div>

        <button
            id="btn-payer"
            class="paiement-bouton"
            type="button"
        >
            Payer maintenant
        </button>

        <p class="paiement-securite">
            Paiement traité par YouCanPay.
        </p>

    </div>

</div>

@endsection

@push('scripts')

<script src="https://youcanpay.com/js/ycpay.js"></script>

<script>
    const ycPay = new YCPay(@json(config('services.youcanpay.public_key')), {
        formContainer: '#carte-paiement',
        locale: 'fr',
        isSandbox: @json((bool) config('services.youcanpay.sandbox')),
    });

    ycPay.renderCreditCardForm();

    document.getElementById('btn-payer').addEventListener('click', function () {
        this.disabled = true;

        ycPay.pay(@json($jeton))
            .then(function (reponse) {
                const id = reponse && reponse.response
                    ? reponse.response.transaction_id
                    : null;

                if (!id) {
                    const zone = document.getElementById('erreur-paiement');

                    zone.style.display = 'block';
                    zone.textContent = (reponse && reponse.errorMessage)
                        || 'Paiement non confirmé, réessayez.';

                    document.getElementById('btn-payer').disabled = false;
                    return;
                }

                window.location = @json($urlRetour ?? route('paiement.retour', $paiement))
                    + '?transaction_id=' + encodeURIComponent(id);
            })
            .catch(function (erreur) {
                const zone = document.getElementById('erreur-paiement');

                zone.style.display = 'block';
                zone.textContent = erreur;

                document.getElementById('btn-payer').disabled = false;
            });
    });
</script>

@endpush