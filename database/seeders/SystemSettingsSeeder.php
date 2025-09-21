<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class SystemSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
       $settings = [
            // Paramètres entreprise
            ['key' => 'company_name', 'value' => 'DYM Manufacture', 'type' => 'string', 'description' => 'Nom de l\'entreprise','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'company_address', 'value' => 'Zone Industrielle de Yopougon, Abidjan, Côte d\'Ivoire', 'type' => 'string', 'description' => 'Adresse de l\'entreprise','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'company_phone', 'value' => '+225 20 24 85 69', 'type' => 'string', 'description' => 'Téléphone principal','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'company_email', 'value' => 'contact@dym.ci', 'type' => 'string', 'description' => 'Email de contact','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'company_website', 'value' => 'https://dym.ci', 'type' => 'string', 'description' => 'Site web','category' => 'company','display_name' => 'nom affichage'],
            
            // Paramètres TVA et taxes
            ['key' => 'vat_rate', 'value' => '18', 'type' => 'decimal', 'description' => 'Taux de TVA en %','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'currency', 'value' => 'FCFA', 'type' => 'string', 'description' => 'Devise','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'currency_symbol', 'value' => 'FCFA', 'type' => 'string', 'description' => 'Symbole monétaire','category' => 'company','display_name' => 'nom affichage'],
            
            // Paramètres laser
            ['key' => 'laser_cost_per_second', 'value' => '10', 'type' => 'decimal', 'description' => 'Coût laser par seconde en FCFA','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'sheet_standard_format', 'value' => '1m × 2m', 'type' => 'string', 'description' => 'Format standard des feuilles','category' => 'company','display_name' => 'nom affichage'],
            
            // Paramètres devis
            ['key' => 'quote_validity_days', 'value' => '30', 'type' => 'integer', 'description' => 'Validité des devis en jours','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'quote_number_prefix', 'value' => 'DV', 'type' => 'string', 'description' => 'Préfixe numéros de devis','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'quote_auto_increment', 'value' => '1', 'type' => 'integer', 'description' => 'Numérotation automatique','category' => 'company','display_name' => 'nom affichage'],
            
            // Paramètres notifications
            ['key' => 'notification_email', 'value' => 'notifications@dym.ci', 'type' => 'string', 'description' => 'Email pour notifications','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'quote_creation_notification', 'value' => 'true', 'type' => 'boolean', 'description' => 'Notifier création devis','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'dxf_upload_notification', 'value' => 'true', 'type' => 'boolean', 'description' => 'Notifier upload DXF','category' => 'company','display_name' => 'nom affichage'],
            
            // Paramètres système
            ['key' => 'system_timezone', 'value' => 'Africa/Abidjan', 'type' => 'string', 'description' => 'Fuseau horaire système','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'backup_frequency', 'value' => 'daily', 'type' => 'string', 'description' => 'Fréquence des sauvegardes','category' => 'company','display_name' => 'nom affichage'],
            ['key' => 'maintenance_mode', 'value' => 'false', 'type' => 'boolean', 'description' => 'Mode maintenance','category' => 'company','display_name' => 'nom affichage'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::create($setting);
        }
    }
}
