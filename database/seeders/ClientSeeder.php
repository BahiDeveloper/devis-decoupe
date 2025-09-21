<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class ClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clients = [
            [
                'name' => 'Jean Marc Oliver',
                'company_name' => 'SODECI',
                'client_code' => 'CLI-001',
                'email' => 'contact@sodeci.ci',
                'phone' => '+225 20 21 22 23',
                'mobile' => '+225 07 12 34 56',
                'address' => '01 BP 1843 Abidjan 01',
                'city' => 'Abidjan',
                'postal_code' => '01',
                'country' => 'Côte d\'Ivoire',
                // 'industry' => 'Eau et Assainissement',
                // 'contact_person' => 'Mme Adjoua KOFFI',
                'credit_limit' => 5000000,
                'payment_days' => 30,
                'notes' => 'Client privilégié - Entreprise publique',
                'active' => true,
                // 'preferred_sheet_mode' => 'dym'
            ],
            [
                'name' => 'Gilbert Ravière',
                'company_name' => 'CIE Côte d\'Ivoire',
                'client_code' => 'CLI-002',
                'email' => 'info@cie.ci',
                'phone' => '+225 20 24 25 26',
                'mobile' => '+225 05 67 89 01',
                'address' => 'Avenue Christiani, Treichville',
                'city' => 'Abidjan',
                'postal_code' => '01',
                'country' => 'Côte d\'Ivoire',
                // 'industry' => 'Électricité',
                // 'contact_person' => 'M. Konan ASSI',
                'credit_limit' => 8000000,
                'payment_days' => 45,
                'notes' => 'Gros volumes - Négociation tarifaire',
                'active' => true,
                // 'preferred_sheet_mode' => 'client'
            ],
            [
                'name' => 'Gerard Lacroix',
                'company_name' => 'ORANGE Côte d\'Ivoire',
                'client_code' => 'CLI-003',
                'email' => 'pro@orange.ci',
                'phone' => '+225 20 27 28 29',
                'mobile' => '+225 07 98 76 54',
                'address' => 'Immeuble ORANGE, Plateau',
                'city' => 'Abidjan',
                'postal_code' => '01',
                'country' => 'Côte d\'Ivoire',
                // 'industry' => 'Télécommunications',
                // 'contact_person' => 'Mlle Marie DIALLO',
                'credit_limit' => 3000000,
                'payment_days' => 30,
                'notes' => 'Projets infrastructure télécoms',
                'active' => true,
                // 'preferred_sheet_mode' => 'dym'
            ],
            [
                'name' => 'Hussen Ben Pavat',
                'company_name' => 'NESTLÉ Côte d\'Ivoire',
                'client_code' => 'CLI-004',
                'email' => 'purchase@nestle.ci',
                'phone' => '+225 20 30 31 32',
                'mobile' => '+225 01 23 45 67',
                'address' => 'Zone industrielle de Yopougon',
                'city' => 'Abidjan',
                'postal_code' => '01',
                'country' => 'Côte d\'Ivoire',
                // 'industry' => 'Agroalimentaire',
                // 'contact_person' => 'M. François KOUASSI',
                'credit_limit' => 2500000,
                'payment_days' => 60,
                'notes' => 'Équipements inox alimentaire uniquement',
                'active' => true,
                // 'preferred_sheet_mode' => 'dym'
            ],
            [
                'name' => 'Monique Lougoche',
                'company_name' => 'SONIBANK',
                'client_code' => 'CLI-005',
                'email' => 'facilities@sonibank.ci',
                'phone' => '+225 20 33 34 35',
                'mobile' => '+225 09 87 65 43',
                'address' => 'Avenue Nogues, Plateau',
                'city' => 'Abidjan',
                'postal_code' => '01',
                'country' => 'Côte d\'Ivoire',
                // 'industry' => 'Services Bancaires',
                // 'contact_person' => 'M. Désiré BAMBA',
                'credit_limit' => 1500000,
                'payment_days' => 30,
                'notes' => 'Équipements de sécurité et mobilier',
                'active' => true,
                // 'preferred_sheet_mode' => 'client'
            ],
            [
                'name' => 'BOLLORÉ',
                'company_name' => 'BOLLORÉ Transport & Logistics',
                'client_code' => 'CLI-006',
                'email' => 'logistics@bollore.com',
                'phone' => '+225 20 36 37 38',
                'mobile' => '+225 05 12 34 56',
                'address' => 'Port Autonome d\'Abidjan',
                'city' => 'Abidjan',
                'postal_code' => '01',
                'country' => 'Côte d\'Ivoire',
                // 'industry' => 'Transport et Logistique',
                // 'contact_person' => 'Mme Awa TOURÉ',
                'credit_limit' => 4000000,
                'payment_days' => 45,
                'notes' => 'Pièces containers et équipements portuaires',
                'active' => true,
                // 'preferred_sheet_mode' => 'dym'
            ]
        ];

        foreach ($clients as $clientData) {
            Client::create($clientData);
        }
    }
}
