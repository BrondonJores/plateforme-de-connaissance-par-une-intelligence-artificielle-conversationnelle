<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Role::query()->pluck('id', 'name');
        $password = Hash::make('password123');

        $users = [
            [
                'email' => 'admin@thinktank.ma',
                'username' => 'admin',
                'first_name' => 'Ahmed',
                'last_name' => 'Benali',
                'bio' => 'Fondateur du laboratoire d’idées, il pilote les orientations stratégiques, les partenariats et la ligne éditoriale du think tank.',
                'specialization' => 'Politiques publiques et diplomatie économique',
                'role' => 'admin',
                'status' => 'active',
            ],
            [
                'email' => 'yasmine.el@thinktank.ma',
                'username' => 'yasmine.el',
                'first_name' => 'Yasmine',
                'last_name' => 'El Amrani',
                'bio' => 'Chercheuse senior en politiques sociales, elle coordonne les débats publics et les publications à forte dimension territoriale.',
                'specialization' => 'Sociologie urbaine et cohésion sociale',
                'role' => 'moderator',
                'status' => 'active',
            ],
            [
                'email' => 'karim.za@thinktank.ma',
                'username' => 'karim.za',
                'first_name' => 'Karim',
                'last_name' => 'Zaidi',
                'bio' => 'Économiste et modérateur éditorial, il suit les programmes liés à l’investissement, à l’emploi et aux transitions productives.',
                'specialization' => 'Économie industrielle et emploi',
                'role' => 'moderator',
                'status' => 'active',
            ],
            [
                'email' => 'meryem.haddadi@thinktank.ma',
                'username' => 'meryem_h',
                'first_name' => 'Meryem',
                'last_name' => 'Haddadi',
                'bio' => 'Responsable programmation, elle organise les séquences publiques, les ateliers de restitution et la coordination avec les partenaires.',
                'specialization' => 'Programmation événementielle et partenariats',
                'role' => 'moderator',
                'status' => 'active',
            ],
            [
                'email' => 'sarah.mansouri@student.ma',
                'username' => 'sarah_m',
                'first_name' => 'Sarah',
                'last_name' => 'Mansouri',
                'bio' => 'Analyste junior, elle documente les chaînes de valeur vertes et la mobilisation du capital patient dans les territoires industriels.',
                'specialization' => 'Économie verte et financement climatique',
                'role' => 'member',
                'status' => 'active',
            ],
            [
                'email' => 'mehdi.khalil@student.ma',
                'username' => 'mehdi_k',
                'first_name' => 'Mehdi',
                'last_name' => 'Khalil',
                'bio' => 'Doctorant associé, il travaille sur les relations euro-méditerranéennes, les chaînes d’interdépendance et la diplomatie énergétique.',
                'specialization' => 'Relations internationales et sécurité régionale',
                'role' => 'member',
                'status' => 'active',
            ],
            [
                'email' => 'leila.benchekroun@student.ma',
                'username' => 'leila_b',
                'first_name' => 'Leila',
                'last_name' => 'Benchekroun',
                'bio' => 'Chargée d’études sur la participation citoyenne, elle alimente les enquêtes de terrain et les synthèses sur l’action publique locale.',
                'specialization' => 'Participation citoyenne et politiques de genre',
                'role' => 'member',
                'status' => 'active',
            ],
            [
                'email' => 'omar.tazi@student.ma',
                'username' => 'omar_t',
                'first_name' => 'Omar',
                'last_name' => 'Tazi',
                'bio' => 'Ingénieur de recherche, il conçoit des dispositifs d’analyse textuelle, des outils de veille et des pipelines d’assistance à la recherche.',
                'specialization' => 'Intelligence artificielle et gouvernance des données',
                'role' => 'member',
                'status' => 'active',
            ],
            [
                'email' => 'nora.belhadj@thinktank.ma',
                'username' => 'nora_belhadj',
                'first_name' => 'Nora',
                'last_name' => 'Belhadj',
                'bio' => 'Experte associée en énergie, elle suit les corridors électriques, les risques d’approvisionnement et les arbitrages d’investissement.',
                'specialization' => 'Transition énergétique et réseaux',
                'role' => 'member',
                'status' => 'active',
            ],
            [
                'email' => 'tariq.idrissi@thinktank.ma',
                'username' => 'tariq_idrissi',
                'first_name' => 'Tariq',
                'last_name' => 'Idrissi',
                'bio' => 'Spécialiste des mobilités et de la logistique, il observe la performance portuaire, les flux régionaux et les politiques d’infrastructure.',
                'specialization' => 'Logistique, ports et chaînes d’approvisionnement',
                'role' => 'member',
                'status' => 'active',
            ],
            [
                'email' => 'amina.elmoukri@thinktank.ma',
                'username' => 'amina_elm',
                'first_name' => 'Amina',
                'last_name' => 'El Moukri',
                'bio' => 'Chercheuse en éducation, elle travaille sur les trajectoires d’apprentissage, l’orientation et l’employabilité des diplômés.',
                'specialization' => 'Éducation, compétences et jeunesse',
                'role' => 'member',
                'status' => 'active',
            ],
            [
                'email' => 'ibrahim.saad@thinktank.ma',
                'username' => 'ibrahim_saad',
                'first_name' => 'Ibrahim',
                'last_name' => 'Saad',
                'bio' => 'Consultant associé, il éclaire les sujets liés aux villes intermédiaires, à l’habitat et aux services urbains de base.',
                'specialization' => 'Politiques urbaines et aménagement',
                'role' => 'member',
                'status' => 'active',
            ],
            [
                'email' => 'ayoub.fassi@thinktank.ma',
                'username' => 'ayoub_f',
                'first_name' => 'Ayoub',
                'last_name' => 'Fassi',
                'bio' => 'Chargé de recherche invité, il intervient sur la fiscalité locale et les modèles de financement des services collectifs.',
                'specialization' => 'Finances publiques territoriales',
                'role' => 'member',
                'status' => 'active',
            ],
            [
                'email' => 'salma.guest@example.com',
                'username' => 'salma_guest',
                'first_name' => 'Salma',
                'last_name' => 'Ouali',
                'bio' => 'Profil invité utilisé pour les parcours de lecture publics et les démonstrations de consultation simple.',
                'specialization' => 'Observation citoyenne',
                'role' => 'guest',
                'status' => 'inactive',
            ],
        ];

        foreach ($users as $attributes) {
            $roleName = $attributes['role'];
            unset($attributes['role']);

            $user = User::updateOrCreate(
                ['email' => $attributes['email']],
                [
                    ...$attributes,
                    'password' => $password,
                    'email_verified_at' => now(),
                    'role_id' => $roles[$roleName] ?? null,
                ],
            );

            $user->syncRoles([$roleName]);
        }
    }
}
