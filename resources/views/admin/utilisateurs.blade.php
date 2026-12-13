@extends('layouts.admin')

@section('titre', 'Utilisateurs')

@section('contenu')
    @php $colonnes = 'grid-template-columns: minmax(0, 1.5fr) minmax(0, 2.6fr) minmax(0, .9fr) minmax(0, .8fr) minmax(0, 1.3fr);'; @endphp

    <div class="ep-titre">
        <div>
            <p class="ep-date">Administration</p>
            <h1>Gestion des utilisateurs</h1>
            <p class="ep-sous-titre" id="total">{{ $utilisateurs->total() }} résultat(s)</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.utilisateurs.index') }}" class="panneau" id="filtres-utilisateurs">
        <div class="champ">
            <label for="q">Rechercher</label>
            <input type="text" id="q" name="q" value="{{ $recherche }}" placeholder="Nom, prénom ou email" autocomplete="off">
        </div>
        <div class="champ">
            <label for="statut">Statut</label>
            <select id="statut" name="statut">
                <option value="">Tous les statuts</option>
                <option value="actif" @selected($statut === 'actif')>Actif</option>
                <option value="suspendu" @selected($statut === 'suspendu')>Suspendu</option>
            </select>
        </div>
        <noscript><button type="submit" class="btn">Filtrer</button></noscript>
    </form>

    <div id="resultats">
        <div class="tableau">
            <div class="tableau-ligne tableau-entete" style="{{ $colonnes }}">
                <span>NOM</span><span>EMAIL</span><span>RÔLE</span>
                <span>STATUT</span><span>ACTIVITÉ</span>
            </div>

            @forelse ($utilisateurs as $utilisateur)
                <div class="tableau-ligne" style="{{ $colonnes }}">
                    <div class="admin-personne">
                        <span class="avatar">{{ mb_strtoupper(mb_substr($utilisateur->prenom, 0, 1) . mb_substr($utilisateur->nom, 0, 1)) }}</span>
                        <strong>{{ $utilisateur->prenom }} {{ $utilisateur->nom }}</strong>
                    </div>
                    <span>{{ $utilisateur->email }}</span>
                    <span>{{ $utilisateur->est_admin ? 'Admin' : ($utilisateur->est_partenaire ? 'Partenaire' : 'Client') }}</span>
                    <span>
                        <span class="badge-statut {{ $utilisateur->statut === 'actif' ? 'badge-ok' : 'badge-ko' }}">
                            {{ ucfirst($utilisateur->statut) }}
                        </span>
                    </span>
                    <span>{{ $utilisateur->reservations_count }} réserv. / {{ $utilisateur->annonces_count }} ann.</span>
                </div>
            @empty
                <p class="aucun-resultat">Aucun utilisateur trouvé.</p>
            @endforelse
        </div>

        <div class="pagination-zone">{{ $utilisateurs->links('partials.pagination') }}</div>
    </div>
@endsection

@push('scripts')
<script>
    const formulaire = document.getElementById('filtres-utilisateurs');
    let minuteur;
    let numeroDemande = 0;

    async function actualiser() {
        const demande = ++numeroDemande;
        const parametres = new URLSearchParams(new FormData(formulaire));
        const url = formulaire.action + '?' + parametres.toString();

        const reponse = await fetch(url);
        const page = new DOMParser().parseFromString(await reponse.text(), 'text/html');

        if (demande !== numeroDemande) return;

        if (!page.getElementById('resultats')) {
            window.location.href = url;
            return;
        }

        document.getElementById('resultats').innerHTML = page.getElementById('resultats').innerHTML;
        document.getElementById('total').textContent = page.getElementById('total').textContent;
        history.replaceState(null, '', url);
    }

    document.getElementById('q').addEventListener('input', () => {
        clearTimeout(minuteur);
        minuteur = setTimeout(actualiser, 300);
    });

    document.getElementById('statut').addEventListener('change', actualiser);
</script>
@endpush