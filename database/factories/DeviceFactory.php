<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Device;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    /**
     * Realistische Geräte: [Kategorie, Hersteller, Modell, Bezeichnung].
     */
    public const TEMPLATES = [
        ['Messgeräte', 'Fluke', '117', 'Digitalmultimeter'],
        ['Messgeräte', 'Fluke', '376 FC', 'Stromzange'],
        ['Messgeräte', 'Benning', 'MM 12', 'Digitalmultimeter'],
        ['Messgeräte', 'Benning', 'Duspol digital', 'Spannungsprüfer'],
        ['Messgeräte', 'Fluke', 'TiS20+', 'Wärmebildkamera'],
        ['Messgeräte', 'Bosch', 'GLM 50-27 C', 'Laser-Entfernungsmesser'],
        ['Akkuwerkzeuge', 'Makita', 'DDF485', 'Akku-Bohrschrauber 18 V'],
        ['Akkuwerkzeuge', 'Hilti', 'SF 6H-22', 'Akku-Bohrschrauber 22 V'],
        ['Akkuwerkzeuge', 'Makita', 'DHR243', 'Akku-Bohrhammer 18 V'],
        ['Akkuwerkzeuge', 'Hilti', 'TE 6-A22', 'Akku-Bohrhammer 22 V'],
        ['Akkuwerkzeuge', 'Milwaukee', 'M18 FPD2', 'Akku-Schlagbohrschrauber'],
        ['Akkuwerkzeuge', 'Makita', 'DGA504', 'Akku-Winkelschleifer 125 mm'],
        ['Elektrowerkzeuge', 'Hilti', 'TE 30-AVR', 'Kombihammer'],
        ['Elektrowerkzeuge', 'Bosch', 'GBH 2-28 F', 'Bohrhammer'],
        ['Elektrowerkzeuge', 'Makita', 'SG1251J', 'Mauernutfräse'],
        ['Elektrowerkzeuge', 'Hilti', 'DCH 150-SL', 'Schlitzgerät'],
        ['Elektrowerkzeuge', 'Metabo', 'WEV 15-125', 'Winkelschleifer'],
        ['Leitern und Gerüste', 'Hymer', '6012/10', 'Stufenstehleiter 5 Stufen'],
        ['Leitern und Gerüste', 'Zarges', 'Skymaster', 'Stehleiter 8 Stufen'],
        ['Leitern und Gerüste', 'Hailo', 'ProfiStep multi', 'Mehrzweckleiter'],
        ['Leitern und Gerüste', 'Krause', 'ClimTec', 'Fahrgerüst'],
        ['Prüfgeräte', 'Benning', 'IT 130', 'Installationstester'],
        ['Prüfgeräte', 'Fluke', '1664 FC', 'Installationstester'],
        ['Prüfgeräte', 'Gossen Metrawatt', 'Secutest Pro', 'Gerätetester DGUV V3'],
        ['Prüfgeräte', 'Benning', 'ST 760', 'Gerätetester DGUV V3'],
        ['Prüfgeräte', 'Chauvin Arnoux', 'C.A 6116N', 'Installationstester'],
        ['Kabel und Zubehör', 'Brennenstuhl', 'Garant IP44 25 m', 'Kabeltrommel'],
        ['Kabel und Zubehör', 'Mennekes', 'CEE 32A', 'Baustromverteiler'],
        ['Kabel und Zubehör', 'Katimex', 'Cablejet 30 m', 'Kabeleinziehgerät'],
        ['Kabel und Zubehör', 'Brennenstuhl', 'Professional LED', 'Akku-Baustrahler'],
    ];

    public function definition(): array
    {
        [$category, $manufacturer, $model, $name] = fake()->randomElement(self::TEMPLATES);

        return $this->fromTemplate($category, $manufacturer, $model, $name);
    }

    /**
     * Gerät mit festem Template (Index in TEMPLATES).
     */
    public function template(int $index): static
    {
        return $this->state(fn () => $this->fromTemplate(...self::TEMPLATES[$index]));
    }

    /**
     * Prüfpflichtiges Gerät mit gegebenem Fälligkeitsdatum.
     */
    public function requiresInspection(?\DateTimeInterface $due = null, int $intervalMonths = 12): static
    {
        return $this->state(fn () => [
            'requires_inspection' => true,
            'inspection_interval_months' => $intervalMonths,
            'next_inspection_due' => $due ?? now()->addMonths(fake()->numberBetween(1, $intervalMonths)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function fromTemplate(string $category, string $manufacturer, string $model, string $name): array
    {
        return [
            'inventory_number' => fake()->unique()->numerify('ET-####'),
            'name' => "{$manufacturer} {$model} {$name}",
            'category_id' => fn () => Category::firstOrCreate(['name' => $category])->id,
            'manufacturer' => $manufacturer,
            'model' => $model,
            'serial_number' => strtoupper(fake()->bothify('??#######')),
            'storage_location' => fake()->randomElement(['Lager A', 'Lager B', 'Werkstatt']).
                ' / Regal '.fake()->numberBetween(1, 12),
            'requires_inspection' => false,
            'inspection_interval_months' => null,
            'next_inspection_due' => null,
            'notes' => null,
            'qr_token' => (string) Str::uuid(),
        ];
    }
}
