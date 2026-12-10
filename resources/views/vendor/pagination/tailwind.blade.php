@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Seitennavigation" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-meta text-ink-secondary">
            Zeige <span class="font-medium tabular-nums text-ink">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            von <span class="font-medium tabular-nums text-ink">{{ $paginator->total() }}</span>
        </p>

        @php
            $item = 'inline-flex h-9 min-w-9 items-center justify-center rounded-control border px-2 text-body tabular-nums';
            $idle = 'border-border bg-surface text-ink hover:bg-page hover:text-ink';
            $disabled = 'border-border bg-surface text-ink-muted';
        @endphp

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $item }} {{ $disabled }}" aria-disabled="true" aria-label="Vorherige Seite"><x-icon name="chevron-left" size="16" /></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $item }} {{ $idle }}" aria-label="Vorherige Seite"><x-icon name="chevron-left" size="16" /></a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="hidden sm:block"><span class="{{ $item }} border-transparent text-ink-muted" aria-disabled="true">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li @class(['hidden sm:block' => $page != $paginator->currentPage()])>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $item }} border-primary bg-primary-soft font-semibold text-primary">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $item }} {{ $idle }}" aria-label="Seite {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $item }} {{ $idle }}" aria-label="Nächste Seite"><x-icon name="chevron-right" size="16" /></a>
                @else
                    <span class="{{ $item }} {{ $disabled }}" aria-disabled="true" aria-label="Nächste Seite"><x-icon name="chevron-right" size="16" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
