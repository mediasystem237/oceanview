@php
    $roles = config('roles.roles');
    $yes = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="w-4 h-4 text-success mx-auto" role="img" aria-label="Autorisé"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>';
    $no = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 text-base-content/30 mx-auto" role="img" aria-label="Non autorisé"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>';
@endphp

<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="table table-sm">
        <thead>
            <tr>
                <th>Permission</th>
                @foreach($roles as $role)
                    <th class="text-center w-32"><span class="badge {{ $role['badge'] }}">{{ $role['label'] }}</span></th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach(config('roles.capabilities') as $group => $capabilities)
                <tr class="bg-base-200">
                    <th colspan="{{ count($roles) + 1 }}" class="text-xs uppercase tracking-wider text-base-content/60">{{ $group }}</th>
                </tr>
                @foreach($capabilities as $label => $allowed)
                    <tr>
                        <td>{{ $label }}</td>
                        @foreach($allowed as $isAllowed)
                            <td class="text-center">{!! $isAllowed ? $yes : $no !!}</td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
</div>
