{{-- Statuswechsel einer Defektmeldung (nur Prüftechnik/Admin) --}}
@can('update', $report)
    <div class="flex flex-wrap gap-2">
        @foreach (App\Enums\DefectStatus::cases() as $target)
            @continue($target === $report->status)
            <form method="POST" action="{{ route('defects.update-status', $report) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ $target->value }}">
                <x-button size="sm" :variant="$target === App\Enums\DefectStatus::Erledigt ? 'primary' : 'secondary'">
                    {{ match ($target) {
                        App\Enums\DefectStatus::Erledigt => 'Erledigen',
                        App\Enums\DefectStatus::InBearbeitung => 'In Bearbeitung nehmen',
                        App\Enums\DefectStatus::Offen => 'Wieder öffnen',
                    } }}
                </x-button>
            </form>
        @endforeach
    </div>
@endcan
