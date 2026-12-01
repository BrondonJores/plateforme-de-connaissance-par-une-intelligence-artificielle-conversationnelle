<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $tags = [
            'Transition énergétique',
            'Hydrogène vert',
            'Eau',
            'Industrie',
            'Emploi des jeunes',
            'Investissement',
            'Compétences',
            'Éducation supérieure',
            'Villes intermédiaires',
            'Participation citoyenne',
            'Finances publiques',
            'Innovation publique',
            'IA générative',
            'Souveraineté numérique',
            'Ports',
            'Logistique',
            'Méditerranée',
            'Sécurité alimentaire',
            'Agriculture résiliente',
            'Climat',
            'Santé publique',
            'Protection sociale',
            'Entrepreneuriat',
            'Jeunesse',
        ];

        foreach ($tags as $name) {
            Tag::updateOrCreate(['name' => $name], []);
        }
    }
}
