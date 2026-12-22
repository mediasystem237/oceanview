<x-app-layout>
    @php
        $kinds = [
            'booking' => ['class' => 'bg-primary/10 text-primary', 'path' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5'],
            'warning' => ['class' => 'bg-warning/15 text-warning', 'path' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z'],
            'cancelled' => ['class' => 'bg-error/10 text-error', 'path' => 'M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            'security' => ['class' => 'bg-error/10 text-error', 'path' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z'],
        ];
        $tasks = \App\Http\Controllers\Admin\NotificationController::todayTasks();
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-semibold text-2xl text-base-content">Notifications</h2>
                <p class="text-sm text-base-content/60 mt-0.5">Nouvelles demandes, annulations en ligne et alertes de sécurité.</p>
            </div>
            <div class="flex gap-2">
                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline">Tout marquer comme lu</button>
                </form>
                @if($notifications->total())
                    <form method="POST" action="{{ route('admin.notifications.destroy-all') }}" data-confirm="Effacer toutes vos notifications ?">
                        @csrf
                        @method('delete')
                        <button type="submit" class="btn btn-sm btn-outline btn-error">Tout effacer</button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    @if($tasks)
        <div class="card bg-base-100 border border-base-300 mb-6">
            <div class="card-body py-4">
                <h3 class="font-semibold text-sm">À faire aujourd'hui</h3>
                <ul class="mt-1 space-y-1 text-sm">
                    @foreach($tasks as $task)
                        <li><a href="{{ $task['url'] }}" class="link link-hover">{{ $task['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="card bg-base-100 border border-base-300">
        @if($notifications->isEmpty())
            <div class="card-body text-center text-sm text-base-content/60 py-12">Aucune notification pour le moment.</div>
        @else
            <ul class="divide-y divide-base-200">
                @foreach($notifications as $notification)
                    @php $kind = $kinds[$notification->data['kind'] ?? 'booking'] ?? $kinds['booking']; @endphp
                    <li class="flex items-center {{ $notification->read_at ? '' : 'bg-secondary/5' }}">
                        <a href="{{ route('admin.notifications.open', $notification->id) }}" class="flex flex-1 min-w-0 items-start gap-3 px-5 py-3 hover:bg-base-200/50">
                            <span class="mt-0.5 w-9 h-9 shrink-0 rounded-full flex items-center justify-center {{ $kind['class'] }}">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $kind['path'] }}" /></svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm {{ $notification->read_at ? '' : 'font-semibold' }}">{{ $notification->data['title'] ?? '' }}</span>
                                <span class="block text-xs text-base-content/60">{{ $notification->data['body'] ?? '' }}</span>
                            </span>
                            <span class="text-xs text-base-content/50 whitespace-nowrap">{{ $notification->created_at->locale('fr')->diffForHumans() }}</span>
                            @unless($notification->read_at)<span class="status status-accent mt-2" aria-label="Non lue"></span>@endunless
                        </a>
                        <span class="flex shrink-0 pr-3">
                            @unless($notification->read_at)
                                <form method="POST" action="{{ route('admin.notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-ghost btn-square btn-sm" aria-label="Marquer comme lue" title="Marquer comme lue"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-4 h-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg></button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('admin.notifications.destroy', $notification->id) }}">
                                @csrf
                                @method('delete')
                                <button type="submit" class="btn btn-ghost btn-square btn-sm text-error" aria-label="Effacer la notification" title="Effacer"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-4 h-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg></button>
                            </form>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
</x-app-layout>
