<?php

namespace Database\Seeders;

use App\Models\AIAnalysis;
use App\Models\AIConversation;
use App\Models\AIInsight;
use App\Models\AITrainingData;
use App\Models\Publication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class AISeeder extends Seeder
{
    public function run(): void
    {
        $reference = CarbonImmutable::create(2026, 4, 1, 9, 0, 0, 'Africa/Casablanca');
        $users = User::query()->get()->keyBy('email');
        $publications = Publication::query()->get()->keyBy('slug');

        $analyses = [
            [
                'publication' => 'hydrogene-vert-au-maroc-arbitrer-entre-exportation-usages-locaux-et-reseau-electrique',
                'user' => 'admin@thinktank.ma',
                'analysis_type' => 'summary',
                'input_data' => ['language' => 'fr', 'length' => 'short'],
                'ai_response' => ['summary' => 'Le texte recommande une montée en charge prudente de la filière hydrogène vert, articulée aux besoins locaux.'],
                'summary' => 'Analyse focalisée sur les arbitrages réseau, eau et industrie locale.',
                'confidence_score' => 0.91,
            ],
            [
                'publication' => 'ia-generative-dans-laction-publique-opportunites-reelles-risques-administratifs',
                'user' => 'omar.tazi@student.ma',
                'analysis_type' => 'topic_extraction',
                'input_data' => ['language' => 'fr'],
                'ai_response' => ['topics' => ['gouvernance des données', 'cas d’usage', 'traçabilité administrative']],
                'summary' => 'Extraction des axes de gouvernance et des cas d’usage les plus discutés.',
                'confidence_score' => 0.88,
            ],
            [
                'publication' => 'jeunes-diplomes-competences-et-marche-du-travail-sortir-de-la-file-dattente',
                'user' => 'amina.elmoukri@thinktank.ma',
                'analysis_type' => 'trend_analysis',
                'input_data' => ['focus' => 'transition études-emploi'],
                'ai_response' => ['trend' => 'La demande de lisibilité sur les débouchés apparaît comme un motif récurrent.'],
                'summary' => 'La tendance dominante porte sur le déficit d’information et de mise en relation structurée.',
                'confidence_score' => 0.86,
            ],
        ];

        foreach ($analyses as $analysis) {
            AIAnalysis::create([
                'publication_id' => $publications[$analysis['publication']]->id,
                'user_id' => $users[$analysis['user']]->id,
                'analysis_type' => $analysis['analysis_type'],
                'input_data' => $analysis['input_data'],
                'ai_response' => $analysis['ai_response'],
                'summary' => $analysis['summary'],
                'confidence_score' => $analysis['confidence_score'],
                'created_at' => $reference->subDays(8),
                'updated_at' => $reference,
            ]);
        }

        AIInsight::insert([
            [
                'insight_type' => 'trending_topic',
                'title' => 'La transition énergétique domine les lectures récentes',
                'description' => 'Les notes sur l’hydrogène vert, les réseaux et la sécurité hydrique concentrent les vues et les partages les plus élevés.',
                'related_publications' => json_encode([
                    $publications['hydrogene-vert-au-maroc-arbitrer-entre-exportation-usages-locaux-et-reseau-electrique']->id,
                    $publications['securite-hydrique-et-agriculture-resiliente-du-pilotage-de-crise-a-la-strategie-de-bassin']->id,
                ]),
                'generated_at' => $reference->subDays(2),
                'is_validated' => true,
            ],
            [
                'insight_type' => 'recommendation',
                'title' => 'Structurer un dossier commun emploi-compétences-industrie',
                'description' => 'Les consultations utilisateurs suggèrent un intérêt fort pour des contenus reliant formation, premier emploi et transformation productive.',
                'related_publications' => json_encode([
                    $publications['jeunes-diplomes-competences-et-marche-du-travail-sortir-de-la-file-dattente']->id,
                    $publications['ports-atlantiques-et-corridors-logistiques-ce-que-revele-la-nouvelle-geographie-des-flux']->id,
                ]),
                'generated_at' => $reference->subDays(1),
                'is_validated' => false,
            ],
        ]);

        $conversations = [
            [
                'user' => 'admin@thinktank.ma',
                'session_id' => 'session-energy-brief',
                'message' => 'Prépare une synthèse sur les arbitrages hydrogène vert et réseau.',
                'response' => 'La synthèse met en avant trois arbitrages: allocation électrique, coût de l’eau et capacité portuaire.',
                'context' => ['kind' => 'publication', 'slug' => 'hydrogene-vert-au-maroc-arbitrer-entre-exportation-usages-locaux-et-reseau-electrique'],
            ],
            [
                'user' => 'meryem.haddadi@thinktank.ma',
                'session_id' => 'session-events-programming',
                'message' => 'Quels experts associer à un débat public sur l’eau et l’agriculture ?',
                'response' => 'Nora Belhadj et Sarah Mansouri apportent les angles énergie-eau et agriculture résiliente.',
                'context' => ['kind' => 'experts', 'intent' => 'programming'],
            ],
            [
                'user' => 'amina.elmoukri@thinktank.ma',
                'session_id' => 'session-education-series',
                'message' => 'Quels thèmes prolongent le mieux la note sur les diplômés ?',
                'response' => 'Les suites naturelles portent sur l’orientation, les compétences techniques et les dispositifs de premier emploi.',
                'context' => ['kind' => 'publication', 'slug' => 'jeunes-diplomes-competences-et-marche-du-travail-sortir-de-la-file-dattente'],
            ],
        ];

        foreach ($conversations as $index => $conversation) {
            AIConversation::create([
                'user_id' => $users[$conversation['user']]->id,
                'session_id' => $conversation['session_id'],
                'message' => $conversation['message'],
                'response' => $conversation['response'],
                'context' => $conversation['context'],
                'created_at' => $reference->subDays(3 - min($index, 2)),
                'updated_at' => $reference,
            ]);
        }

        AITrainingData::insert([
            [
                'query' => 'Trouve-moi des experts sur la transition énergétique.',
                'expected_response' => 'Retourner des experts réels de l’annuaire avec une courte orientation.',
                'actual_response' => 'Liste de Nora Belhadj, Sarah Mansouri et Karim Zaidi avec angle énergétique et industriel.',
                'user_feedback' => 'positive',
                'created_at' => $reference->subDays(12),
                'updated_at' => $reference->subDays(12),
            ],
            [
                'query' => 'Résume les publications sur l’emploi des jeunes.',
                'expected_response' => 'Proposer une synthèse transversale à partir des publications pertinentes.',
                'actual_response' => 'Réponse trop générique, sans distinction entre insertion et formation.',
                'user_feedback' => 'negative',
                'created_at' => $reference->subDays(10),
                'updated_at' => $reference->subDays(10),
            ],
            [
                'query' => 'Quel prochain débat public sur les villes intermédiaires ?',
                'expected_response' => 'Suggérer un angle débattable et des profils à inviter.',
                'actual_response' => 'Proposition d’un débat sur services urbains, fiscalité locale et confiance institutionnelle.',
                'user_feedback' => 'positive',
                'created_at' => $reference->subDays(5),
                'updated_at' => $reference->subDays(5),
            ],
        ]);
    }
}
