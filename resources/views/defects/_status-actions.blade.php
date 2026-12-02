{{-- Statuswechsel einer Defektmeldung (nur Prüftechnik/Admin) --}}
@can('update', $report)
    <div class="flex flex-wrap gap-2">
        @foreach (App\Enums\DefectStatus::cases() as $target)
            @continue($target === $report->status)
            <form method="POST" action="{{ route('defects.update-status', $report) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ $target->value }}">
                <x-action-button :variant="match ($target) {
                    App\Enums\DefectStatus::Erledigt => 'success',
                    App\Enums\DefectStatus::InBearbeitung => 'primary',
                    default => 'secondary',
                }">
                    {{ match ($target) {
                        App\Enums\DefectStatus::Erledigt => 'Erledigt',
                        App\Enums\DefectStatus::InBearbeitung => 'In Bearbeitung',
                        App\Enums\DefectStatus::Offen => 'Wieder öffnen',
                    } }}
                </x-action-button>
            </form>
        @endforeach
    </div>
@endcan
