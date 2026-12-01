<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class ForumSeeder extends Seeder
{
    public function run(): void
    {
        $reference = CarbonImmutable::create(2026, 4, 1, 9, 0, 0, 'Africa/Casablanca');
        $users = User::query()->get()->keyBy('email');
        $categories = Category::query()->get()->keyBy('name');

        $topics = [
            [
                'title' => 'Bienvenue sur le forum public du think tank',
                'description' => 'Utilisez ce fil pour vous présenter, expliquer vos sujets de veille et indiquer les formats de débat que vous trouvez les plus utiles. Ce premier espace sert aussi à faire remonter les attentes de lecture, les angles à approfondir et les thèmes qui méritent un traitement transversal.',
                'created_by' => 'admin@thinktank.ma',
                'category' => 'Société',
                'is_pinned' => true,
                'views_count' => 834,
                'created_at' => $reference->subDays(45),
                'replies' => [
                    ['user' => 'yasmine.el@thinktank.ma', 'content' => 'Nous suivons particulièrement les échanges qui relient recherches publiées, retours de terrain et besoins de décision locale. Si vous avez des angles très situés ou des cas territoriaux précis, ce sont souvent les meilleures portes d’entrée pour le débat.'],
                    ['user' => 'salma.guest@example.com', 'content' => 'Je lis surtout les publications sur l’emploi des jeunes et les débats autour des services publics locaux. J’apprécie quand les échanges restent lisibles pour des non-spécialistes sans perdre la précision des arguments.'],
                ],
            ],
            [
                'title' => 'Quels indicateurs publics suivre pour juger la qualité d’un projet hydrogène ?',
                'description' => 'Au-delà des annonces d’investissement, quels indicateurs devraient être publiés pour suivre les effets territoriaux, industriels et énergétiques ? Le fil vise à faire émerger une liste brève mais robuste de signaux publics réellement utiles au débat.',
                'created_by' => 'nora.belhadj@thinktank.ma',
                'category' => 'Environnement',
                'is_pinned' => true,
                'views_count' => 612,
                'created_at' => $reference->subDays(14),
                'replies' => [
                    ['user' => 'karim.za@thinktank.ma', 'content' => 'Je regarderais d’abord les engagements sur l’emploi qualifié, puis le coût d’infrastructure par hectare mobilisé. Sans métrique sur les effets productifs, on reste dans une lecture très déclarative des projets.'],
                    ['user' => 'sarah.mansouri@student.ma', 'content' => 'Il faut aussi publier des données sur l’eau dessalée mobilisée et sur les raccordements réseau réellement disponibles. Ce sont souvent les deux angles les moins visibles alors qu’ils déterminent la soutenabilité du projet.'],
                    ['user' => 'mehdi.khalil@student.ma', 'content' => 'La gouvernance contractuelle devrait être visible: clauses de localisation, de montée en compétence et d’achats locaux. La transparence sur ces dimensions aiderait aussi à mieux comparer les offres internationales.'],
                ],
            ],
            [
                'title' => 'Les villes intermédiaires sont-elles les oubliées de l’investissement public ?',
                'description' => 'Entre métropoles et rural, les villes intermédiaires cumulent-elles des retards de programmation ou simplement un déficit de lisibilité politique ? Le sujet porte autant sur les moyens financiers que sur la capacité de pilotage local.',
                'created_by' => 'ibrahim.saad@thinktank.ma',
                'category' => 'Politique publique',
                'is_pinned' => false,
                'views_count' => 448,
                'created_at' => $reference->subDays(9),
                'replies' => [
                    ['user' => 'ayoub.fassi@thinktank.ma', 'content' => 'Le problème n’est pas seulement le volume d’investissement mais la stabilité des enveloppes et l’absence d’ingénierie locale. Beaucoup de communes passent d’une logique d’opportunité à une autre sans pouvoir tenir une programmation sur plusieurs années.'],
                    ['user' => 'leila.benchekroun@student.ma', 'content' => 'Les habitants perçoivent surtout la discontinuité des services et des chantiers. C’est un sujet de confiance institutionnelle autant que d’équipement matériel.'],
                ],
            ],
            [
                'title' => 'Dans quels cas l’IA générative vous fait vraiment gagner du temps ?',
                'description' => 'Fil de discussion sur les usages concrets, les zones à risque et les conditions minimales d’un usage responsable dans la recherche et l’administration. Le but est d’identifier ce qui relève du vrai gain d’usage et ce qui tient surtout de l’effet de mode.',
                'created_by' => 'omar.tazi@student.ma',
                'category' => 'Technologie',
                'is_pinned' => false,
                'views_count' => 721,
                'created_at' => $reference->subDays(6),
                'replies' => [
                    ['user' => 'amina.elmoukri@thinktank.ma', 'content' => 'Pour moi, le gain est réel sur la structuration d’entretiens et la synthèse de corpus, mais pas sur l’interprétation finale. Dès qu’on touche au diagnostic, il faut revenir à une lecture beaucoup plus explicite.'],
                    ['user' => 'admin@thinktank.ma', 'content' => 'Il faut distinguer assistance rédactionnelle et automatisation décisionnelle. Les risques ne sont pas du tout les mêmes, et les équipes confondent encore souvent vitesse de sortie et qualité de décision.'],
                    ['user' => 'meryem.haddadi@thinktank.ma', 'content' => 'En programmation d’événements, c’est utile pour préparer des variantes de briefs, moins pour produire des arbitrages. L’outil aide à ouvrir des options, pas à choisir à la place de l’équipe.'],
                ],
            ],
            [
                'title' => 'Quelles priorités pour la prochaine saison de publications ?',
                'description' => 'Ce fil collecte les propositions de thèmes, d’angles et de formats qui méritent une place prioritaire dans les prochains mois.',
                'created_by' => 'yasmine.el@thinktank.ma',
                'category' => 'Méditerranée',
                'is_pinned' => false,
                'views_count' => 297,
                'created_at' => $reference->subDays(3),
                'replies' => [
                    ['user' => 'tariq.idrissi@thinktank.ma', 'content' => 'Je pousserais un dossier logistique complet, avec ports, rail et hinterland.'],
                    ['user' => 'mehdi.khalil@student.ma', 'content' => 'Le voisinage euro-méditerranéen mérite aussi une série courte et plus didactique.'],
                ],
            ],
        ];

        foreach ($topics as $topicData) {
            $topic = ForumTopic::create([
                'title' => $topicData['title'],
                'description' => $topicData['description'],
                'created_by' => $users[$topicData['created_by']]->id,
                'category_id' => $categories[$topicData['category']]->id,
                'is_pinned' => $topicData['is_pinned'],
                'views_count' => $topicData['views_count'],
                'created_at' => $topicData['created_at'],
                'updated_at' => $reference,
            ]);

            foreach ($topicData['replies'] as $index => $replyData) {
                ForumReply::create([
                    'topic_id' => $topic->id,
                    'user_id' => $users[$replyData['user']]->id,
                    'content' => $replyData['content'],
                    'created_at' => $topicData['created_at']->addDays($index + 1)->setTime(11 + $index, 0),
                    'updated_at' => $topicData['created_at']->addDays($index + 1)->setTime(11 + $index, 10),
                ]);
            }
        }
    }
}
