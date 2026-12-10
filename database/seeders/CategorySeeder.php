<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public const NAMES = [
        'Messgeräte',
        'Akkuwerkzeuge',
        'Elektrowerkzeuge',
        'Leitern und Gerüste',
        'Prüfgeräte',
        'Kabel und Zubehör',
    ];

    public function run(): void
    {
        foreach (self::NAMES as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
