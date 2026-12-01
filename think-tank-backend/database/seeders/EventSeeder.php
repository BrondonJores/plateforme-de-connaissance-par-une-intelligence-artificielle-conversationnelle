<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $reference = CarbonImmutable::create(2026, 4, 1, 9, 0, 0, 'Africa/Casablanca');
        $users = User::query()->get()->keyBy('email');

        $events = [
            [
                'title' => 'Forum de Rabat 2026: souveraineté énergétique et chaîne industrielle',
                'description' => 'Une journée de panels publics consacrée aux arbitrages industriels, énergétiques et territoriaux autour de la décarbonation. La programmation alterne séances plénières, discussion technique sur les réseaux et table ronde finale sur les effets territoriaux des investissements.',
                'event_type' => 'conference',
                'location' => 'Bibliothèque nationale, Rabat',
                'meeting_link' => null,
                'start_datetime' => $reference->addDays(14)->setTime(9, 30),
                'end_datetime' => $reference->addDays(14)->setTime(18, 0),
                'organizer' => 'admin@thinktank.ma',
                'max_participants' => 260,
                'participants' => [
                    ['email' => 'yasmine.el@thinktank.ma', 'status' => 'registered'],
                    ['email' => 'karim.za@thinktank.ma', 'status' => 'registered'],
                    ['email' => 'sarah.mansouri@student.ma', 'status' => 'registered'],
                    ['email' => 'nora.belhadj@thinktank.ma', 'status' => 'registered'],
                    ['email' => 'tariq.idrissi@thinktank.ma', 'status' => 'registered'],
                ],
            ],
            [
                'title' => 'Webinaire: IA générative et administrations responsables',
                'description' => 'Session en ligne sur la conception des cas d’usage, la protection des données et les gains réalistes pour les équipes publiques. Le webinaire inclut une démonstration, une séquence de questions-réponses et un retour d’expérience sur les limites observées en environnement administratif.',
                'event_type' => 'webinar',
                'location' => 'En ligne',
                'meeting_link' => 'https://meet.thinktank.ma/generative-public-sector',
                'start_datetime' => $reference->addDays(6)->setTime(17, 0),
                'end_datetime' => $reference->addDays(6)->setTime(18, 30),
                'organizer' => 'omar.tazi@student.ma',
                'max_participants' => 180,
                'participants' => [
                    ['email' => 'amina.elmoukri@thinktank.ma', 'status' => 'registered'],
                    ['email' => 'mehdi.khalil@student.ma', 'status' => 'registered'],
                    ['email' => 'salma.guest@example.com', 'status' => 'registered'],
                ],
            ],
            [
                'title' => 'Atelier de Casablanca: finance climat et projets bancables',
                'description' => 'Atelier de travail avec chercheurs, investisseurs et collectivités pour identifier les verrous de montage des projets climatiques. L’objectif est de sortir avec une grille commune sur la bancabilité, le partage des risques et les conditions de passage à l’échelle.',
                'event_type' => 'workshop',
                'location' => 'Technopark, Casablanca',
                'meeting_link' => null,
                'start_datetime' => $reference->addDays(20)->setTime(10, 0),
                'end_datetime' => $reference->addDays(20)->setTime(16, 0),
                'organizer' => 'sarah.mansouri@student.ma',
                'max_participants' => 60,
                'participants' => [
                    ['email' => 'admin@thinktank.ma', 'status' => 'registered'],
                    ['email' => 'nora.belhadj@thinktank.ma', 'status' => 'registered'],
                    ['email' => 'ayoub.fassi@thinktank.ma', 'status' => 'registered'],
                ],
            ],
            [
                'title' => 'Débat public: eau, agriculture et justice territoriale',
                'description' => 'Débat ouvert autour des arbitrages de bassin, de l’usage agricole et des attentes des territoires urbains. Le format est pensé comme une confrontation argumentée entre acteurs de terrain, chercheurs et responsables locaux.',
                'event_type' => 'debate',
                'location' => 'Institut français, Fès',
                'meeting_link' => null,
                'start_datetime' => $reference->addDays(28)->setTime(18, 30),
                'end_datetime' => $reference->addDays(28)->setTime(20, 30),
                'organizer' => 'yasmine.el@thinktank.ma',
                'max_participants' => 120,
                'participants' => [
                    ['email' => 'leila.benchekroun@student.ma', 'status' => 'registered'],
                    ['email' => 'ibrahim.saad@thinktank.ma', 'status' => 'registered'],
                    ['email' => 'amina.elmoukri@thinktank.ma', 'status' => 'registered'],
                ],
            ],
            [
                'title' => 'Petit-déjeuner stratégique: ports, industrie et compétitivité régionale',
                'description' => 'Rencontre fermée avec opérateurs, chercheurs et décideurs sur les goulots logistiques et l’industrialisation. La discussion porte sur les chaînes d’approvisionnement critiques, les saturations de capacité et les marges d’action les plus rapides.',
                'event_type' => 'conference',
                'location' => 'Tanger Tech Hub, Tanger',
                'meeting_link' => null,
                'start_datetime' => $reference->subDays(10)->setTime(8, 30),
                'end_datetime' => $reference->subDays(10)->setTime(11, 30),
                'organizer' => 'tariq.idrissi@thinktank.ma',
                'max_participants' => 45,
                'participants' => [
                    ['email' => 'karim.za@thinktank.ma', 'status' => 'attended'],
                    ['email' => 'admin@thinktank.ma', 'status' => 'attended'],
                    ['email' => 'mehdi.khalil@student.ma', 'status' => 'absent'],
                ],
            ],
            [
                'title' => 'Webinaire passé: diplômés, orientation et premier emploi',
                'description' => 'Restitution d’une enquête sur la transition études-emploi et discussion avec les établissements partenaires. La séance confronte les diagnostics quantitatifs aux retours d’expérience des responsables d’orientation et des jeunes diplômés.',
                'event_type' => 'webinar',
                'location' => 'En ligne',
                'meeting_link' => 'https://meet.thinktank.ma/first-job-transition',
                'start_datetime' => $reference->subDays(22)->setTime(16, 0),
                'end_datetime' => $reference->subDays(22)->setTime(17, 30),
                'organizer' => 'amina.elmoukri@thinktank.ma',
                'max_participants' => 140,
                'participants' => [
                    ['email' => 'sarah.mansouri@student.ma', 'status' => 'attended'],
                    ['email' => 'leila.benchekroun@student.ma', 'status' => 'attended'],
                    ['email' => 'salma.guest@example.com', 'status' => 'absent'],
                ],
            ],
        ];

        foreach ($events as $data) {
            $event = Event::create([
                'title' => $data['title'],
                'description' => $data['description'],
                'event_type' => $data['event_type'],
                'location' => $data['location'],
                'meeting_link' => $data['meeting_link'],
                'start_datetime' => $data['start_datetime'],
                'end_datetime' => $data['end_datetime'],
                'organizer_id' => $users[$data['organizer']]->id,
                'max_participants' => $data['max_participants'],
                'created_at' => $data['start_datetime']->subWeeks(2),
                'updated_at' => $reference,
            ]);

            $event->participants()->sync(
                collect($data['participants'])->mapWithKeys(function (array $participant) use ($users, $reference): array {
                    return [
                        $users[$participant['email']]->id => [
                            'registration_date' => $reference->subDays(random_int(2, 30)),
                            'attendance_status' => $participant['status'],
                        ],
                    ];
                })->all()
            );
        }
    }
}
