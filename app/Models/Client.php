<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'client_code',
        'company_name',
        'contact_name',
        'email',
        'phone',
        'mobile',
        'address',
        'city',
        'postal_code',
        'country',
        'client_type',
        'tax_number',
        'credit_limit',
        'payment_days',
        'discount_rate',
        'active',
        'email_notifications',
        'notes'
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'payment_days' => 'integer',
        'discount_rate' => 'decimal:2',
        'active' => 'boolean',
        'email_notifications' => 'boolean'
    ];

    protected $attributes = [
        'client_type' => 'entreprise',
        'country' => 'Côte d\'Ivoire',
        'payment_days' => 30,
        'discount_rate' => 0,
        'active' => true,
        'email_notifications' => true
    ];

    // =============================================================================
    // RELATIONS
    // =============================================================================

    /**
     * Devis du client
     */
    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class)->orderBy('created_at', 'desc');
    }

    /**
     * Devis actifs (non annulés)
     */
    public function activeQuotes(): HasMany
    {
        return $this->quotes()->whereNotIn('status', ['annule', 'expire']);
    }

    // =============================================================================
    // SCOPES
    // =============================================================================

    /**
     * Scope pour clients actifs
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }
    

    /**
     * Scope par type de client
     */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('client_type', $type);
    }

    /**
     * Scope pour recherche
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where('company_name', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%")
                    ->orWhere('client_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
    }

    /**
     * Scope par ville
     */
    public function scopeByCity(Builder $query, string $city): Builder
    {
        return $query->where('city', $city);
    }

    // =============================================================================
    // ACCESSORS & MUTATORS
    // =============================================================================

    /**
     * Nom complet du client
     */
    public function getFullNameAttribute(): string
    {
        return $this->contact_name 
            ? "{$this->company_name} ({$this->contact_name})"
            : $this->company_name;
    }

    /**
     * Type de client lisible
     */
    public function getClientTypeLabelAttribute(): string
    {
        return match($this->client_type) {
            'particulier' => 'Particulier',
            'entreprise' => 'Entreprise',
            'administration' => 'Administration',
            default => ucfirst($this->client_type)
        };
    }

    /**
     * Crédit formaté
     */
    public function getFormattedCreditLimitAttribute(): string
    {
        return number_format($this->credit_limit, 0, ',', ' ') . ' FCFA';
    }

    /**
     * Adresse complète
     */
    public function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address,
            $this->postal_code,
            $this->city,
            $this->country
        ]);
        
        return implode(', ', $parts);
    }

    // =============================================================================
    // MÉTHODES MÉTIER
    // =============================================================================

    /**
     * Génère un code client unique
     */
    public static function generateClientCode(): string
    {
        $year = now()->year;
        $lastClient = static::where('client_code', 'like', "CL{$year}%")
                           ->orderBy('client_code', 'desc')
                           ->first();

        if ($lastClient) {
            $lastNumber = (int) substr($lastClient->client_code, -4);
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return "CL{$year}{$newNumber}";
    }

    /**
     * Statistiques du client
     */
    public function getStats(): array
    {
        $quotes = $this->quotes;
        
        return [
            'total_quotes' => $quotes->count(),
            'provisional_quotes' => $quotes->where('status', 'provisoire')->count(),
            'definitive_quotes' => $quotes->whereIn('status', ['definitif', 'envoye', 'accepte'])->count(),
            'accepted_quotes' => $quotes->where('status', 'accepte')->count(),
            'total_amount' => $quotes->sum('total_ttc'),
            'accepted_amount' => $quotes->where('status', 'accepte')->sum('total_ttc'),
            'average_quote_value' => $quotes->count() > 0 ? $quotes->avg('total_ttc') : 0,
            'last_quote_date' => $quotes->first()?->created_at
        ];
    }

    /**
     * Vérifie si le client peut avoir un nouveau devis
     */
    public function canCreateQuote(): array
    {
        $result = ['can_create' => true, 'reasons' => []];

        if (!$this->active) {
            $result['can_create'] = false;
            $result['reasons'][] = 'Client inactif';
        }

        // Vérifier la limite de crédit si configurée
        if ($this->credit_limit > 0) {
            $pendingAmount = $this->quotes()
                                 ->whereIn('status', ['envoye', 'accepte'])
                                 ->sum('total_ttc');
            
            if ($pendingAmount >= $this->credit_limit) {
                $result['can_create'] = false;
                $result['reasons'][] = 'Limite de crédit atteinte';
            }
        }

        return $result;
    }

    /**
     * Obtient le dernier devis du client
     */
    public function getLastQuote(): ?Quote
    {
        return $this->quotes()->orderBy('created_at', 'desc')->first();
    }

    /**
     * Calcule le montant en attente de paiement
     */
    public function getPendingAmount(): float
    {
        return $this->quotes()
                   ->whereIn('status', ['envoye', 'accepte'])
                   ->sum('total_ttc');
    }

    /**
     * Obtient les préférences de devis du client
     */
   public function getQuotePreferences(): array
{
    $lastQuotes = $this->quotes()->limit(5)->get();
    
    if ($lastQuotes->isEmpty()) {
        return [
            'preferred_sheet_mode' => false, // DYM fournit par défaut
            'common_materials' => [],
            'average_discount' => $this->discount_rate ?? 0,
            'common_thicknesses' => [] // ✅ AJOUT DE LA CLÉ MANQUANTE
        ];
    }

    // Analyse des préférences basée sur l'historique
    $sheetModePreference = $lastQuotes->avg('client_provides_sheets') > 0.5;
    
    $materialUsage = [];
    foreach ($lastQuotes as $quote) {
        // Vérifier si le quote a des lignes avant d'itérer
        if ($quote->lines && $quote->lines->count() > 0) {
            foreach ($quote->lines as $line) {
                if ($line->material) { // Vérifier que le matériau existe
                    $materialName = $line->material->name;
                    $materialUsage[$materialName] = ($materialUsage[$materialName] ?? 0) + 1;
                }
            }
        }
    }
    
    arsort($materialUsage);
    $commonMaterials = array_keys(array_slice($materialUsage, 0, 3));

    return [
        'preferred_sheet_mode' => $sheetModePreference,
        'common_materials' => $commonMaterials,
        'average_discount' => $lastQuotes->avg('discount_rate') ?? $this->discount_rate ?? 0,
        'common_thicknesses' => $this->getCommonThicknesses($lastQuotes) // ✅ APPEL SÉCURISÉ
    ];
}

    /**
     * Obtient les épaisseurs couramment utilisées
     */
    // private function getCommonThicknesses($quotes): array
    // {
    //     $thicknesses = [];
        
    //     foreach ($quotes as $quote) {
    //         // Vérifier si le quote a des lignes
    //         if ($quote->lines && $quote->lines->count() > 0) {
    //             foreach ($quote->lines as $line) {
    //                 if ($line->thickness_mm) { // Vérifier que l'épaisseur existe
    //                     $thickness = $line->thickness_mm;
    //                     $thicknesses[$thickness] = ($thicknesses[$thickness] ?? 0) + 1;
    //                 }
    //             }
    //         }
    //     }
        
    //     if (empty($thicknesses)) {
    //         return []; // Retourner tableau vide si aucune épaisseur trouvée
    //     }
        
    //     arsort($thicknesses);
    //     return array_keys(array_slice($thicknesses, 0, 5));
    // }


    
    /**
 * Obtient le mode de fourniture préféré du client
 */
public function getPreferredSheetMode(): bool
{
    // Analyse des 5 derniers devis pour déterminer la préférence
    $recentQuotes = $this->quotes()
        ->orderBy('created_at', 'desc')
        ->limit(5)
        ->get();
    
    if ($recentQuotes->isEmpty()) {
        return false; // Par défaut DYM fournit
    }
    
    $clientProvidesCount = $recentQuotes->where('client_provides_sheets', true)->count();
    
    // Si majoritairement le client fournit les feuilles
    return $clientProvidesCount > ($recentQuotes->count() / 2);
}

/**
 * Obtient les matériaux les plus commandés
 */
public function getCommonMaterials(): array
{
    $materialStats = $this->quotes()
        ->with('lines.material')
        ->get()
        ->flatMap(function ($quote) {
            return $quote->lines;
        })
        ->groupBy('material.name')
        ->map(function ($lines) {
            return $lines->sum('quantity');
        })
        ->sortDesc()
        ->take(5)
        ->keys()
        ->toArray();
    
    return $materialStats;
}

/**
 * Obtient les épaisseurs les plus utilisées
 */
public function getCommonThicknesses(): array
{
    $thicknessStats = $this->quotes()
        ->with('lines')
        ->get()
        ->flatMap(function ($quote) {
            return $quote->lines;
        })
        ->groupBy('thickness_mm')
        ->map(function ($lines) {
            return $lines->sum('quantity');
        })
        ->sortDesc()
        ->take(5)
        ->keys()
        ->toArray();
    
    return $thicknessStats;
}

/**
 * Calcule la remise moyenne accordée
 */
public function getAverageDiscount(): float
{
    $averageDiscount = $this->quotes()
        ->where('discount_rate', '>', 0)
        ->avg('discount_rate');
    
    return $averageDiscount ?? 0;
}






    // =============================================================================
    // BOOT METHODS
    // =============================================================================

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($client) {
            if (empty($client->client_code)) {
                $client->client_code = static::generateClientCode();
            }
        });
    }



    /**
 * Obtient le détail des préférences avec matériau, prix, taille et fréquence
 */
