@props(['title', 'subtitle' => null, 'tasks'])

@php $done = collect($tasks)->where('done', true)->count(); @endphp

<section {{ $attributes->merge(['class' => 'card bg-base-100 border border-base-300 print:break-inside-avoid']) }}>
    <div class="card-body">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="card-title text-base">{{ $title }}</h3>
                @if($subtitle)<p class="text-xs text-base-content/60">{{ $subtitle }}</p>@endif
            </div>
            <span class="badge {{ $done === count($tasks) ? 'badge-success' : 'badge-secondary' }} whitespace-nowrap">{{ $done }} / {{ count($tasks) }}</span>
        </div>
        <progress class="progress {{ $done === count($tasks) ? 'progress-success' : 'progress-primary' }} w-full" value="{{ $done }}" max="{{ count($tasks) }}" aria-label="{{ $title }} : {{ $done }} sur {{ count($tasks) }}"></progress>

        <ul class="divide-y divide-base-200">
            @foreach($tasks as $task)
                <li>
                    <a href="{{ $task['url'] }}" class="flex items-center gap-3 py-2.5 rounded-field hover:bg-base-200">
                        <span class="flex w-6 h-6 shrink-0 items-center justify-center rounded-full border-2 {{ $task['done'] ? 'bg-success border-success text-success-content' : 'border-base-300' }}">
                            @if($task['done'])
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="w-3.5 h-3.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                            @endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium {{ $task['done'] ? 'text-base-content/50 line-through' : '' }}">{{ $task['label'] }}</span>
                            <span class="block text-xs text-base-content/60">{{ $task['detail'] }}</span>
                        </span>
                        <span class="badge badge-ghost badge-sm whitespace-nowrap">{{ $task['when'] }}</span>
                        <span class="sr-only">{{ $task['done'] ? 'Fait' : 'À faire' }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>
