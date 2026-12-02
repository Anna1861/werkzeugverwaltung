<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Abgeschlossene Ausleihen für die Statistik – über den LoanService,
 * mit zurückgestellter Uhr, damit alle Zeitstempel konsistent sind.
 */
class LoanHistorySeeder extends Seeder
{
    /**
     * Inventarnummer => Anzahl abgeschlossener Ausleihen.
     */
    private const LOANS = [
        'ET-0007' => 5, // Makita Akku-Bohrschrauber
        'ET-0013' => 4, // Hilti Kombihammer
        'ET-0009' => 3, // Makita Akku-Bohrhammer
        'ET-0028' => 2, // Baustromverteiler
        'ET-0002' => 1, // Fluke Stromzange
    ];

    private const SITES = [
        'Baustelle Bad Homburg, Louisenstraße',
        'Baustelle Oberursel, Schulneubau',
        'Baustelle Königstein, Kurbad',
        'Baustelle Friedrichsdorf, Gewerbepark',
        'Kundendienst Usingen',
    ];

    public function run(LoanService $loans): void
    {
        $monteur = User::where('email', 'monteur@elektro-taunus.test')->first();
        $lager = User::where('email', 'lager@elektro-taunus.test')->first();

        if (! $monteur || ! $lager) {
            return;
        }

        // Vor dem Zurückstellen der Uhr festhalten.
        $today = today()->toImmutable();

        try {
            $deviceIndex = 0;
            foreach (self::LOANS as $inventoryNumber => $count) {
                $device = Device::where('inventory_number', $inventoryNumber)->first();

                for ($k = 0; $device && $k < $count; $k++) {
                    $start = Carbon::instance($today->subDays(110 - $k * 20 - $deviceIndex * 3)->setTime(7, 15));

                    Carbon::setTestNow($start);
                    $loan = $loans->request($device, $monteur, self::SITES[($k + $deviceIndex) % count(self::SITES)]);

                    Carbon::setTestNow($start->copy()->addMinutes(20));
                    $loans->approve($loan, $lager);

                    $end = $start->copy()->addDays(2 + ($k + $deviceIndex) % 6)->setTime(15, 30);
                    Carbon::setTestNow($end);
                    $loans->requestReturn($loan, $monteur);

                    Carbon::setTestNow($end->copy()->addMinutes(45));
                    $loans->confirmReturn($loan, $lager, 'Vollständig zurück');
                }

                $deviceIndex++;
            }
        } finally {
            Carbon::setTestNow();
        }
    }
}