public function getDetailedPreferences(): array
{
    return $this->quotes()
        ->with(['lines.material'])
        ->get()
        ->flatMap(function ($quote) {
            return $quote->lines;
        })
        ->groupBy(function ($line) {
            // Grouper par matériau + épaisseur pour identifier le sheet_price
            return $line->material_id . '-' . $line->thickness_mm;
        })
        ->map(function ($lines, $key) {
            $firstLine = $lines->first();
            $material = $firstLine->material;
            
            // Récupérer le sheet_price correspondant
            $sheetPrice = \App\Models\SheetPrice::with('sheetSize')
                ->where('material_id', $firstLine->material_id)
                ->where('thickness_mm', $firstLine->thickness_mm)
                ->where('active', true)
                ->first();
            
            return [
                'material_name' => $material->name,
                'thickness_mm' => $firstLine->thickness_mm,
                'unit_price' => $firstLine->sheet_unit_price,
                'sheet_size' => $sheetPrice ? $sheetPrice->sheetSize->designation : 'Non définie',
                'usage_count' => $lines->count(),
                'total_quantity' => $lines->sum('quantity'),
                'material_color' => $material->color_code ?? '#6b7280'
            ];
        })
        // ->sortByDesc('usage_count')
        ->sortByDesc('total_quantity')
        ->values()
        ->toArray();
}

}