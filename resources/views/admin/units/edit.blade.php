<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-base-content">Modifier {{ $unit->name }}</h2>
    </x-slot>

    <form method="POST" action="{{ route('admin.units.update', $unit) }}" enctype="multipart/form-data">
        @include('admin.units._form')
    </form>
</x-app-layout>
