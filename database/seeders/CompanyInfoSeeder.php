<?php

namespace Database\Seeders;

use App\Models\CompanyInfo;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompanyInfoSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        $this->command->info('🏢 Configuration des informations d\'entreprise...');

        // Vérifier si des données existent déjà
        $existing = CompanyInfo::first();
        
        if ($existing) {
            $this->command->warn('⚠️  Les informations d\'entreprise existent déjà.');
            $this->displaySummary($existing->toArray());
            $this->command->line('💡 Pour les modifier : /company-info/edit');
            return;
        }

        // Essayer de migrer depuis system_settings
        $migratedData = $this->tryMigrateFromSystemSettings();
        
        if (!empty($migratedData)) {
            CompanyInfo::create($migratedData);
            $this->command->info('✅ Informations migrées depuis system_settings');
            $this->displaySummary($migratedData);
        } else {
            // Créer avec des données par défaut
            $defaultData = $this->createDefault();
            CompanyInfo::create($defaultData);
            $this->command->info('✅ Informations d\'entreprise créées avec les valeurs par défaut');
            $this->command->warn('💡 Pensez à les compléter via /company-info/edit');
        }
    }

    /**
     * Essayer de migrer depuis system_settings
     */
    private function tryMigrateFromSystemSettings(): array
    {
        if (!DB::getSchemaBuilder()->hasTable('system_settings')) {
            return [];
        }

        $this->command->line('🔄 Recherche des données dans system_settings...');

        // Mapping des anciennes clés vers les nouveaux champs
        $mapping = [
            'company_name' => 'name',
            'company_email' => 'email',
            'company_phone' => 'phone',
            'company_address' => 'address',
            'company_postal_code' => 'postal_code',
            'company_city' => 'city',
            'company_country' => 'country',
            'company_website' => 'website',
            'company_logo' => 'logo_path',
            'company_logo_path' => 'logo_path',
            'company_siret' => 'siret',
            'company_tva' => 'tva_number',
            'company_tva_number' => 'tva_number',
            // Variantes possibles
            'entreprise_nom' => 'name',
            'entreprise_email' => 'email',
            'entreprise_telephone' => 'phone',
            'entreprise_adresse' => 'address',
        ];

        $data = [];
        $found = 0;
        
        foreach ($mapping as $oldKey => $newField) {
            try {
                $setting = SystemSetting::where('key', $oldKey)->first();
                if ($setting && !empty($setting->value)) {
                    $data[$newField] = $setting->value;
                    $found++;
                    $this->command->line("  ✓ {$oldKey} → {$newField}");
                }
            } catch (\Exception $e) {
                // Ignorer les erreurs de requête
                continue;
            }
        }

        if ($found > 0) {
            $this->command->info("📦 {$found} paramètre(s) trouvé(s) et migré(s)");
            return $data;
        }

        $this->command->line('ℹ️  Aucun paramètre d\'entreprise trouvé dans system_settings');
        return [];
    }

    /**
     * Créer avec des données par défaut
     */
    private function createDefault(): array
    {
        return [
            'name' => 'DYM Manufacture',
            'email' => null,
            'phone' => null,
            'address' => null,
            'postal_code' => null,
            'city' => null,
            'country' => 'France',
            'website' => null,
            'logo_path' => null,
            'siret' => null,
            'tva_number' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Afficher un résumé des données créées
     */
    private function displaySummary(array $data): void
    {
        $this->command->line('');
        $this->command->line('📋 Résumé des informations d\'entreprise :');
        $this->command->line('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        $summary = [
            ['Nom', $data['name'] ?? 'Non défini'],
            ['Email', $data['email'] ?? 'Non défini'],
            ['Téléphone', $data['phone'] ?? 'Non défini'],
            ['Adresse', $data['address'] ?? 'Non définie'],
            ['Code postal', $data['postal_code'] ?? 'Non défini'],
            ['Ville', $data['city'] ?? 'Non définie'],
            ['Pays', $data['country'] ?? 'Non défini'],
            ['Site web', $data['website'] ?? 'Non défini'],
            ['SIRET', $data['siret'] ?? 'Non défini'],
            ['TVA', $data['tva_number'] ?? 'Non défini'],
            ['Logo', !empty($data['logo_path']) ? '✅ Défini' : '❌ Non défini'],
        ];

        foreach ($summary as [$label, $value]) {
            $this->command->line(sprintf('  %-12s : %s', $label, $value));
        }

        $this->command->line('');

        // Vérifier si le profil est complet
        $required = ['name', 'email', 'phone', 'address'];
        $missing = array_filter($required, fn($field) => empty($data[$field]));

        if (empty($missing)) {
            $this->command->info('✅ Profil d\'entreprise complet !');
        } else {
            $this->command->warn('⚠️  Champs manquants : ' . implode(', ', $missing));
            $this->command->line('💡 Complétez via : php artisan serve puis /company-info/edit');
        }
    }
}
