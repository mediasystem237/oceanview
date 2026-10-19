<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-base-content">Calendrier — {{ $unit->name }}</h2>
    </x-slot>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                <h3 class="card-title text-base mb-2">Réservations confirmées</h3>

                @if($confirmedBookings->isEmpty())
                    <p class="text-sm text-base-content/70">Aucune réservation confirmée.</p>
                @else
                    <ul class="space-y-2">
                        @foreach($confirmedBookings as $booking)
                            <li class="flex items-center justify-between text-sm border-b border-base-200 pb-2">
                                <span>{{ $booking->check_in->format('d/m/Y') }} — {{ $booking->check_out->format('d/m/Y') }}</span>
                                <span class="text-base-content/70">{{ $booking->name }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                <h3 class="card-title text-base mb-2">Dates bloquées manuellement</h3>

                @if($blockedDates->isEmpty())
                    <p class="text-sm text-base-content/70 mb-4">Aucun blocage.</p>
                @else
                    <ul class="space-y-2 mb-4">
                        @foreach($blockedDates as $blockedDate)
                            <li class="flex items-center justify-between text-sm border-b border-base-200 pb-2">
                                <span>
                                    {{ $blockedDate->start_date->format('d/m/Y') }} — {{ $blockedDate->end_date->format('d/m/Y') }}
                                    @if($blockedDate->reason)
                                        <span class="text-base-content/60">({{ $blockedDate->reason }})</span>
                                    @endif
                                </span>
                                <form method="POST" action="{{ route('admin.units.blocked-dates.destroy', [$unit, $blockedDate]) }}">
                                    @csrf
                                    @method('delete')
                                    <button type="submit" class="btn btn-xs btn-error btn-outline">Retirer</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($errors->any())
                    <div class="alert alert-error mb-4 text-sm">
                        <ul class="list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.units.blocked-dates.store', $unit) }}" class="space-y-2">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-4">
                        <fieldset class="fieldset">
                            <x-input-label for="start_date" value="Du" />
                            <x-text-input id="start_date" type="date" name="start_date" required />
                        </fieldset>
                        <fieldset class="fieldset">
                            <x-input-label for="end_date" value="Au" />
                            <x-text-input id="end_date" type="date" name="end_date" required />
                        </fieldset>
                    </div>
                    <fieldset class="fieldset">
                        <x-input-label for="reason" value="Raison (optionnel)" />
                        <x-text-input id="reason" type="text" name="reason" placeholder="Maintenance, réservé hors-site…" />
                    </fieldset>
                    <button type="submit" class="btn btn-primary">Bloquer cette période</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
