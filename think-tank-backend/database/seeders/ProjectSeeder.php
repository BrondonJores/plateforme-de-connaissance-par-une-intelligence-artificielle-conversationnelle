<?php

namespace Database\Seeders;

use App\Models\ResearchProject;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $reference = CarbonImmutable::create(2026, 4, 1, 9, 0, 0, 'Africa/Casablanca');
        $users = User::query()->get()->keyBy('email');

        $projects = [
            [
                'title' => 'Atlas des corridors énergétiques marocains',
                'description' => 'Programme transversal sur les corridors électriques, les interconnexions, l’implantation industrielle et les arbitrages fonciers. Le projet mêle cartographie, veille contractuelle et lecture territoriale des capacités d’accueil.',
                'objectives' => 'Produire un référentiel cartographié, des notes territoriales et une doctrine publique de séquencement des investissements énergétiques, avec une attention particulière aux goulets d’infrastructure.',
                'status' => 'active',
                'start_date' => $reference->subMonths(5)->toDateString(),
                'end_date' => $reference->addMonths(7)->toDateString(),
                'coordinator' => 'nora.belhadj@thinktank.ma',
                'members' => [
                    ['email' => 'sarah.mansouri@student.ma', 'role' => 'researcher'],
                    ['email' => 'omar.tazi@student.ma', 'role' => 'contributor'],
                ],
                'milestones' => [
                    ['title' => 'Cadrage des corridors prioritaires', 'description' => 'Définition du périmètre géographique et sectoriel.', 'due_date' => $reference->subMonths(4)->toDateString(), 'status' => 'completed'],
                    ['title' => 'Base documentaire unifiée', 'description' => 'Consolidation des données publiques et sectorielles.', 'due_date' => $reference->subMonths(2)->toDateString(), 'status' => 'completed'],
                    ['title' => 'Notes territoriales régionales', 'description' => 'Production de quatre notes régionales comparées.', 'due_date' => $reference->addMonths(1)->toDateString(), 'status' => 'in_progress'],
                    ['title' => 'Restitution publique', 'description' => 'Session de restitution et publication finale.', 'due_date' => $reference->addMonths(4)->toDateString(), 'status' => 'pending'],
                ],
            ],
            [
                'title' => 'Observatoire de l’insertion des diplômés',
                'description' => 'Projet de suivi des parcours post-diplôme, des débouchés sectoriels et des signaux précoces de décrochage. Il articule collecte terrain, tableaux de bord et dialogue avec les établissements partenaires.',
                'objectives' => 'Mettre en place une lecture territoriale de l’employabilité et proposer des instruments de transition études-emploi plus lisibles pour les établissements et les décideurs publics.',
                'status' => 'active',
                'start_date' => $reference->subMonths(4)->toDateString(),
                'end_date' => $reference->addMonths(5)->toDateString(),
                'coordinator' => 'amina.elmoukri@thinktank.ma',
                'members' => [
                    ['email' => 'leila.benchekroun@student.ma', 'role' => 'researcher'],
                    ['email' => 'mehdi.khalil@student.ma', 'role' => 'contributor'],
                ],
                'milestones' => [
                    ['title' => 'Protocole d’enquête', 'description' => 'Définition de l’échantillon et des indicateurs.', 'due_date' => $reference->subMonths(3)->toDateString(), 'status' => 'completed'],
                    ['title' => 'Collecte terrain', 'description' => 'Entretiens et questionnaires auprès des établissements.', 'due_date' => $reference->subDays(20)->toDateString(), 'status' => 'completed'],
                    ['title' => 'Analyse des trajectoires', 'description' => 'Croisement des parcours, secteurs et territoires.', 'due_date' => $reference->addDays(18)->toDateString(), 'status' => 'in_progress'],
                    ['title' => 'Publication de synthèse', 'description' => 'Rédaction de la note finale.', 'due_date' => $reference->addMonths(2)->toDateString(), 'status' => 'pending'],
                ],
            ],
            [
                'title' => 'Programme villes intermédiaires et services urbains',
                'description' => 'Travail comparatif sur plusieurs villes intermédiaires pour suivre les liens entre croissance, services et soutenabilité locale. Le projet vise des recommandations très opérationnelles pour les exécutifs locaux.',
                'objectives' => 'Construire une boîte à outils d’aide à la décision pour les communes et les opérateurs publics territoriaux, en reliant finances, équipements et perception des habitants.',
                'status' => 'planning',
                'start_date' => $reference->addDays(12)->toDateString(),
                'end_date' => $reference->addMonths(9)->toDateString(),
                'coordinator' => 'ibrahim.saad@thinktank.ma',
                'members' => [
                    ['email' => 'ayoub.fassi@thinktank.ma', 'role' => 'researcher'],
                    ['email' => 'yasmine.el@thinktank.ma', 'role' => 'contributor'],
                ],
                'milestones' => [
                    ['title' => 'Sélection des terrains', 'description' => 'Choix des villes et des indicateurs de comparaison.', 'due_date' => $reference->addDays(25)->toDateString(), 'status' => 'pending'],
                    ['title' => 'Cadre budgétaire local', 'description' => 'Collecte des données financières et de service.', 'due_date' => $reference->addMonths(2)->toDateString(), 'status' => 'pending'],
                ],
            ],
            [
                'title' => 'Veille méditerranéenne sur les politiques industrielles',
                'description' => 'Projet court de veille structurée sur les stratégies industrielles, les instruments financiers et les effets de voisinage. Il a servi à tester un format de briefs comparatifs rapides.',
                'objectives' => 'Comparer rapidement les signaux de politique industrielle dans la région et produire des briefs décisionnels utilisables dans les séquences de prise de parole publique.',
                'status' => 'completed',
                'start_date' => $reference->subMonths(6)->toDateString(),
                'end_date' => $reference->subMonths(1)->toDateString(),
                'coordinator' => 'mehdi.khalil@student.ma',
                'members' => [
                    ['email' => 'admin@thinktank.ma', 'role' => 'contributor'],
                    ['email' => 'karim.za@thinktank.ma', 'role' => 'researcher'],
                ],
                'milestones' => [
                    ['title' => 'Cadre comparatif', 'description' => 'Sélection des pays et des politiques suivies.', 'due_date' => $reference->subMonths(5)->toDateString(), 'status' => 'completed'],
                    ['title' => 'Série de briefs', 'description' => 'Production de cinq briefs thématiques.', 'due_date' => $reference->subMonths(2)->toDateString(), 'status' => 'completed'],
                    ['title' => 'Note de synthèse', 'description' => 'Synthèse finale et recommandations.', 'due_date' => $reference->subMonths(1)->toDateString(), 'status' => 'completed'],
                ],
            ],
            [
                'title' => 'Prototype d’assistant documentaire multilingue',
                'description' => 'Projet pilote visant à structurer un assistant documentaire pour les publications, événements et notes internes. Le prototype sert à éprouver les usages réellement utiles avant généralisation.',
                'objectives' => 'Tester un pipeline de recherche augmentée, un corpus nettoyé et des interactions contextualisées pour l’équipe éditoriale, avec un cadrage strict sur la qualité des réponses.',
                'status' => 'paused',
                'start_date' => $reference->subMonths(2)->toDateString(),
                'end_date' => $reference->addMonths(4)->toDateString(),
                'coordinator' => 'omar.tazi@student.ma',
                'members' => [
                    ['email' => 'admin@thinktank.ma', 'role' => 'contributor'],
                    ['email' => 'meryem.haddadi@thinktank.ma', 'role' => 'contributor'],
                ],
                'milestones' => [
                    ['title' => 'Nettoyage initial du corpus', 'description' => 'Harmonisation des sources et suppression des doublons.', 'due_date' => $reference->subMonths(1)->toDateString(), 'status' => 'completed'],
                    ['title' => 'Prototype conversationnel', 'description' => 'Version de démonstration pour les équipes.', 'due_date' => $reference->addDays(12)->toDateString(), 'status' => 'in_progress'],
                    ['title' => 'Revue de sécurité et de gouvernance', 'description' => 'Validation avant extension du prototype.', 'due_date' => $reference->addMonths(1)->toDateString(), 'status' => 'pending'],
                ],
            ],
        ];

        foreach ($projects as $data) {
            $project = ResearchProject::create([
                'title' => $data['title'],
                'description' => $data['description'],
                'objectives' => $data['objectives'],
                'status' => $data['status'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'coordinator_id' => $users[$data['coordinator']]->id,
                'created_at' => $reference->subMonths(2),
                'updated_at' => $reference,
            ]);

            $memberSync = [
                $users[$data['coordinator']]->id => [
                    'role' => 'coordinator',
                    'joined_at' => $reference->subMonths(2),
                ],
            ];

            foreach ($data['members'] as $member) {
                $memberSync[$users[$member['email']]->id] = [
                    'role' => $member['role'],
                    'joined_at' => $reference->subMonths(2)->addDays(5),
                ];
            }

            $project->members()->sync($memberSync);

            foreach ($data['milestones'] as $milestone) {
                $project->milestones()->create([
                    'title' => $milestone['title'],
                    'description' => $milestone['description'],
                    'due_date' => $milestone['due_date'],
                    'status' => $milestone['status'],
                    'created_at' => $reference->subMonths(2),
                    'updated_at' => $reference,
                ]);
            }
        }
    }
}
