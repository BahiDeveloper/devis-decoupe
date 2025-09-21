<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CompanyInfo extends Model
{
    protected $table = 'company_info';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'phone_1',
        'address',
        'postal_code',
        'city',
        'country',
        'website',
        'logo_path',
        'siret',
        // 'tva_number',
        'quote_prefix',
        'tva_rate',
        'quote_validity_days',
        'slogan',
        'mot_remerciement',
        'notes_laser',
        'laser_cost_per_second'
    ];

    /**
     * Récupérer les informations de l'entreprise (singleton pattern)
     */
    public static function get()
    {
        return static::first() ?? static::create([
            'name' => 'DYM Manufacture',
            'country' => 'France'
        ]);
    }

    /**
     * Mettre à jour les informations de l'entreprise
     */
    public static function updateInfo(array $data)
    {
        $company = static::get();
        return $company->update($data);
    }

    /**
     * Obtenir l'URL complète du logo
     */
    // public function getLogoUrlAttribute()
    // {
    //     if (!$this->logo_path) {
    //         return null;
    //     }

    //     return Storage::url($this->logo_path);
    // }
    // public function getLogoUrlAttribute()
    // {
    //     return $this->logo_path 
    //         ? Storage::disk('public')->url($this->logo_path)
    //         : null;
    // }


    /**
     * Obtenir l'URL complète du logo
     */
    public function getLogoUrlAttribute()
    {
        if (!$this->logo_path) {
            return null;
        }

        // 🔧 SOLUTION : Utiliser asset() au lieu de Storage::url()
        return asset('storage/' . $this->logo_path);
    }

    /**
     * Obtenir l'adresse complète formatée
     */
    public function getFullAddressAttribute()
    {
        $parts = array_filter([
            $this->address,
            $this->postal_code . ' ' . $this->city,
            $this->country
        ]);

        return implode("\n", $parts);
    }

    /**
     * Vérifier si les informations essentielles sont remplies
     */
    public function isComplete()
    {
        return !empty($this->name) && 
               !empty($this->email) && 
               !empty($this->phone) && 
               !empty($this->address);
    }

    /**
     * Obtenir les informations pour les devis/factures
     */
    public function getForDocuments()
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'phone_1' => $this->phone_1,
            'address' => $this->full_address,
            'logo_url' => $this->logo_url,
            'siret' => $this->siret,
            'tva_rate' => $this->tva_rate,
            'website' => $this->website,
            'quote_validity_days' => $this->quote_validity_days,
        ];
    }

    /**
     * Calculer la date de validité d'un devis
     */
    public function getQuoteValidityDate($startDate = null)
    {
        $startDate = $startDate ?? now();
        return $startDate->addDays($this->quote_validity_days);
    }

    /**
     * Obtenir le taux de TVA formaté
     */
    public function getFormattedTvaRateAttribute()
    {
        return number_format($this->tva_rate, 2) . '%';
    }
}