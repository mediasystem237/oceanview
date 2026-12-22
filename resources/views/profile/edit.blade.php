<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-base-content">
            Mon profil
        </h2>
    </x-slot>

    <div class="space-y-6 max-w-xl">
        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                @include('profile.partials.notifications')
            </div>
        </div>

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                @include('profile.partials.update-password-form')
            </div>
        </div>
    </div>
</x-app-layout>
