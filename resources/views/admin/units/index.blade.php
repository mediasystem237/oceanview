<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-base-content">Hébergements</h2>
            @if(auth()->user()->isManager())
                <a href="{{ route('admin.units.create') }}" class="btn btn-primary btn-sm">Nouvel hébergement</a>
            @endif
        </div>
    </x-slot>

    @if($units->isEmpty())
        <div class="alert">
            <span>Aucun hébergement pour le moment. Commencez par en créer un.</span>
        </div>
    @else
        <div class="overflow-x-auto bg-base-100 border border-base-300 rounded-box">
            <table class="table">
                <thead>
                    <tr>
                        <th></th>
                        <th>Nom</th>
                        <th>Type</th>
                        <th>Capacité</th>
                        <th>Tarif / nuit</th>
                        <th>Statut</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($units as $unit)
                        <tr>
                            <td>
                                <div class="avatar">
                                    <div class="w-12 h-12 rounded">
                                        <img src="{{ $unit->photos->first() ? asset('storage/'.($unit->photos->first()->thumb_path ?? $unit->photos->first()->path)) : asset('images/gallery/gallery-02.jpg') }}" alt="{{ $unit->name }}">
                                    </div>
                                </div>
                            </td>
                            <td class="font-medium">{{ $unit->name }}</td>
                            <td>{{ $unit->typeLabel() }}</td>
                            <td>{{ $unit->capacity }}</td>
                            <td>{{ $unit->price_per_night ? number_format($unit->price_per_night, 0, ',', ' ').' FCFA' : '—' }}</td>
                            <td>
                                @if($unit->is_active)
                                    <span class="badge badge-success">Actif</span>
                                @else
                                    <span class="badge badge-ghost">Inactif</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.units.calendar', $unit) }}" class="btn btn-xs btn-outline">Calendrier</a>
                                    @if(auth()->user()->isManager())
                                        <a href="{{ route('admin.units.edit', $unit) }}" class="btn btn-xs btn-outline">Modifier</a>
                                        <form method="POST" action="{{ route('admin.units.destroy', $unit) }}" onsubmit="return confirm('Supprimer cet hébergement ?');">
                                            @csrf
                                            @method('delete')
                                            <button type="submit" class="btn btn-xs btn-error btn-outline">Supprimer</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-app-layout>
