@php
    $isSelf = $user->exists && $user->is(auth()->user());
    $currentRole = old('role', $user->role ?? 'staff');
@endphp

@csrf
@if($user->exists)
    @method('put')
@endif

<div class="card bg-base-100 border border-base-300">
    <div class="card-body space-y-2">
        <div class="grid sm:grid-cols-2 gap-4">
            <fieldset class="fieldset">
                <x-input-label for="name" value="Nom complet" />
                <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autofocus autocomplete="off" />
                <x-input-error :messages="$errors->get('name')" />
            </fieldset>

            <fieldset class="fieldset">
                <x-input-label for="email" value="Email" />
                <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="off" />
                @unless($user->exists)
                    <p class="label whitespace-normal">La personne choisira elle-même son mot de passe via le lien d'invitation.</p>
                @endunless
                <x-input-error :messages="$errors->get('email')" />
            </fieldset>
        </div>

        <fieldset class="fieldset">
            <legend class="fieldset-legend">Rôle</legend>
            @if($isSelf)
                <input type="hidden" name="role" value="{{ $user->role }}">
                <p class="label whitespace-normal">Vous ne pouvez pas modifier votre propre rôle.</p>
            @endif
            <div class="grid md:grid-cols-2 gap-3">
                @foreach(config('roles.roles') as $key => $role)
                    <label class="cursor-pointer rounded-box border-2 p-4 transition-colors has-checked:border-primary has-checked:bg-primary/5 border-base-300 {{ $isSelf ? 'opacity-60 pointer-events-none' : '' }}">
                        <div class="flex items-center gap-2 mb-1">
                            <input type="radio" name="role" value="{{ $key }}" class="radio radio-primary radio-sm" @checked($currentRole === $key) @disabled($isSelf)>
                            <span class="font-semibold">{{ $role['label'] }}</span>
                        </div>
                        <p class="text-sm text-base-content/70">{{ $role['description'] }}</p>
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('role')" />
        </fieldset>

        <details class="collapse collapse-arrow border border-base-300 bg-base-100 mt-2">
            <summary class="collapse-title text-sm font-medium">Voir le détail des permissions par rôle</summary>
            <div class="collapse-content">
                <x-role-permissions />
            </div>
        </details>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="btn btn-primary">{{ $user->exists ? 'Enregistrer' : 'Créer l\'invitation' }}</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Annuler</a>
        </div>
    </div>
</div>
