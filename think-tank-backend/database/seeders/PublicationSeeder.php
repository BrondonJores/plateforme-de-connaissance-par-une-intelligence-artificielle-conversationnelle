<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Publication;
use App\Models\Tag;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PublicationSeeder extends Seeder
{
    public function run(): void
    {
        $reference = CarbonImmutable::create(2026, 4, 1, 9, 0, 0, 'Africa/Casablanca');

        $users = User::query()->get()->keyBy('email');
        $categories = Category::query()->get()->keyBy('name');
        $tags = Tag::query()->get()->keyBy('name');

        $publications = [
            [
                'title' => 'Hydrogène vert au Maroc: arbitrer entre exportation, usages locaux et réseau électrique',
                'author' => 'nora.belhadj@thinktank.ma',
                'co_authors' => ['sarah.mansouri@student.ma'],
                'category' => 'Environnement',
                'tags' => ['Transition énergétique', 'Hydrogène vert', 'Investissement', 'Climat'],
                'status' => 'published',
                'publish_date' => $reference->subDays(7),
                'views_count' => 1284,
                'abstract' => 'Cette note examine les scénarios de montée en puissance de la filière hydrogène vert et les compromis entre stratégie exportatrice, besoins industriels locaux, pression hydrique et contraintes réseau. Elle propose une doctrine de séquencement des projets plus exigeante que la logique d’annonces.',
                'content' => implode("\n\n", [
                    'Le Maroc s’est imposé comme l’un des sites les plus observés pour l’hydrogène vert en Afrique du Nord. Les annonces d’investissement, les protocoles d’accord et la compétition territoriale ont accéléré la visibilité du sujet. Pourtant, le débat public reste souvent binaire: exporter vite ou servir d’abord la décarbonation locale. Cette note défend une position plus exigeante. Les décisions de séquencement doivent être calibrées à partir des contraintes réelles du système électrique, du coût de l’eau, de la logistique portuaire et des usages industriels solvables.',
                    'Trois arbitrages structurent la prochaine phase. Le premier concerne l’allocation de l’électricité renouvelable. Une politique purement orientée vers l’export pourrait immobiliser de grandes capacités dans des contrats de long terme avant d’avoir consolidé les besoins des filières domestiques. Le second arbitrage porte sur l’eau dessalée et ses coûts d’acheminement. Le troisième concerne les infrastructures portuaires et foncières: la rapidité administrative ne doit pas se substituer à la qualité de l’instruction des projets.',
                    'À cela s’ajoute une question souvent sous-estimée: la hiérarchie entre démonstrateurs, projets pilotes et déploiements massifs. La tentation est forte de traiter tous les investissements comme des preuves immédiates de maturité. En réalité, la première vague de projets doit d’abord construire un apprentissage collectif: normes techniques, montages contractuels, organisation de la chaîne fournisseurs et clarification du partage des risques. Sans cette phase, la massification peut produire des actifs mal connectés à l’économie locale.',
                    'Nous recommandons une stratégie en deux étages. À court terme, les premiers projets doivent démontrer un effet d’apprentissage, créer une base de fournisseurs et financer les infrastructures mutualisées. À moyen terme, l’État doit réserver une part croissante de la production à l’industrie locale, notamment aux engrais, à la chimie et aux nouvelles chaînes de matériaux. L’objectif n’est pas de ralentir la filière, mais d’éviter qu’elle ne s’organise contre le reste du système productif.',
                    'Le sujet doit aussi être lu à travers les capacités administratives. Les agences publiques, les opérateurs de réseau, les acteurs de l’eau et les autorités portuaires ne disposent pas toujours des mêmes calendriers ni des mêmes instruments d’arbitrage. Une politique de filière crédible suppose donc une gouvernance de projet plus intégrée, capable de partager l’information et de hiérarchiser les décisions dans le temps.',
                    'Le succès de l’hydrogène vert dépendra moins du volume d’annonces que de la qualité des contrats, de la gouvernance intersectorielle et de la capacité à rendre les retombées visibles dans les territoires. Une stratégie crédible doit donc lier énergie, eau, ports, emploi qualifié et politique industrielle dans un cadre de décision unique.',
                ]),
                'ai_summary' => 'La filière hydrogène vert doit être séquencée autour d’un compromis entre exportation, décarbonation locale et contraintes réseau.',
                'ai_keywords' => ['hydrogène vert', 'réseau électrique', 'politique industrielle', 'dessalement'],
            ],
            [
                'title' => 'Ports atlantiques et corridors logistiques: ce que révèle la nouvelle géographie des flux',
                'author' => 'tariq.idrissi@thinktank.ma',
                'co_authors' => ['karim.za@thinktank.ma'],
                'category' => 'Mobilités',
                'tags' => ['Ports', 'Logistique', 'Investissement', 'Méditerranée'],
                'status' => 'published',
                'publish_date' => $reference->subDays(12),
                'views_count' => 1172,
                'abstract' => 'Cette publication relit les investissements portuaires et logistiques à la lumière des nouvelles routes commerciales, des chocs de chaîne d’approvisionnement et des besoins de massification régionale. Elle propose une lecture par corridor plutôt que par infrastructure isolée.',
                'content' => implode("\n\n", [
                    'Les ports marocains sont souvent analysés comme des équipements isolés, alors qu’ils fonctionnent désormais comme des nœuds d’un système logistique étendu. Les décisions prises dans les plateformes atlantiques ont des effets sur les flux méditerranéens, sur les zones industrielles intérieures et sur les corridors africains. Cette publication défend l’idée qu’un port performant n’est pas seulement un port rapide: c’est un port intégré à une politique de corridor.',
                    'Les données disponibles montrent trois déplacements simultanés. D’abord, les armateurs renforcent les exigences de fiabilité et de visibilité en temps réel. Ensuite, les chargeurs recherchent des solutions d’entreposage plus proches des points d’assemblage. Enfin, les investisseurs publics sont poussés à arbitrer entre extension de capacité, desserte ferroviaire et services numériques. Dans ce contexte, la performance doit être mesurée en coût total de passage, et non en seul trafic annuel.',
                    'Ce déplacement change la hiérarchie des priorités publiques. Un nouveau terminal ne suffit pas si l’accès ferroviaire reste incertain, si les procédures documentaires ralentissent la sortie des marchandises ou si les zones logistiques de deuxième ligne n’absorbent pas les volumes. Inversement, une amélioration apparemment modeste de l’interconnexion peut réduire plus fortement le coût logistique qu’un investissement spectaculaire mais mal raccordé.',
                    'Nous proposons une feuille de route en quatre volets: mieux coordonner les zones logistiques et la planification portuaire, cibler les corridors dont la demande peut être sécurisée, renforcer l’interopérabilité numérique et aligner les politiques de compétences sur les métiers à forte tension. L’enjeu est de rendre les gains logistiques visibles pour l’industrie et pas seulement pour les opérateurs de transport.',
                    'Cette approche permet aussi de mieux lire la compétition régionale. Le sujet n’est pas seulement de capter du trafic, mais de consolider des chaînes industrielles qui s’appuient sur une logistique fiable, prévisible et capable de tenir en période de tension. Autrement dit, le port ne doit pas être évalué seulement comme une porte d’entrée ou de sortie, mais comme un actif de politique industrielle.',
                ]),
                'ai_summary' => 'Les ports doivent être pensés comme des nœuds de corridor, articulés avec le rail, la donnée et l’industrie.',
                'ai_keywords' => ['corridors', 'ports', 'chaîne logistique', 'intermodalité'],
            ],
            [
                'title' => 'Jeunes diplômés, compétences et marché du travail: sortir de la file d’attente',
                'author' => 'amina.elmoukri@thinktank.ma',
                'co_authors' => ['leila.benchekroun@student.ma'],
                'category' => 'Éducation',
                'tags' => ['Emploi des jeunes', 'Compétences', 'Éducation supérieure', 'Jeunesse'],
                'status' => 'published',
                'publish_date' => $reference->subDays(18),
                'views_count' => 1398,
                'abstract' => 'Un diagnostic sur l’insertion des diplômés et sur les ajustements nécessaires du côté des établissements, des employeurs et des politiques de transition vers l’emploi. La note insiste sur les défauts de chaînage entre orientation, formation et premier poste.',
                'content' => implode("\n\n", [
                    'Le problème de l’insertion des diplômés est trop souvent décrit comme un simple décalage entre l’offre et la demande de travail. Cette lecture est incomplète. Les trajectoires observées montrent plutôt une succession d’attentes mal coordonnées: les étudiants attendent une visibilité sur les débouchés, les établissements attendent des signaux plus stables des employeurs, et les employeurs attendent des profils immédiatement opérationnels. Ce système produit une file d’attente plutôt qu’une transition.',
                    'L’enjeu central n’est pas seulement de créer plus d’emplois qualifiés, mais de rendre plus lisible l’entrée dans ces emplois. Cela suppose des formations mieux articulées à des situations de travail réelles, des données publiques plus fines sur les débouchés et des formats d’accompagnement qui commencent avant le diplôme. Les stages de dernière minute et les forums d’emploi ponctuels ne suffisent pas.',
                    'Une autre difficulté tient à la fragmentation des signaux. Les familles, les étudiants et parfois même les établissements naviguent entre rumeurs de marché, classements incomplets, attentes patronales fluctuantes et représentations obsolètes de certains métiers. Dans ce contexte, l’orientation est souvent tardive et défensive. Elle intervient après l’accumulation des frustrations, alors qu’elle devrait servir de boussole tout au long du parcours.',
                    'Nous proposons de déplacer l’effort public vers trois instruments: un observatoire territorial des débouchés, des parcours hybrides entre université et entreprises partenaires, et des incitations à l’embauche de premier poste ciblées sur les secteurs en tension. Cette stratégie ne résout pas à elle seule la faiblesse de la création d’emplois, mais elle réduit fortement les coûts d’entrée et les décrochages.',
                    'À plus long terme, l’enjeu est aussi culturel. Les formations gagneraient à mieux rendre visibles les compétences transférables, les expériences de projet et les capacités de coopération. Le marché du travail ne recrute pas seulement des diplômes; il arbitre aussi sur la capacité à s’insérer dans des collectifs, à apprendre rapidement et à naviguer entre plusieurs registres de travail.',
                ]),
                'ai_summary' => 'L’insertion des diplômés dépend d’un meilleur chaînage entre information, formation et premier emploi.',
                'ai_keywords' => ['diplômés', 'employabilité', 'premier emploi', 'orientation'],
            ],
            [
                'title' => 'Villes intermédiaires: gouverner la croissance avant qu’elle ne devienne une crise',
                'author' => 'ibrahim.saad@thinktank.ma',
                'co_authors' => ['ayoub.fassi@thinktank.ma'],
                'category' => 'Société',
                'tags' => ['Villes intermédiaires', 'Finances publiques', 'Participation citoyenne'],
                'status' => 'published',
                'publish_date' => $reference->subDays(24),
                'views_count' => 864,
                'abstract' => 'À partir de plusieurs cas de villes intermédiaires, cette note montre pourquoi la gouvernance locale doit anticiper les tensions sur l’habitat, la mobilité et les services de proximité.',
                'content' => implode("\n\n", [
                    'Les villes intermédiaires absorbent une part croissante de la croissance démographique et économique, mais elles restent mal armées pour transformer cette croissance en qualité urbaine. Elles manquent moins d’ambition que d’outils de synchronisation entre foncier, mobilité, équipements et financement.',
                    'Quand les investissements arrivent par à-coups, la ville se développe par juxtaposition: nouveaux quartiers sans services suffisants, polarités économiques sans transports fiables, extensions rapides sans financement pérenne de l’entretien. Ces désajustements coûtent cher politiquement et budgétairement.',
                    'La priorité n’est pas de reproduire les dispositifs des métropoles, mais de construire des instruments adaptés: programmation d’équipements à l’échelle intercommunale, fiscalité locale plus lisible, concertation ciblée et suivi public des délais d’exécution. Une ville intermédiaire bien gouvernée peut devenir un espace d’équilibre plutôt qu’un simple réceptacle de croissance.',
                ]),
                'ai_summary' => 'Les villes intermédiaires ont besoin d’outils de synchronisation entre croissance urbaine, services et financement.',
                'ai_keywords' => ['villes intermédiaires', 'urbanisme', 'services publics locaux'],
            ],
            [
                'title' => 'IA générative dans l’action publique: opportunités réelles, risques administratifs',
                'author' => 'omar.tazi@student.ma',
                'co_authors' => ['admin@thinktank.ma'],
                'category' => 'Technologie',
                'tags' => ['IA générative', 'Innovation publique', 'Souveraineté numérique'],
                'status' => 'published',
                'publish_date' => $reference->subDays(31),
                'views_count' => 1760,
                'abstract' => 'Une grille d’analyse pour distinguer les usages à fort rendement des usages risqués de l’IA générative dans les administrations et les opérateurs publics. Le texte propose des critères d’arbitrage opérationnels pour éviter les déploiements purement démonstratifs.',
                'content' => implode("\n\n", [
                    'L’IA générative fascine parce qu’elle semble promettre une accélération immédiate de tâches administratives lourdes. Dans les faits, ses meilleurs usages se concentrent sur l’assistance à la rédaction, la synthèse documentaire, la structuration d’informations et l’orientation dans des corpus. Les usages décisionnels restent beaucoup plus sensibles.',
                    'Le principal risque n’est pas seulement l’erreur factuelle. Il réside aussi dans l’invisibilisation des hypothèses, la standardisation excessive des formulations et le transfert non maîtrisé de données sensibles vers des fournisseurs tiers. Une administration peut gagner du temps tout en dégradant sa traçabilité si elle déploie ces outils sans doctrine claire.',
                    'On sous-estime également les effets organisationnels. Quand un outil conversationnel arrive sans clarification des responsabilités, il peut déplacer des charges plutôt que les réduire. Les agents passent alors plus de temps à corriger, reformuler ou sécuriser des sorties qu’à traiter le cœur de la tâche. Le gain apparent disparaît, mais la dépendance à l’outil demeure.',
                    'Nous recommandons une approche par cas d’usage, avec des critères simples: réversibilité, sensibilité des données, besoin d’explication et coût d’erreur. L’objectif n’est pas de freiner l’adoption, mais de réserver l’automatisation forte aux contextes où elle améliore réellement la qualité de service.',
                    'La bonne question n’est donc pas “où mettre de l’IA ?” mais “où l’IA augmente-t-elle réellement la qualité, la vitesse ou la traçabilité du service rendu ?”. Cette inversion du raisonnement évite les projets opportunistes et rapproche les choix techniques des exigences du service public.',
                ]),
                'ai_summary' => 'Les gains de l’IA générative sont réels pour la synthèse et l’assistance, mais nécessitent une doctrine stricte de gouvernance.',
                'ai_keywords' => ['IA générative', 'administration', 'gouvernance des données', 'cas d’usage'],
            ],
            [
                'title' => 'Sécurité hydrique et agriculture résiliente: du pilotage de crise à la stratégie de bassin',
                'author' => 'sarah.mansouri@student.ma',
                'co_authors' => ['nora.belhadj@thinktank.ma'],
                'category' => 'Environnement',
                'tags' => ['Eau', 'Agriculture résiliente', 'Climat', 'Sécurité alimentaire'],
                'status' => 'published',
                'publish_date' => $reference->subDays(39),
                'views_count' => 1456,
                'abstract' => 'La pression hydrique impose de dépasser les réponses d’urgence et de reconstruire les arbitrages entre agriculture, usages urbains et industrie à l’échelle des bassins.',
                'content' => implode("\n\n", [
                    'La rareté de l’eau n’est plus un épisode exceptionnel mais une contrainte structurelle. Pourtant, les réponses publiques restent souvent organisées autour de mesures de crise: priorisations ponctuelles, restrictions saisonnières, transferts d’urgence. Cette logique protège à court terme mais fragilise la capacité d’anticipation.',
                    'La bonne échelle de décision n’est ni seulement nationale ni strictement locale: c’est celle du bassin et des interconnexions entre usages. Une politique de bassin crédible doit rendre visibles les compromis entre rendement agricole, sécurité d’approvisionnement urbain, coûts énergétiques et trajectoires industrielles.',
                    'Il faut donc articuler des outils techniques et politiques: information partagée, règles prévisibles d’allocation, contrats de transition pour les filières les plus exposées et gouvernance plus stable des investissements de résilience. Sans cela, la gestion de l’eau restera un enchaînement de corrections tardives.',
                ]),
                'ai_summary' => 'La politique de l’eau doit passer d’une logique de crise à une stratégie de bassin anticipatrice.',
                'ai_keywords' => ['eau', 'bassins', 'agriculture', 'résilience'],
            ],
            [
                'title' => 'Le voisinage euro-méditerranéen après 2025: coopération sélective, dépendances assumées',
                'author' => 'mehdi.khalil@student.ma',
                'co_authors' => ['admin@thinktank.ma'],
                'category' => 'Méditerranée',
                'tags' => ['Méditerranée', 'Investissement', 'Transition énergétique'],
                'status' => 'published',
                'publish_date' => $reference->subDays(46),
                'views_count' => 923,
                'abstract' => 'Une lecture stratégique des recompositions du voisinage euro-méditerranéen autour de l’énergie, des chaînes industrielles et des instruments financiers.',
                'content' => implode("\n\n", [
                    'Le voisinage euro-méditerranéen entre dans une phase plus transactionnelle. Les partenariats se structurent désormais autour de priorités ciblées: énergie, infrastructures, sécurisation des approvisionnements, contrôle des risques et capacités industrielles. La coopération reste forte, mais elle devient plus sélective.',
                    'Pour les pays du Sud, cette évolution ouvre des opportunités d’investissement et de montée en gamme, à condition de ne pas subir les priorités externes sans doctrine nationale claire. Les dépendances ne disparaissent pas: elles changent de nature et peuvent devenir plus visibles, notamment sur les standards, les financements et les données.',
                    'Le bon positionnement n’est ni l’alignement passif ni la confrontation rhétorique. Il consiste à identifier les segments où l’interdépendance peut être négociée au bénéfice des trajectoires productives locales. Cela suppose une diplomatie économique outillée et des priorités publiques stables.',
                ]),
                'ai_summary' => 'La coopération euro-méditerranéenne devient plus sélective et appelle une doctrine nationale de négociation plus explicite.',
                'ai_keywords' => ['Méditerranée', 'voisinage', 'diplomatie économique'],
            ],
            [
                'title' => 'Protection sociale locale: pourquoi les dispositifs nationaux échouent parfois au dernier kilomètre',
                'author' => 'yasmine.el@thinktank.ma',
                'co_authors' => ['leila.benchekroun@student.ma'],
                'category' => 'Politique publique',
                'tags' => ['Protection sociale', 'Participation citoyenne', 'Finances publiques'],
                'status' => 'published',
                'publish_date' => $reference->subDays(58),
                'views_count' => 1014,
                'abstract' => 'Une analyse des frictions administratives et territoriales qui empêchent les dispositifs sociaux de produire leurs effets jusqu’au niveau local.',
                'content' => implode("\n\n", [
                    'Les réformes sociales sont généralement pensées en termes d’architecture nationale: ciblage, financement, gouvernance, plateformes numériques. Mais la qualité réelle de mise en œuvre dépend souvent d’un dernier kilomètre institutionnel: guichets, intermédiation locale, accompagnement des bénéficiaires et coordination entre administrations.',
                    'Quand ce dernier kilomètre est sous-estimé, les politiques produisent un paradoxe classique: elles sont mieux financées, mieux affichées, mais pas nécessairement mieux vécues. Les retards, la complexité documentaire et les trous de coordination entament la confiance et réduisent le taux d’accès effectif.',
                    'Il faut donc sortir d’une opposition stérile entre réforme nationale et action locale. Les dispositifs robustes combinent standards nationaux, marges d’adaptation territoriales, indicateurs d’usage et retours d’expérience remontés rapidement au centre.',
                ]),
                'ai_summary' => 'Le succès de la protection sociale dépend de la qualité du dernier kilomètre administratif et territorial.',
                'ai_keywords' => ['protection sociale', 'mise en œuvre', 'guichets', 'territoires'],
            ],
            [
                'title' => 'Fiscalité locale et investissement communal: retisser le lien entre ressource et service',
                'author' => 'ayoub.fassi@thinktank.ma',
                'co_authors' => ['ibrahim.saad@thinktank.ma'],
                'category' => 'Politique publique',
                'tags' => ['Finances publiques', 'Villes intermédiaires', 'Participation citoyenne'],
                'status' => 'under_review',
                'publish_date' => null,
                'views_count' => 0,
                'abstract' => 'Document de travail sur les marges de manœuvre fiscales des communes et les leviers de crédibilisation de l’investissement local.',
                'content' => implode("\n\n", [
                    'Cette version de travail examine les tensions entre autonomie fiscale locale, soutenabilité politique de l’impôt et lisibilité des contreparties en services.',
                    'Elle propose une méthode de lecture budgétaire destinée aux décideurs locaux, avec un accent mis sur les temporalités d’investissement et les attentes citoyennes.',
                ]),
                'ai_summary' => null,
                'ai_keywords' => ['fiscalité locale', 'investissement communal'],
            ],
            [
                'title' => 'Atelier interne: protocole de veille collaborative sur les risques industriels',
                'author' => 'karim.za@thinktank.ma',
                'co_authors' => ['omar.tazi@student.ma'],
                'category' => 'Technologie',
                'tags' => ['Industrie', 'Innovation publique', 'IA générative'],
                'status' => 'draft',
                'publish_date' => null,
                'views_count' => 0,
                'abstract' => 'Brouillon interne destiné à structurer les routines de veille et de qualification rapide des alertes industrielles.',
                'content' => implode("\n\n", [
                    'Ce brouillon documente une méthode d’analyse interne pour agréger les signaux faibles, les alertes sectorielles et les notes de cadrage transmises par les équipes.',
                    'Le texte n’est pas destiné à publication en l’état et sert de base à un protocole de travail.',
                ]),
                'ai_summary' => null,
                'ai_keywords' => ['veille', 'risques industriels'],
            ],
        ];

        foreach ($publications as $data) {
            $publication = Publication::create([
                'title' => $data['title'],
                'slug' => Str::slug($data['title']),
                'abstract' => $data['abstract'],
                'content' => $data['content'],
                'author_id' => $users[$data['author']]->id,
                'category_id' => $categories[$data['category']]->id,
                'status' => $data['status'],
                'publish_date' => $data['publish_date'],
                'views_count' => $data['views_count'],
                'cover_image' => null,
                'file_attachment' => null,
                'ai_summary' => $data['ai_summary'],
                'ai_keywords' => $data['ai_keywords'],
                'created_at' => $data['publish_date'] ?? $reference->subDays(3),
                'updated_at' => $reference,
            ]);

            $publication->tags()->sync(
                collect($data['tags'])->map(fn (string $name) => $tags[$name]->id)->all()
            );

            $publication->coAuthors()->sync(
                collect($data['co_authors'])->map(fn (string $email) => $users[$email]->id)->all()
            );
        }
    }
}
