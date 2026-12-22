@php
    $isManager = auth()->user()->isManager();

    $sections = [
        null => [
            ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'label' => 'Tableau de bord', 'icon' => 'home'],
        ],
        'Réservations' => [
            ['route' => 'admin.booking-requests.index', 'pattern' => ['admin.booking-requests.index', 'admin.booking-requests.show', 'admin.booking-requests.edit'], 'label' => 'Réservations', 'icon' => 'inbox', 'badge' => $pendingRequestsCount ?? 0],
            ['route' => 'admin.booking-requests.create', 'pattern' => 'admin.booking-requests.create', 'label' => 'Nouvelle réservation', 'icon' => 'plus'],
            ['route' => 'admin.availability', 'pattern' => 'admin.availability', 'label' => 'Disponibilités', 'icon' => 'calendar'],
            ['route' => 'admin.guests.index', 'pattern' => 'admin.guests.*', 'label' => 'Fichier clients', 'icon' => 'users'],
        ],
        'Rapports' => [
            ['route' => 'admin.reports.index', 'pattern' => 'admin.reports.*', 'label' => $isManager ? 'Rapports & exports' : 'Registre des séjours', 'icon' => 'chart'],
        ],
        'Établissement' => array_values(array_filter([
            ['route' => 'admin.units.index', 'pattern' => 'admin.units.*', 'label' => 'Hébergements', 'icon' => 'building'],
            $isManager ? ['route' => 'admin.rates.index', 'pattern' => 'admin.rates.*', 'label' => 'Tarifs', 'icon' => 'tag'] : null,
            $isManager ? ['route' => 'admin.gallery.index', 'pattern' => 'admin.gallery.*', 'label' => 'Galerie', 'icon' => 'photo'] : null,
            $isManager ? ['route' => 'admin.partners.index', 'pattern' => 'admin.partners.*', 'label' => 'Partenaires', 'icon' => 'star'] : null,
            $isManager ? ['route' => 'admin.settings.edit', 'pattern' => 'admin.settings.*', 'label' => 'Paramètres', 'icon' => 'cog'] : null,
        ])),
        'Équipe' => $isManager ? [
            ['route' => 'admin.users.index', 'pattern' => 'admin.users.*', 'label' => 'Utilisateurs', 'icon' => 'users'],
            ['route' => 'admin.login-events.index', 'pattern' => 'admin.login-events.*', 'label' => 'Journal des connexions', 'icon' => 'shield'],
        ] : [],
        'Compte' => [
            ['route' => 'admin.help', 'pattern' => 'admin.help', 'label' => 'Guide d\'utilisation', 'icon' => 'book'],
            ['route' => 'profile.edit', 'pattern' => 'profile.*', 'label' => 'Mon profil', 'icon' => 'user'],
        ],
    ];

    $icons = [
        'book' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />',
        'photo' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 19.5h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zM14.25 8.25h.008v.008h-.008V8.25z" />',
        'star' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3.5l2.6 5.3 5.9.9-4.25 4.1 1 5.8L12 16.9l-5.25 2.7 1-5.8L3.5 9.7l5.9-.9L12 3.5z" />',
        'home' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />',
        'inbox' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125c0-.621.504-1.125 1.125-1.125h3.026a1.125 1.125 0 011.06.75l.665 1.994a1.125 1.125 0 001.06.75h3.218a1.125 1.125 0 001.06-.75l.665-1.994a1.125 1.125 0 011.06-.75h3.026c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-4.875zM3.375 13.125L5.25 5.25a1.125 1.125 0 011.09-.84h11.32c.513 0 .96.352 1.09.84l1.875 7.875" />',
        'calendar' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-9-6h.008v.008H12v-.008zM12 15h.008v.008H12V15zm0 2.25h.008v.008H12v-.008zM9.75 15h.008v.008H9.75V15zm0 2.25h.008v.008H9.75v-.008zM7.5 15h.008v.008H7.5V15zm0 2.25h.008v.008H7.5v-.008zm6.75-4.5h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V15zm0 2.25h.008v.008h-.008v-.008zm2.25-4.5h.008v.008H16.5v-.008zm0 2.25h.008v.008H16.5V15z" />',
        'building' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />',
        'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0112.75 0zM15.75 8.25a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />',
        'cog' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.559.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.894.149c-.424.07-.764.383-.929.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.398.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.272-.806.108-1.204-.165-.397-.506-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />',
        'tag' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" /><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />',
        'plus' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'chart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />',
        'shield' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />',
        'user' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />',
    ];
@endphp

<nav class="flex flex-col h-full" aria-label="Navigation administration">
    <div class="flex-1 overflow-y-auto py-4">
        @foreach($sections as $title => $links)
            @continue(empty($links))

            <ul class="menu w-full px-3 py-1 gap-0.5">
                @if($title)
                    <li class="menu-title text-[11px] uppercase tracking-wider text-neutral-content/60 pt-3">{{ $title }}</li>
                @endif

                @foreach($links as $link)
                    @php $active = request()->routeIs(...(array) $link['pattern']); @endphp
                    <li>
                        <a href="{{ route($link['route']) }}"
                           @if($active) aria-current="page" @endif
                           class="border-l-4 rounded-l-none hover:bg-white/10 {{ $active ? 'border-secondary bg-white/10 text-neutral-content font-semibold' : 'border-transparent text-neutral-content/80' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-5 h-5 shrink-0">{!! $icons[$link['icon']] !!}</svg>
                            <span class="flex-1">{{ $link['label'] }}</span>
                            @if(! empty($link['badge']))
                                <span class="badge badge-accent badge-sm">{{ $link['badge'] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </div>

    <div class="border-t border-white/10 p-4 text-xs text-neutral-content/70">
        <div class="font-medium text-neutral-content truncate">{{ config('hotel.name') }}</div>
        <div>Extranet · {{ $isManager ? 'Gérant' : 'Staff' }}</div>
    </div>
</nav>
