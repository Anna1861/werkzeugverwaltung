<x-app-layout>
    <x-slot:title>Übersicht</x-slot:title>

    <x-page-header :title="$greeting['salutation']" :subtitle="$greeting['context']">
        <x-slot:actions>
            <span class="inline-flex items-center gap-2 text-body text-ink-secondary">
                <x-icon name="calendar-check" size="16" class="text-ink-muted" /> {{ $greeting['date'] }}
            </span>
        </x-slot:actions>
    </x-page-header>

    @php
        $toneBg = [
            'success' => 'bg-success', 'primary' => 'bg-primary', 'warning' => 'bg-warning',
            'danger' => 'bg-danger', 'violet' => 'bg-violet', 'neutral' => 'bg-neutral',
        ];
    @endphp

    <div class="space-y-6">
        {{-- Monteur --}}
        @if ($mine)
            <x-panel>
                <form method="GET" action="{{ route('devices.index') }}" role="search" class="flex flex-col gap-3 sm:flex-row">
                    <x-label for="quick-search" value="Gerät suchen" class="sr-only" />
                    <div class="flex-1">
                        <x-input id="quick-search" name="search" type="search" icon="search"
                            placeholder="Gerät suchen: Name, Inventarnummer, Hersteller" />
                    </div>
                    <x-button>Gerät suchen</x-button>
                </form>
            </x-panel>

            <div class="grid gap-6 lg:grid-cols-2">
                <x-panel title="Meine Geräte" icon="briefcase" :count="$mine['loans']->count()" :padded="false">
                    <x-slot:action><a href="{{ route('loans.mine') }}">Alle anzeigen</a></x-slot:action>
                    @if ($mine['loans']->isEmpty())
                        <x-empty-state icon="briefcase" title="Keine aktiven Ausleihen" text="Suchen Sie ein Gerät und fragen Sie die Ausleihe an.">
                            <x-slot:action><x-button :href="route('devices.index')" icon="search">Gerät suchen</x-button></x-slot:action>
                        </x-empty-state>
                    @else
                        <ul class="divide-y divide-divider">
                            @foreach ($mine['loans'] as $loan)
                                <li>
                                    <a href="{{ route('devices.show', $loan->device) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-ink hover:bg-page hover:text-ink">
                                        <span class="min-w-0">
                                            <span class="block text-meta font-semibold tabular-nums text-primary">{{ $loan->device->inventory_number }}</span>
                                            <span class="block truncate">{{ $loan->device->name }}</span>
                                        </span>
                                        @if ($loan->return_requested_at)
                                            <x-status-pill tone="warning" label="Rückgabe gemeldet" />
                                        @else
                                            <x-status-pill :status="$loan->status" />
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>

                <x-panel title="Zuletzt zurückgegeben" icon="history" :padded="false">
                    @if ($mine['recent']->isEmpty())
                        <x-empty-state icon="history" title="Noch keine abgeschlossenen Ausleihen" text="Zurückgegebene Geräte erscheinen hier.">
                            <x-slot:action><x-button variant="secondary" :href="route('devices.index')" icon="search">Gerät suchen</x-button></x-slot:action>
                        </x-empty-state>
                    @else
                        <ul class="divide-y divide-divider">
                            @foreach ($mine['recent'] as $loan)
                                <li>
                                    <a href="{{ route('devices.show', $loan->device) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-ink hover:bg-page hover:text-ink">
                                        <span class="min-w-0">
                                            <span class="block text-meta font-semibold tabular-nums text-primary">{{ $loan->device->inventory_number }}</span>
                                            <span class="block truncate">{{ $loan->device->name }}</span>
                                        </span>
                                        <span class="whitespace-nowrap text-meta tabular-nums text-ink-secondary">{{ $loan->returned_at->format('d.m.Y') }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>
            </div>
        @endif

        {{-- Prüftechnik / Admin --}}
        @if ($stats)
            @php
                $count = fn (App\Enums\DeviceStatus $status) => $stats['byStatus']->firstWhere('status', $status)['count'];
                $canWarehouse = auth()->user()->hasRole(App\Enums\UserRole::Lager, App\Enums\UserRole::Admin);
            @endphp

            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <x-stat-card icon="package" label="Geräte gesamt" :value="$stats['total']" :href="route('devices.index')" />
                <x-stat-card icon="circle-check" tone="success" label="Verfügbar" :value="$count(App\Enums\DeviceStatus::Verfuegbar)"
                    :href="route('devices.index', ['status' => 'verfuegbar'])" />
                <x-stat-card icon="package-check" tone="primary" label="Ausgeliehen" :value="$count(App\Enums\DeviceStatus::Ausgeliehen)"
                    :href="route('devices.index', ['status' => 'ausgeliehen'])" />
                <x-stat-card icon="triangle-alert" tone="danger" label="Defekt" :value="$count(App\Enums\DeviceStatus::Defekt)"
                    :href="route('devices.index', ['status' => 'defekt'])" />
                <x-stat-card icon="inbox" :tone="$stats['openRequests'] > 0 ? 'warning' : 'neutral'" label="Offene Anfragen" :value="$stats['openRequests']"
                    :href="$canWarehouse ? route('warehouse') : null" />
                <x-stat-card icon="circle-alert" :tone="$stats['openDefects'] > 0 ? 'danger' : 'neutral'" label="Offene Defekte" :value="$stats['openDefects']"
                    :href="route('defects.index', ['status' => 'offen'])" />
                <x-stat-card icon="calendar-x" :tone="$stats['inspectionsOverdue'] > 0 ? 'danger' : 'neutral'" label="Prüfungen überfällig"
                    :value="$stats['inspectionsOverdue']" :href="route('inspections.index', ['tab' => 'ueberfaellig'])" />
                <x-stat-card icon="calendar-clock" :tone="$stats['inspectionsSoon'] > 0 ? 'warning' : 'neutral'" label="Prüfungen in 30 Tagen"
                    :value="$stats['inspectionsSoon']" :href="route('inspections.index', ['tab' => 'bald'])" />
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <x-panel title="Gerätestatus" icon="chart" class="lg:col-span-2">
                    @if ($stats['total'] === 0)
                        <p class="text-body text-ink-secondary">Noch keine Geräte erfasst.</p>
                    @else
                        <div class="flex h-3 w-full overflow-hidden rounded-full bg-divider" role="img"
                            aria-label="Gerätestatus: {{ $stats['byStatus']->map(fn ($row) => $row['status']->label().' '.$row['count'])->join(', ') }}">
                            @foreach ($stats['byStatus'] as $row)
                                @if ($row['count'] > 0)
                                    <div class="{{ $toneBg[$row['status']->color()] }} h-full border-r-2 border-surface last:border-r-0"
                                        style="width: {{ $row['count'] / $stats['total'] * 100 }}%"></div>
                                @endif
                            @endforeach
                        </div>
                        <ul class="mt-5 grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-3 xl:grid-cols-5">
                            @foreach ($stats['byStatus'] as $row)
                                <li>
                                    <a href="{{ route('devices.index', ['status' => $row['status']->value]) }}" class="group block text-ink hover:text-ink">
                                        <span class="flex items-center gap-2 text-meta text-ink-secondary group-hover:text-primary">
                                            <span class="h-2 w-2 rounded-full {{ $toneBg[$row['status']->color()] }}" aria-hidden="true"></span>
                                            {{ $row['status']->label() }}
                                        </span>
                                        <span class="mt-0.5 block text-section tabular-nums">{{ $row['count'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>

                <x-panel title="Prüfungen" icon="calendar-check" :padded="false">
                    <x-slot:action><a href="{{ route('inspections.index', ['tab' => 'alle']) }}">Alle anzeigen</a></x-slot:action>
                    @if ($stats['upcoming']->isEmpty())
                        <x-empty-state icon="calendar-check" title="Keine Prüfungen fällig" text="Prüfpflichtige Geräte erscheinen hier." class="!py-8" />
                    @else
                        <ul class="divide-y divide-divider">
                            @foreach ($stats['upcoming'] as $device)
                                <li>
                                    <a href="{{ route('devices.show', $device) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-ink hover:bg-page hover:text-ink">
                                        <span class="min-w-0">
                                            <span class="block text-meta font-semibold tabular-nums text-primary">{{ $device->inventory_number }}</span>
                                            <span class="block truncate">{{ $device->name }}</span>
                                        </span>
                                        <x-due-date :device="$device" class="shrink-0 justify-end text-meta" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>

                @if ($stats['notices']->isNotEmpty())
                    <x-panel title="Hinweise" icon="triangle-alert" :count="$stats['notices']->count()" :padded="false">
                        <ul class="divide-y divide-divider">
                            @foreach ($stats['notices'] as $notice)
                                <li class="flex items-start gap-3 px-5 py-3">
                                    <span @class([
                                        'mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full',
                                        'bg-danger-soft text-danger',
                                    ])>
                                        <x-icon :name="$notice['type'] === 'inspection' ? 'calendar-x' : 'triangle-alert'" size="14" />
                                    </span>
                                    <div class="min-w-0 text-body">
                                        @if ($notice['device']->trashed())
                                            <span class="font-semibold tabular-nums">{{ $notice['device']->inventory_number }}</span>
                                        @else
                                            <a href="{{ route('devices.show', $notice['device']) }}" class="font-semibold tabular-nums">{{ $notice['device']->inventory_number }}</a>
                                        @endif
                                        <span class="text-ink">{{ $notice['device']->name }}</span>
                                        <div class="text-meta text-ink-secondary">
                                            @if ($notice['type'] === 'inspection')
                                                Prüfung seit <span class="tabular-nums">{{ $notice['device']->next_inspection_due->format('d.m.Y') }}</span> überfällig
                                            @else
                                                Defekt gemeldet {{ $notice['report']->created_at->diffForHumans() }}
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </x-panel>
                @endif

                <x-panel title="Letzte Aktivität" icon="history" @class(['lg:col-span-2' => $stats['notices']->isNotEmpty(), 'lg:col-span-3' => $stats['notices']->isEmpty()])>
                    @include('dashboard._activity')
                </x-panel>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <x-panel title="Geräte je Kategorie" icon="tag">
                    @php
                        $maxCategory = $stats['byCategory']->max('devices_count');
                    @endphp
                    <ul class="space-y-3">
                        @foreach ($stats['byCategory'] as $category)
                            <x-bar-row :label="$category->name" :value="$category->devices_count" :max="$maxCategory"
                                :href="route('devices.index', ['category' => $category->id])" />
                        @endforeach
                    </ul>
                </x-panel>

                <x-panel title="Top 5 meistausgeliehene Geräte" icon="chart">
                    @if ($stats['topLoaned']->isEmpty())
                        <x-empty-state icon="chart" class="!py-6" title="Noch keine Ausleihen" text="Die Statistik füllt sich mit den ersten Ausgaben." />
                    @else
                        @php
                            $maxLoans = $stats['topLoaned']->max('loans_count');
                        @endphp
                        <ol class="space-y-3">
                            @foreach ($stats['topLoaned'] as $device)
                                <x-bar-row :label="$device->name" :sublabel="$device->inventory_number"
                                    :value="$device->loans_count" :max="$maxLoans" :href="route('devices.show', $device)" />
                            @endforeach
                        </ol>
                    @endif
                </x-panel>
            </div>
        @endif

        {{-- Lager (beim Admin nur die Anfragenliste, Kennzahlen stehen oben) --}}
        @if ($warehouse)
            @unless ($stats)
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-stat-card icon="inbox" :tone="$warehouse['requested'] > 0 ? 'warning' : 'neutral'" label="Offene Anfragen"
                        :value="$warehouse['requested']" :href="route('warehouse').'#anfragen'" />
                    <x-stat-card icon="undo" :tone="$warehouse['returnRequested'] > 0 ? 'warning' : 'neutral'" label="Rückgabe gemeldet"
                        :value="$warehouse['returnRequested']" :href="route('warehouse').'#ausgeliehen'" />
                    <x-stat-card icon="package-check" label="Ausgeliehen" :value="$warehouse['issued']" :href="route('warehouse').'#ausgeliehen'" />
                </div>
            @endunless

            <div class="grid gap-6 lg:grid-cols-2">
                <x-panel title="Älteste offene Anfragen" icon="inbox" :count="$warehouse['requested']" :padded="false">
                    <x-slot:action><a href="{{ route('warehouse') }}">Zum Lager</a></x-slot:action>
                    @if ($warehouse['oldestRequests']->isEmpty())
                        <x-empty-state icon="inbox" title="Keine offenen Anfragen" text="Neue Ausleihanfragen von Monteuren erscheinen hier." class="!py-8" />
                    @else
                        <ul class="divide-y divide-divider">
                            @foreach ($warehouse['oldestRequests'] as $loan)
                                <li>
                                    <a href="{{ route('warehouse') }}#anfrage-{{ $loan->id }}" class="flex items-center gap-3 px-5 py-3 text-ink hover:bg-page hover:text-ink">
                                        <x-avatar :name="$loan->user->name" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate"><span class="font-semibold tabular-nums text-primary">{{ $loan->device->inventory_number }}</span> {{ $loan->device->name }}</span>
                                            <span class="block truncate text-meta text-ink-secondary">{{ $loan->user->name }}@if ($loan->purpose) · {{ $loan->purpose }}@endif</span>
                                        </span>
                                        <span class="whitespace-nowrap text-meta text-ink-muted">{{ $loan->requested_at->diffForHumans() }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>

                @unless ($stats)
                    <x-panel title="Letzte Aktivität" icon="history">
                        @include('dashboard._activity')
                    </x-panel>
                @endunless
            </div>
        @endif
    </div>
</x-app-layout>
