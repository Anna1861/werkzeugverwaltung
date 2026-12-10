<?php

namespace App\Http\Controllers;

use App\Enums\DefectStatus;
use App\Enums\DeviceStatus;
use App\Enums\InspectionResult;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\DefectReport;
use App\Models\Device;
use App\Models\Inspection;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const ACTIVITY_LIMIT = 8;

    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $isStats = $user->hasRole(UserRole::Pruefer, UserRole::Admin);
        $isWarehouse = $user->hasRole(UserRole::Lager, UserRole::Admin);

        return view('dashboard', [
            'greeting' => $this->greeting($user),
            'mine' => $user->hasRole(UserRole::Monteur) ? $this->monteurData($user) : null,
            'warehouse' => $isWarehouse ? $this->warehouseData() : null,
            'stats' => $isStats ? $this->statsData() : null,
            'activity' => $isStats || $isWarehouse ? $this->activity(loansOnly: ! $isStats) : collect(),
        ]);
    }

    /**
     * @return array{salutation: string, context: string, date: string}
     */
    private function greeting(User $user): array
    {
        $now = now('Europe/Berlin');

        $salutation = match (true) {
            $now->hour < 11 => 'Guten Morgen',
            $now->hour < 18 => 'Guten Tag',
            default => 'Guten Abend',
        };

        return [
            'salutation' => $salutation.', '.strtok($user->name, ' '),
            'context' => match ($user->role) {
                UserRole::Monteur => 'Hier sehen Sie Ihre ausgeliehenen und angefragten Geräte.',
                UserRole::Lager => 'Hier sehen Sie offene Anfragen und gemeldete Rückgaben.',
                UserRole::Pruefer => 'Hier sehen Sie Gerätebestand, Prüffristen und offene Defekte.',
                UserRole::Admin => 'Hier sehen Sie Bestand, Lager, Prüffristen und Defekte im Überblick.',
            },
            'date' => $now->locale('de')->isoFormat('dddd, D. MMMM YYYY'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function monteurData(User $user): array
    {
        return [
            'loans' => $user->loans()
                ->with('device')
                ->whereIn('status', LoanStatus::active())
                ->orderBy('requested_at')
                ->get(),
            'recent' => $user->loans()
                ->with('device')
                ->where('status', LoanStatus::Zurueckgegeben)
                ->latest('returned_at')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function warehouseData(): array
    {
        return [
            'requested' => Loan::where('status', LoanStatus::Angefragt)->count(),
            'returnRequested' => Loan::where('status', LoanStatus::Ausgegeben)->whereNotNull('return_requested_at')->count(),
            'issued' => Loan::where('status', LoanStatus::Ausgegeben)->count(),
            'oldestRequests' => Loan::with(['device', 'user'])
                ->where('status', LoanStatus::Angefragt)
                ->orderBy('requested_at')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function statsData(): array
    {
        $statusCounts = Device::query()
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = collect(DeviceStatus::cases())
            ->map(fn (DeviceStatus $status) => ['status' => $status, 'count' => (int) ($statusCounts[$status->value] ?? 0)]);

        $overdueDevices = Device::inspectionWindow('ueberfaellig')
            ->orderBy('next_inspection_due')
            ->limit(5)
            ->get();

        $openDefects = DefectReport::with('device')
            ->where('status', DefectStatus::Offen)
            ->latest()
            ->latest('id')
            ->limit(5)
            ->get();

        return [
            'byStatus' => $byStatus,
            'total' => $byStatus->sum('count'),
            'openRequests' => Loan::where('status', LoanStatus::Angefragt)->count(),
            'openDefects' => DefectReport::where('status', DefectStatus::Offen)->count(),
            'inspectionsOverdue' => Device::inspectionWindow('ueberfaellig')->count(),
            'inspectionsSoon' => Device::inspectionWindow('bald')->count(),
            'upcoming' => Device::inspectionWindow()
                ->orderBy('next_inspection_due')
                ->orderBy('inventory_number')
                ->limit(5)
                ->get(),
            'notices' => $overdueDevices
                ->map(fn (Device $device) => ['type' => 'inspection', 'device' => $device])
                ->concat($openDefects->map(fn (DefectReport $report) => ['type' => 'defect', 'device' => $report->device, 'report' => $report]))
                ->take(5),
            'byCategory' => Category::withCount('devices')->orderByDesc('devices_count')->orderBy('name')->get(),
            'topLoaned' => Device::query()
                ->withCount(['loans' => fn ($q) => $q->whereNotNull('issued_at')])
                ->orderByDesc('loans_count')
                ->orderBy('inventory_number')
                ->limit(5)
                ->get()
                ->filter(fn (Device $device) => $device->loans_count > 0)
                ->values(),
        ];
    }

    /**
     * Letzte Ereignisse aus Ausleihen, Defektmeldungen und Prüfungen, zeitlich gemischt.
     * Je Quelle werden nur die jüngsten Datensätze geladen (Ausleihen nach letzter Änderung),
     * daher reichen drei Queries plus Eager Loading.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function activity(bool $loansOnly = false): Collection
    {
        $events = Loan::with(['device', 'user'])
            ->orderByRaw('COALESCE(returned_at, issued_at, requested_at) DESC')
            ->limit(self::ACTIVITY_LIMIT)
            ->get()
            ->flatMap(fn (Loan $loan) => array_filter([
                ['at' => $loan->requested_at, 'icon' => 'hand', 'tone' => 'warning', 'action' => 'angefragt', 'device' => $loan->device, 'user' => $loan->user],
                $loan->issued_at ? ['at' => $loan->issued_at, 'icon' => 'package-check', 'tone' => 'primary', 'action' => 'ausgegeben', 'device' => $loan->device, 'user' => $loan->user] : null,
                $loan->returned_at ? ['at' => $loan->returned_at, 'icon' => 'undo', 'tone' => 'success', 'action' => 'zurückgegeben', 'device' => $loan->device, 'user' => $loan->user] : null,
            ]));

        if (! $loansOnly) {
            $events = $events
                ->concat(DefectReport::with(['device', 'reporter'])->latest()->latest('id')->limit(self::ACTIVITY_LIMIT)->get()
                    ->map(fn (DefectReport $report) => ['at' => $report->created_at, 'icon' => 'triangle-alert', 'tone' => 'danger', 'action' => 'als defekt gemeldet', 'device' => $report->device, 'user' => $report->reporter]))
                ->concat(Inspection::with(['device', 'inspector'])->latest()->latest('id')->limit(self::ACTIVITY_LIMIT)->get()
                    ->map(fn (Inspection $inspection) => [
                        'at' => $inspection->created_at,
                        'icon' => 'shield-check',
                        'tone' => $inspection->result === InspectionResult::Bestanden ? 'success' : 'danger',
                        'action' => $inspection->result === InspectionResult::Bestanden ? 'geprüft: bestanden' : 'geprüft: nicht bestanden',
                        'device' => $inspection->device,
                        'user' => $inspection->inspector,
                    ]));
        }

        return $events
            ->sortByDesc(fn (array $event) => $event['at']->getTimestamp())
            ->take(self::ACTIVITY_LIMIT)
            ->values();
    }
}
