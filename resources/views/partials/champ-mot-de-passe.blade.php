<div class="champ">
    <label for="{{ $id }}">{{ $label }}</label>

    <div class="champ-mdp">
        <input type="password" id="{{ $id }}" name="{{ $name }}"
               autocomplete="{{ $autocomplete ?? 'current-password' }}"
               placeholder="••••••••" required>

        <button type="button" class="oeil" data-oeil="{{ $id }}" aria-label="Afficher le mot de passe">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
    </div>

    @error($name)
        <p class="erreur-champ">{{ $message }}</p>
    @enderror
</div>