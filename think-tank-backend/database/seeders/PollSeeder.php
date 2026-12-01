<?php

namespace Database\Seeders;

use App\Models\Poll;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class PollSeeder extends Seeder
{
    public function run(): void
    {
        $reference = CarbonImmutable::create(2026, 4, 1, 9, 0, 0, 'Africa/Casablanca');
        $users = User::query()->where('status', 'active')->get()->keyBy('email');

        $polls = [
            [
                'title' => 'Quelle priorité énergétique doit structurer la prochaine année ?',
                'description' => 'Choisissez la priorité qui vous semble la plus décisive pour accélérer la transition énergétique sans fragiliser l’économie réelle. Le vote sert à préparer la prochaine séquence éditoriale et un débat public.',
                'created_by' => 'admin@thinktank.ma',
                'start_date' => $reference->subDays(3),
                'end_date' => $reference->addDays(9),
                'is_active' => true,
                'options' => [
                    'Réseaux et flexibilité',
                    'Hydrogène vert et usages locaux',
                    'Efficacité énergétique dans l’industrie',
                    'Dessalement et sécurité hydrique',
                ],
                'votes' => [
                    'sarah.mansouri@student.ma' => 'Hydrogène vert et usages locaux',
                    'nora.belhadj@thinktank.ma' => 'Réseaux et flexibilité',
                    'karim.za@thinktank.ma' => 'Efficacité énergétique dans l’industrie',
                    'tariq.idrissi@thinktank.ma' => 'Réseaux et flexibilité',
                    'amina.elmoukri@thinktank.ma' => 'Dessalement et sécurité hydrique',
                ],
            ],
            [
                'title' => 'Quel format de publication vous aide le plus à décider ?',
                'description' => 'Retour d’usage sur les formats éditoriaux que vous consultez le plus souvent. L’objectif est d’ajuster la programmation entre formats courts, dossiers plus longs et usages assistés.',
                'created_by' => 'yasmine.el@thinktank.ma',
                'start_date' => $reference->subDays(14),
                'end_date' => $reference->addDays(2),
                'is_active' => true,
                'options' => [
                    'Notes de synthèse courtes',
                    'Rapports détaillés',
                    'Briefs comparatifs',
                    'Formats conversationnels avec assistant',
                ],
                'votes' => [
                    'admin@thinktank.ma' => 'Briefs comparatifs',
                    'mehdi.khalil@student.ma' => 'Rapports détaillés',
                    'leila.benchekroun@student.ma' => 'Notes de synthèse courtes',
                    'omar.tazi@student.ma' => 'Formats conversationnels avec assistant',
                    'meryem.haddadi@thinktank.ma' => 'Notes de synthèse courtes',
                ],
            ],
            [
                'title' => 'Faut-il prioriser les villes intermédiaires dans la prochaine séquence de recherche ?',
                'description' => 'Cette consultation éclaire la programmation éditoriale autour des services urbains, du foncier et des finances locales. Elle aide à arbitrer entre angle urbain général et focale budgétaire.',
                'created_by' => 'ibrahim.saad@thinktank.ma',
                'start_date' => $reference->subDays(21),
                'end_date' => $reference->subDays(4),
                'is_active' => false,
                'options' => [
                    'Oui, c’est un angle prioritaire',
                    'Oui, mais avec un angle finances locales',
                    'Non, priorité à l’emploi et à l’industrie',
                ],
                'votes' => [
                    'ayoub.fassi@thinktank.ma' => 'Oui, mais avec un angle finances locales',
                    'yasmine.el@thinktank.ma' => 'Oui, c’est un angle prioritaire',
                    'karim.za@thinktank.ma' => 'Non, priorité à l’emploi et à l’industrie',
                    'leila.benchekroun@student.ma' => 'Oui, c’est un angle prioritaire',
                ],
            ],
            [
                'title' => 'Quel sujet mérite un prochain débat public à Tanger ?',
                'description' => 'Consultation rapide pour choisir le prochain format public sur l’axe nord-industrie-logistique. Les résultats orienteront le prochain débat ouvert à Tanger.',
                'created_by' => 'tariq.idrissi@thinktank.ma',
                'start_date' => $reference->subDays(1),
                'end_date' => $reference->addDays(12),
                'is_active' => true,
                'options' => [
                    'Ports et hinterland',
                    'Emploi industriel',
                    'Régulation de la donnée logistique',
                    'Compétences techniques',
                ],
                'votes' => [
                    'admin@thinktank.ma' => 'Ports et hinterland',
                    'karim.za@thinktank.ma' => 'Emploi industriel',
                    'tariq.idrissi@thinktank.ma' => 'Ports et hinterland',
                    'sarah.mansouri@student.ma' => 'Compétences techniques',
                ],
            ],
        ];

        foreach ($polls as $data) {
            $poll = Poll::create([
                'title' => $data['title'],
                'description' => $data['description'],
                'created_by' => $users[$data['created_by']]->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_active' => $data['is_active'],
                'created_at' => $data['start_date'],
                'updated_at' => $reference,
            ]);

            $options = [];

            foreach ($data['options'] as $optionText) {
                $options[$optionText] = $poll->options()->create([
                    'option_text' => $optionText,
                    'votes_count' => 0,
                    'created_at' => $data['start_date'],
                    'updated_at' => $reference,
                ]);
            }

            foreach ($data['votes'] as $email => $optionText) {
                $poll->votes()->create([
                    'option_id' => $options[$optionText]->id,
                    'user_id' => $users[$email]->id,
                    'voted_at' => $data['start_date']->addDays(1),
                ]);
            }

            foreach ($options as $option) {
                $option->update([
                    'votes_count' => $option->votes()->count(),
                ]);
            }
        }
    }
}
