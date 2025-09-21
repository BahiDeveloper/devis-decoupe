<?php

namespace App\Helpers;

use App\Models\CompanyInfo;
use Illuminate\Support\Facades\Cache;

class CompanyHelper
{
    /**
     * Récupérer les informations d'entreprise (avec cache)
     */
    public static function get()
    {
        return Cache::remember('company_info', 3600, function () {
            return CompanyInfo::get();
        });
    }

    /**
     * Récupérer le nom de l'entreprise
     */
    public static function name()
    {
        return static::get()->name;
    }

    /**
     * Récupérer l'email de l'entreprise
     */
    public static function email()
    {
        return static::get()->email;
    }

    /**
     * Récupérer le téléphone de l'entreprise
     */
    public static function phone()
    {
        return static::get()->phone;
    }

    /**
     * Récupérer l'adresse complète formatée
     */
    public static function address()
    {
        return static::get()->full_address;
    }

    /**
     * Récupérer l'URL du logo
     */
    public static function logoUrl()
    {
        return static::get()->logo_url;
    }

    /**
     * Récupérer le taux de TVA
     */
    public static function tvaRate()
    {
        return static::get()->tva_rate;
    }

    /**
     * Récupérer les jours de validité des devis
     */
    public static function quoteValidityDays()
    {
        return static::get()->quote_validity_days;
    }

    /**
     * Calculer la date de validité d'un devis
     */
    public static function getQuoteValidityDate($startDate = null)
    {
        return static::get()->getQuoteValidityDate($startDate);
    }

    /**
     * Récupérer toutes les infos pour les documents
     */
    public static function forDocuments()
    {
        return static::get()->getForDocuments();
    }

    /**
     * Vider le cache des informations d'entreprise
     */
    public static function clearCache()
    {
        Cache::forget('company_info');
    }
}

// Créer aussi une fonction globale pour faciliter l'accès
if (!function_exists('company')) {
    function company($key = null)
    {
        $company = CompanyHelper::get();
        
        if ($key) {
            return $company->{$key} ?? null;
        }
        
        return $company;
    }
}
