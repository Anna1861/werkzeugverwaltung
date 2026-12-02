@props(['label', 'value', 'max', 'href' => null, 'sublabel' => null])

@php($percent = $max > 0 ? max(2, round($value / $max * 100)) : 0)

<li>
    <a @if ($href) href="{{ $href }}" @endif class="group block">
        <div class="flex items-baseline justify-between gap-3 text-sm">
            <span class="truncate text-gray-800 group-hover:underline">
                {{ $label }}
                @if ($sublabel) <span class="font-mono text-xs text-gray-500">{{ $sublabel }}</span> @endif
            </span>
            <span class="tabular-nums font-medium text-gray-900">{{ $value }}</span>
        </div>
        <div class="mt-1 h-2.5 w-full rounded-full bg-gray-100" role="presentation">
            <div class="h-2.5 rounded-full bg-indigo-500 group-hover:bg-indigo-600" style="width: {{ $percent }}%"></div>
        </div>
    </a>
</li>
