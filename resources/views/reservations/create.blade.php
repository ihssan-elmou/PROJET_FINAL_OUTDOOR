@push('scripts')
<script>
    const f = document.getElementById('form-reservation');
    const prix = parseFloat(f.dataset.prix), frais = parseFloat(f.dataset.frais);
    const debut = f.date_debut, fin = f.date_fin;
    const adresse = document.getElementById('bloc-adresse');
    const detail = document.getElementById('detail-prix');
    const total = document.getElementById('total-prix');
    const bouton = f.querySelector('button[type=submit]');

    function maj() {
        const livraison = f.querySelector('[name=mode_recuperation]:checked')?.value === 'livraison';
        adresse.hidden = !livraison;

        const ligne = document.getElementById('ligne-livraison');
        ligne.hidden = !livraison;
        ligne.textContent = 'Livraison : ' + frais + ' MAD';

        if (debut.value) fin.min = debut.value;

        detail.style.color = '';
        detail.style.fontWeight = '';
        bouton.disabled = false;

        if (!debut.value || !fin.value) {
            detail.textContent = 'Choisissez vos dates';
            total.textContent = '—';
            return;
        }

        if (fin.value < debut.value) {
            detail.textContent = 'Dates invalides : la date de retour ne peut pas être avant la date de retrait.';
            detail.style.color = '#c0392b';
            detail.style.fontWeight = '600';
            total.textContent = '—';
            bouton.disabled = true;
            return;
        }

        const jours = Math.round((new Date(fin.value) - new Date(debut.value)) / 86400000) + 1;
        detail.textContent = prix + ' MAD × ' + jours + ' jour(s)';
        total.textContent = (prix * jours + (livraison ? frais : 0)) + ' MAD';
    }

    f.addEventListener('change', maj);
    maj();
</script>
@endpush