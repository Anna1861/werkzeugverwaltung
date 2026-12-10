<ul class="space-y-0.5">
    @foreach ($nav as $item)
        @php
            $active = request()->routeIs($item['active']);
        @endphp
        <li>
            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                @class([
                    'relative flex min-h-10 items-center gap-3 rounded-control px-3 text-body font-medium transition-colors',
                    'bg-navy-hover text-white hover:text-white before:absolute before:inset-y-2 before:left-0 before:w-0.5 before:rounded-full before:bg-primary' => $active,
                    'text-navy-text hover:bg-navy-hover hover:text-white' => ! $active,
                ])>
                <x-icon :name="$item['icon']" size="18" />
                <span class="flex-1">{{ $item['label'] }}</span>
                @if (! empty($item['count']))
                    <span class="rounded-full bg-primary px-2 py-0.5 text-[11px] font-semibold tabular-nums text-white">
                        {{ $item['count'] }}<span class="sr-only"> offen</span>
                    </span>
                @endif
            </a>
        </li>
    @endforeach
</ul>
