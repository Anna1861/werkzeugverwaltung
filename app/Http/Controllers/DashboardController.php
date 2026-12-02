<?php

namespace App\Http\Controllers;

use App\Enums\DefectStatus;
use App\Enums\DeviceStatus;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\DefectReport;
use App\Models\Device;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('dashboard', [
            'mine' => $user->hasRole(UserRole::Monteur) ? $this->monteurData($user) : null,
            'warehouse' => $user->hasRole(UserRole::Lager, UserRole::Admin) ? $this->warehouseData() : null,
            'stats' => $user->hasRole(UserRole::Pruefer, UserRole::Admin) ? $this->statsData() : null,
        ]);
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
        ];
    }

    /**
     * @return array<string, int>
     */
    private function warehouseData(): array
    {
        return [
            'requested' => Loan::where('status', LoanStatus::Angefragt)->count(),
            'returnRequested' => Loan::where('status', LoanStatus::Ausgegeben)->whereNotNull('return_requested_at')->count(),
            'issued' => Loan::where('status', LoanStatus::Ausgegeben)->count(),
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

        $defectCounts = DefectReport::query()
            ->whereIn('status', DefectStatus::unresolved())
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'byStatus' => collect(DeviceStatus::cases())
                ->map(fn (DeviceStatus $status) => ['status' => $status, 'count' => (int) ($statusCounts[$status->value] ?? 0)]),
            'defects' => collect(DefectStatus::unresolved())
                ->map(fn (DefectStatus $status) => ['status' => $status, 'count' => (int) ($defectCounts[$status->value] ?? 0)]),
            'inspectionsOverdue' => Device::inspectionWindow('ueberfaellig')->count(),
            'inspectionsSoon' => Device::inspectionWindow('bald')->count(),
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
}
