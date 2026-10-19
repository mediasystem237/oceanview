@props(['images' => [], 'interval' => 6, 'alt' => ''])

<div
    x-data="{
        current: 0,
        count: {{ count($images) }},
        timer: null,
        start() {
            if (this.count < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            this.stop();
            this.timer = setInterval(() => { if (! document.hidden) this.next() }, {{ (int) $interval * 1000 }});
        },
        stop() { clearInterval(this.timer) },
        next() { this.current = (this.current + 1) % this.count },
        go(index) { this.current = index; this.start() },
    }"
    x-init="start()"
    {{ $attributes->merge(['class' => 'absolute inset-0 overflow-hidden']) }}
>
    @foreach($images as $index => $url)
        <img
            src="{{ $url }}"
            alt="{{ $index === 0 ? $alt : '' }}"
            @if($index === 0) fetchpriority="high" @else loading="lazy" aria-hidden="true" @endif
            class="absolute inset-0 w-full h-full object-cover transition-[opacity,transform] duration-[1500ms] ease-out {{ $index === 0 ? 'opacity-100 scale-100' : 'opacity-0 scale-105' }}"
            :class="current === {{ $index }} ? 'opacity-100 scale-100' : 'opacity-0 scale-105'"
        >
    @endforeach

    <div class="absolute inset-0 bg-gradient-to-t from-neutral/80 via-neutral/30 to-transparent"></div>

    @if(count($images) > 1)
        <div class="absolute bottom-4 right-6 z-20 flex gap-2">
            @foreach($images as $index => $url)
                <button type="button"
                        class="h-2 rounded-full transition-all {{ $index === 0 ? 'w-6 bg-neutral-content' : 'w-2 bg-neutral-content/50' }}"
                        :class="current === {{ $index }} ? 'w-6 bg-neutral-content' : 'w-2 bg-neutral-content/50'"
                        @click="go({{ $index }})"
                        aria-label="{{ __("Afficher l'image :n", ['n' => $index + 1]) }}"></button>
            @endforeach
        </div>
    @endif
</div>
