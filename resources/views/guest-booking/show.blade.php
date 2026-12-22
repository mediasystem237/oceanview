<x-public-layout :title="__('Ma réservation').' '.$booking->reference">
    @php
        $locale = app()->getLocale();
        $money = fn ($value) => number_format((float) $value, 0, ',', ' ').' FCFA';
        $due = $booking->amountDue();
        $paid = $booking->amountPaid();
        $balance = $booking->balance();
        $photo = $booking->unit->photos->first();
        $status = $booking->status;
        $closedStatuses = ['cancelled', 'refused', 'no_show'];

        $steps = [
            ['key' => 'received', 'label' => __('Demande reçue'), 'done' => true],
            ['key' => 'confirmed', 'label' => __('Confirmée'), 'done' => in_array($status, ['confirmed', 'checked_in', 'checked_out'], true)],
            ['key' => 'stay', 'label' => __('Séjour'), 'done' => in_array($status, ['checked_in', 'checked_out'], true)],
            ['key' => 'done', 'label' => __('Terminé'), 'done' => $status === 'checked_out'],
        ];
        $statusMessages = [
            'pending' => __('Nous vérifions la disponibilité et revenons vers vous rapidement.'),
            'confirmed' => __('Votre réservation est confirmée. À bientôt à Kribi !'),
            'checked_in' => __('Bon séjour parmi nous !'),
            'checked_out' => __('Merci pour votre séjour, au plaisir de vous revoir.'),
            'cancelled' => __('Cette réservation a été annulée.'),
            'refused' => __('Nous n\'avons pas pu donner suite à cette demande pour ces dates.'),
            'no_show' => __('Cette réservation a été clôturée (non-présentation).'),
        ];
        $whatsappText = rawurlencode(__('Bonjour, au sujet de ma réservation :reference', ['reference' => $booking->reference]));
    @endphp

    <section class="max-w-4xl mx-auto px-6 py-10">
        @if (session('status'))
            <div role="alert" class="alert alert-success mb-6"><span>{{ session('status') }}</span></div>
        @endif
        @if (session('error'))
            <div role="alert" class="alert alert-error mb-6"><span>{{ session('error') }}</span></div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-3 mb-8 fade-up">
            <div>
                <p class="text-sm text-base-content/60">{{ __('Réservation') }} <span class="font-mono font-semibold text-base-content">{{ $booking->reference }}</span></p>
                <h1 class="text-2xl sm:text-3xl font-bold">{{ __('Bonjour :name', ['name' => $booking->name]) }}</h1>
                <p class="text-base-content/70 mt-1">{{ $statusMessages[$status] ?? '' }}</p>
            </div>
        </div>

        @unless(in_array($status, $closedStatuses, true))
            <ul class="steps w-full mb-10" aria-label="{{ __('Étapes de la réservation') }}">
                @foreach($steps as $step)
                    <li class="step {{ $step['done'] ? 'step-primary' : '' }}">{{ $step['label'] }}</li>
                @endforeach
            </ul>
        @endunless

        <div class="grid md:grid-cols-5 gap-6">
            <div class="md:col-span-3 space-y-6">
                <div class="rounded-2xl ring-1 ring-base-300 bg-base-100 overflow-hidden">
                    <div class="flex gap-4 p-4">
                        <img src="{{ $photo ? asset('storage/'.($photo->thumb_path ?? $photo->path)) : asset('images/gallery/gallery-02.jpg') }}" alt="" class="w-28 h-24 object-cover rounded-xl">
                        <div class="min-w-0">
                            <span class="badge badge-secondary badge-soft badge-sm">{{ $booking->unit->typeLabel() }}</span>
                            <p class="font-semibold mt-1">{{ $booking->unit->name }}</p>
                            <p class="text-sm text-base-content/60">{{ __(':count voyageur(s)', ['count' => $booking->guests]) }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 border-t border-base-300">
                        <div class="p-4 border-r border-base-300">
                            <p class="text-[11px] uppercase tracking-wider text-base-content/50">{{ __('Arrivée') }}</p>
                            <p class="font-medium">{{ ucfirst($booking->check_in->locale($locale)->translatedFormat('l j F Y')) }}</p>
                        </div>
                        <div class="p-4">
                            <p class="text-[11px] uppercase tracking-wider text-base-content/50">{{ __('Départ') }}</p>
                            <p class="font-medium">{{ ucfirst($booking->check_out->locale($locale)->translatedFormat('l j F Y')) }}</p>
                        </div>
                    </div>
                </div>

                @if($status === 'confirmed' && ($balance ?? 0) > 0 && config('hotel.payment_instructions'))
                    <div class="rounded-2xl bg-secondary/10 ring-1 ring-secondary/30 p-5">
                        <h2 class="font-semibold mb-2">{{ __('Comment régler') }}</h2>
                        <div class="prose prose-sm max-w-none">{!! config('hotel.payment_instructions') !!}</div>
                        <p class="text-sm mt-3">{{ __('Indiquez votre référence :reference en motif de paiement.', ['reference' => $booking->reference]) }}</p>
                    </div>
                @endif

                @if(config('hotel.cancellation_policy') || config('hotel.house_rules'))
                    <x-booking-policies />
                @endif
            </div>

            <aside class="md:col-span-2 space-y-4">
                <div class="rounded-2xl ring-1 ring-base-300 bg-base-100 p-5 text-sm space-y-2">
                    <h2 class="font-semibold text-base mb-1">{{ __('Montants') }}</h2>
                    @if($due === null)
                        <p class="text-base-content/60">{{ __('Le montant vous sera communiqué à la confirmation.') }}</p>
                    @else
                        @if($booking->discount_amount > 0)
                            <div class="flex justify-between"><span class="text-base-content/60">{{ __('Séjour') }}</span><span>{{ $money($booking->total_amount) }}</span></div>
                            <div class="flex justify-between text-success"><span>{{ __('Remise') }}</span><span>− {{ $money($booking->discount_amount) }}</span></div>
                        @endif
                        @if($booking->extrasTotal() > 0)
                            <div class="flex justify-between"><span class="text-base-content/60">{{ __('Extras (restaurant, bar…)') }}</span><span>+ {{ $money($booking->extrasTotal()) }}</span></div>
                        @endif
                        <div class="flex justify-between font-semibold"><span>{{ __('Total') }}</span><span>{{ $money($due) }}</span></div>
                        @if($booking->deposit_amount > 0 && ! in_array($status, $closedStatuses, true))
                            <div class="flex justify-between"><span class="text-base-content/60">{{ __('Acompte demandé') }}</span><span>{{ $money($booking->deposit_amount) }}</span></div>
                        @endif
                        <div class="flex justify-between"><span class="text-base-content/60">{{ __('Déjà réglé') }}</span><span class="text-success">{{ $money($paid) }}</span></div>
                        @if(! in_array($status, $closedStatuses, true))
                            <div class="flex justify-between font-semibold border-t border-base-300 pt-2"><span>{{ __('Reste à régler') }}</span><span>{{ $money(max(0, $balance)) }}</span></div>
                        @endif
                    @endif
                </div>

                <a href="https://wa.me/{{ config('hotel.whatsapp') }}?text={{ $whatsappText }}" target="_blank" rel="noopener" class="btn btn-accent w-full rounded-full">{{ __('Nous écrire sur WhatsApp') }}</a>

                @if($booking->guestCanCancel())
                    <details class="rounded-2xl ring-1 ring-base-300 bg-base-100 p-4 group">
                        <summary class="cursor-pointer text-sm text-error list-none">{{ __('Annuler ma réservation') }}</summary>
                        <form method="POST" action="{{ \Illuminate\Support\Facades\URL::signedRoute('guest.booking.cancel', ['reference' => $booking->reference]) }}" class="mt-3 space-y-2">
                            @csrf
                            @if($paid > 0)
                                <p class="text-xs text-base-content/70">{{ __('Un remboursement éventuel dépend de nos conditions d\'annulation ; nous vous contacterons.') }}</p>
                            @endif
                            <fieldset class="fieldset py-0">
                                <x-input-label for="reason" :value="__('Motif (facultatif)')" />
                                <x-text-input id="reason" name="reason" type="text" maxlength="200" />
                            </fieldset>
                            <label class="label gap-2 text-base-content whitespace-normal text-sm">
                                <input type="checkbox" name="confirm" value="1" class="checkbox checkbox-sm checkbox-error" required>
                                {{ __('Je confirme vouloir annuler cette réservation.') }}
                            </label>
                            <x-input-error :messages="$errors->get('confirm')" />
                            <button type="submit" class="btn btn-error btn-outline btn-sm w-full">{{ __('Confirmer l\'annulation') }}</button>
                        </form>
                    </details>
                @endif
            </aside>
        </div>

        <x-location-card :title="__('Comment venir')" class="mt-6" />
    </section>
</x-public-layout>
