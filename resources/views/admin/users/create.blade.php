<x-app-layout>
    <x-slot name="header">
        <div class="breadcrumbs text-sm py-0 mb-2">
            <ul>
                <li><a href="{{ route('admin.users.index') }}">Équipe</a></li>
                <li>Inviter</li>
            </ul>
        </div>
        <h2 class="font-semibold text-xl text-base-content">Inviter un utilisateur</h2>
        <p class="text-sm text-base-content/60">Un lien d'activation valable {{ \App\Models\User::INVITATION_DAYS }} jours sera généré.</p>
    </x-slot>

    <form method="POST" action="{{ route('admin.users.store') }}" class="max-w-4xl">
        @include('admin.users._form')
    </form>
</x-app-layout>
