@extends('layouts.admin')

@section('titre', 'Catégories')

@section('contenu')
    <style>
        .tableau-ligne.ligne-categorie { grid-template-columns: 3fr 1fr 1fr; }
        .ligne-categorie .edition, .ajout-categorie { display: flex; gap: .6rem; }
        .ligne-categorie input, .ajout-categorie input {
            flex: 1; padding: .55rem .7rem; border: 1px solid var(--bordure); border-radius: 8px; font: inherit;
        }
    </style>

    <div class="ep-titre">
        <div>
            <p class="ep-date">Administration</p>
            <h1>Catégories d'objets</h1>
            <p class="ep-sous-titre">{{ $categories->count() }} catégorie(s)</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.categories.store') }}" class="panneau ajout-categorie">
        @csrf
        <input type="text" name="nom" placeholder="Nom de la nouvelle catégorie" maxlength="60" required>
        <button type="submit" class="btn">+ Ajouter</button>
    </form>

    <div class="tableau">
        <div class="tableau-ligne tableau-entete ligne-categorie">
            <span>NOM</span><span>ANNONCES</span><span>ACTIONS</span>
        </div>

        @forelse ($categories as $categorie)
            <div class="tableau-ligne ligne-categorie">
                <form method="POST" action="{{ route('admin.categories.update', $categorie) }}" class="edition">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="nom" value="{{ $categorie->nom }}" maxlength="60" required>
                    <button type="submit" class="btn btn-contour">Enregistrer</button>
                </form>
                <span>{{ $categorie->annonces_count }} annonce(s)</span>
                <form method="POST" action="{{ route('admin.categories.destroy', $categorie) }}"
                      class="form-suppression" data-nom="{{ $categorie->nom }}"
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Supprimer</button>
                </form>
            </div>
        @empty
            <p class="aucun-resultat">Aucune catégorie.</p>
        @endforelse
    </div>
@endsection
@push('scripts')
<style>
    #confirmation { border: 0; border-radius: 14px; padding: 1.5rem; max-width: 380px; }
    #confirmation::backdrop { background: rgba(0, 0, 0, .45); }
    #confirmation div { display: flex; justify-content: flex-end; gap: .6rem; }
</style>

<dialog id="confirmation">
    <h2>Supprimer la catégorie ?</h2>
    <p id="confirmation-texte"></p>
    <div>
        <button type="button" class="btn btn-contour" id="annuler">Annuler</button>
        <button type="button" class="btn btn-danger" id="confirmer">Supprimer</button>
    </div>
</dialog>

<script>
    const fenetre = document.getElementById('confirmation');
    let formulaireChoisi;

    document.querySelectorAll('.form-suppression').forEach((formulaire) => {
        formulaire.addEventListener('submit', (evenement) => {
            evenement.preventDefault();
            formulaireChoisi = formulaire;
            document.getElementById('confirmation-texte').textContent =
                '« ' + formulaire.dataset.nom + ' » sera supprimée.';
            fenetre.showModal();
        });
    });

    document.getElementById('annuler').addEventListener('click', () => fenetre.close());
    document.getElementById('confirmer').addEventListener('click', () => formulaireChoisi.submit());
</script>
@endpush