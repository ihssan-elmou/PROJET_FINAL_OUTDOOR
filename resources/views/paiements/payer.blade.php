@extends('layouts.app')

@section('contenu')
<div class="conteneur" style="max-width:520px">
    <h1>Payer ma réservation</h1>
    <p>Montant à payer : <strong>{{ number_format($paiement->montant, 2, ',', ' ') }} MAD</strong></p>

    <div id="carte-paiement"></div>
    <div id="erreur-paiement" class="alerte alerte-ko" style="display:none"></div>

    <button id="btn-payer" class="btn btn-primaire" type="button">Payer maintenant</button>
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
                const id = reponse && reponse.response ? reponse.response.transaction_id : null;
                if (!id) {
                    const zone = document.getElementById('erreur-paiement');
                    zone.style.display = 'block';
                    zone.textContent = (reponse && reponse.errorMessage) || 'Paiement non confirmé, réessayez.';
                    document.getElementById('btn-payer').disabled = false;
                    return;
                }
                window.location = @json(route('paiement.retour', $paiement)) + '?transaction_id=' + encodeURIComponent(id);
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