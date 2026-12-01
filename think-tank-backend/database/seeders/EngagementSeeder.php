<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\Publication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EngagementSeeder extends Seeder
{
    public function run(): void
    {
        $reference = CarbonImmutable::create(2026, 4, 1, 9, 0, 0, 'Africa/Casablanca');
        $users = User::query()->get()->keyBy('email');
        $publications = Publication::query()->where('status', 'published')->get()->keyBy('slug');

        $comments = [
            [
                'publication' => 'hydrogene-vert-au-maroc-arbitrer-entre-exportation-usages-locaux-et-reseau-electrique',
                'user' => 'karim.za@thinktank.ma',
                'content' => 'La note a le mérite de replacer le débat dans les contraintes de réseau. Ce point manque souvent dans les discussions d’investissement.',
                'created_at' => $reference->subDays(6),
                'replies' => [
                    ['user' => 'nora.belhadj@thinktank.ma', 'content' => 'Exactement. Sans visibilité sur le raccordement, les annonces restent très difficiles à comparer.', 'created_at' => $reference->subDays(5)],
                ],
            ],
            [
                'publication' => 'jeunes-diplomes-competences-et-marche-du-travail-sortir-de-la-file-dattente',
                'user' => 'meryem.haddadi@thinktank.ma',
                'content' => 'Le diagnostic sur le premier emploi résonne fortement avec les échanges que nous avons lors des ateliers avec les établissements.',
                'created_at' => $reference->subDays(15),
                'replies' => [],
            ],
            [
                'publication' => 'ia-generative-dans-laction-publique-opportunites-reelles-risques-administratifs',
                'user' => 'admin@thinktank.ma',
                'content' => 'Il faudrait prolonger ce travail avec un guide de mise en œuvre par cas d’usage.',
                'created_at' => $reference->subDays(28),
                'replies' => [
                    ['user' => 'omar.tazi@student.ma', 'content' => 'Oui, on peut le structurer autour de critères de réversibilité et de sensibilité des données.', 'created_at' => $reference->subDays(27)],
                    ['user' => 'amina.elmoukri@thinktank.ma', 'content' => 'Et ajouter un volet formation des équipes, sinon l’outil sera perçu comme opaque.', 'created_at' => $reference->subDays(26)],
                ],
            ],
        ];

        foreach ($comments as $commentData) {
            $commentId = DB::table('comments')->insertGetId([
                'publication_id' => $publications[$commentData['publication']]->id,
                'user_id' => $users[$commentData['user']]->id,
                'parent_id' => null,
                'contenu' => $commentData['content'],
                'created_at' => $commentData['created_at'],
                'updated_at' => $commentData['created_at'],
            ]);

            foreach ($commentData['replies'] as $reply) {
                DB::table('comments')->insert([
                    'publication_id' => $publications[$commentData['publication']]->id,
                    'user_id' => $users[$reply['user']]->id,
                    'parent_id' => $commentId,
                    'contenu' => $reply['content'],
                    'created_at' => $reply['created_at'],
                    'updated_at' => $reply['created_at'],
                ]);
            }
        }

        foreach ($publications as $publication) {
            for ($i = 0; $i < 10; $i++) {
                DB::table('publication_analytics')->insert([
                    'publication_id' => $publication->id,
                    'date' => $reference->subDays(9 - $i)->toDateString(),
                    'views' => max(40, (int) round($publication->views_count / 12) + ($i * 7)),
                    'shares' => 4 + ($i % 5),
                    'average_read_time' => 180 + ($i * 8),
                    'created_at' => $reference,
                    'updated_at' => $reference,
                ]);
            }
        }

        $notifications = [
            ['user' => 'yasmine.el@thinktank.ma', 'type' => 'new_publication', 'title' => 'Nouvelle publication mise en avant', 'message' => 'La note sur l’hydrogène vert est désormais publiée et remonte dans le flux d’accueil.', 'related_url' => '/reports/hydrogene-vert-au-maroc-arbitrer-entre-exportation-usages-locaux-et-reseau-electrique', 'is_read' => false],
            ['user' => 'sarah.mansouri@student.ma', 'type' => 'comment', 'title' => 'Réponse à votre commentaire', 'message' => 'Un nouvel échange a été ajouté sous votre intervention sur l’IA générative.', 'related_url' => '/reports/ia-generative-dans-laction-publique-opportunites-reelles-risques-administratifs', 'is_read' => true],
            ['user' => 'amina.elmoukri@thinktank.ma', 'type' => 'event_reminder', 'title' => 'Rappel événement', 'message' => 'Le webinaire sur les administrations responsables commence dans une semaine.', 'related_url' => '/events/2', 'is_read' => false],
            ['user' => 'ibrahim.saad@thinktank.ma', 'type' => 'project_update', 'title' => 'Projet planifié', 'message' => 'Le programme villes intermédiaires est passé en phase de planification détaillée.', 'related_url' => '/projects/3', 'is_read' => false],
        ];

        foreach ($notifications as $notification) {
            Notification::create([
                'user_id' => $users[$notification['user']]->id,
                'type' => $notification['type'],
                'title' => $notification['title'],
                'message' => $notification['message'],
                'related_url' => $notification['related_url'],
                'is_read' => $notification['is_read'],
                'created_at' => $reference->subDays(random_int(1, 12)),
                'updated_at' => $reference,
            ]);
        }

        $logs = [
            ['user' => 'admin@thinktank.ma', 'action_type' => 'publish', 'target_type' => 'publication', 'target_id' => $publications->first()->id],
            ['user' => 'karim.za@thinktank.ma', 'action_type' => 'view', 'target_type' => 'publication', 'target_id' => $publications->first()->id],
            ['user' => 'leila.benchekroun@student.ma', 'action_type' => 'comment', 'target_type' => 'publication', 'target_id' => $publications->skip(2)->first()->id],
            ['user' => 'tariq.idrissi@thinktank.ma', 'action_type' => 'share', 'target_type' => 'publication', 'target_id' => $publications->skip(1)->first()->id],
            ['user' => 'amina.elmoukri@thinktank.ma', 'action_type' => 'download', 'target_type' => 'publication', 'target_id' => $publications->skip(3)->first()->id],
            ['user' => 'yasmine.el@thinktank.ma', 'action_type' => 'view', 'target_type' => 'forum_topic', 'target_id' => 1],
            ['user' => 'meryem.haddadi@thinktank.ma', 'action_type' => 'view', 'target_type' => 'event', 'target_id' => 2],
        ];

        foreach ($logs as $index => $log) {
            DB::table('user_activity_logs')->insert([
                'user_id' => $users[$log['user']]->id,
                'action_type' => $log['action_type'],
                'target_type' => $log['target_type'],
                'target_id' => $log['target_id'],
                'ip_address' => '192.168.10.' . (20 + $index),
                'user_agent' => 'Mozilla/5.0 (Seeder Scenario ' . ($index + 1) . ')',
                'created_at' => $reference->subDays(7 - min($index, 6)),
                'updated_at' => $reference,
            ]);
        }
    }
}
