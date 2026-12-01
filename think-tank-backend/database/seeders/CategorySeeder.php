<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Économie' => 'Analyses macroéconomiques, industrie, emploi et transformation productive.',
            'Politique publique' => 'Réformes, gouvernance, finances publiques et action publique territoriale.',
            'Société' => 'Cohésion sociale, participation citoyenne, inclusion et dynamiques démographiques.',
            'Environnement' => 'Climat, eau, adaptation, biodiversité et résilience territoriale.',
            'Technologie' => 'Transformation numérique, IA, données publiques et innovation.',
            'Éducation' => 'École, formation supérieure, compétences et employabilité.',
            'Mobilités' => 'Logistique, ports, corridors, transports et intégration régionale.',
            'Méditerranée' => 'Relations euro-méditerranéennes, voisinage et coopérations régionales.',
        ];

        foreach ($categories as $name => $description) {
            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => $description,
                ],
            );
        }
    }
}
