<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles, LogsActivity;

     /**
     * Spatie Activity Log: Traçage des activités utilisateur
     * Enregistre automatiquement les actions (create, update, delete)
     */

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'department',
        'email',
        'role',
        'phone',
        'is_active',
        'is_verified',
        'last_login_ip',
        'avatar',
        'signature',
        'email_verified_at',
        'last_login_at',
        'password',
        'login_attempts',
        'locked_until',
        'force_password_change',
        'password_changed_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *Les $casts servent à convertir automatiquement les types de données entre la base de données et PHP :
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Dates/Timestamps
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'locked_until' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            
            // Booléens (tinyint(1) → boolean)
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'force_password_change' => 'boolean',
            
            // Entiers
            'login_attempts' => 'integer',
            
            // Sécurité
            'password' => 'hashed',
        ];
    }


    /**
     * Configuration du logging d'activité
     * Définit quels événements et attributs doivent être tracés
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            // Événements à tracer
            ->logOnly([
                'name', 
                'email', 
                'role', 
                'department',
                'is_active', 
                'is_verified',
                'phone'
            ])
            // Tracer les modifications (pas les mots de passe pour la sécurité)
            ->logOnlyDirty()
            // Ne pas logger les champs sensibles
            ->dontLogIfAttributesChangedOnly(['password', 'remember_token', 'last_login_at', 'last_login_ip'])
            // Nom descriptif de l'activité
            ->setDescriptionForEvent(fn(string $eventName) => match($eventName) {
                'created' => 'Utilisateur créé',
                'updated' => 'Utilisateur modifié', 
                'deleted' => 'Utilisateur supprimé',
                default => "Utilisateur {$eventName}"
            })
            // Logging des modifications et créations uniquement
            ->logFillable()
            // Ajouter des propriétés personnalisées
            ->dontSubmitEmptyLogs();
    }









    /**
     * Utilisateur qui a créé cet utilisateur
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Utilisateur qui a fait la dernière modification
     */
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Devis créés par cet utilisateur
     */
    public function quotes()
    {
        return $this->hasMany(Quote::class, 'user_id');
    }

    /**
     * Clients créés par cet utilisateur
     */
    public function clients()
    {
        return $this->hasMany(Client::class, 'created_by');
    }






    /**
     * SPATIE ACTIVITY LOG: Activités de cet utilisateur
     * Relation avec les logs d'activité en tant qu'acteur
     */
    public function activities()
    {
        return $this->hasMany(\Spatie\Activitylog\Models\Activity::class, 'causer_id')
            ->where('causer_type', self::class);
    }

    /**
     * SPATIE ACTIVITY LOG: Activités sur cet utilisateur  
     * Relation avec les logs d'activité en tant que sujet
     */
    public function activitiesAsSubject()
    {
        return $this->morphMany(\Spatie\Activitylog\Models\Activity::class, 'subject');
    }








    // ==========================================
    // ACCESSEURS (GETTERS)
    // ==========================================

    /**
     * Obtenir le nom complet de l'utilisateur
     */
    public function getFullNameAttribute(): string
    {
        if ($this->first_name && $this->last_name) {
            return "{$this->first_name} {$this->last_name}";
        }
        
        return $this->name;
    }

    /**
     * Obtenir les initiales de l'utilisateur pour l'avatar
     */
    public function getInitialsAttribute(): string
    {
        if ($this->first_name && $this->last_name) {
            return substr($this->first_name, 0, 1) . substr($this->last_name, 0, 1);
        }
        
        $nameParts = explode(' ', $this->name);
        if (count($nameParts) >= 2) {
            return substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1);
        }
        
        return substr($this->name, 0, 2);
    }

    /**
     * Vérifier si l'utilisateur est en ligne (connecté récemment)
     */
    public function getIsOnlineAttribute(): bool
    {
        return $this->last_login_at && $this->last_login_at->gt(now()->subMinutes(15));
    }

    /**
     * Obtenir le rôle principal (combinaison rôle + Spatie)
     */
    public function getPrimaryRoleAttribute(): string
    {
        // Priorité au système Spatie si disponible
        $spatieRole = $this->getRoleNames()->first();
        
        return $spatieRole ?? $this->role ?? 'commercial';
    }

    // ==========================================
    // SCOPES ELOQUENT
    // ==========================================

    /**
     * Scope pour les utilisateurs actifs
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope pour les utilisateurs par rôle
     */
    public function scopeByRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    /**
     * Scope pour les utilisateurs par département
     */
    public function scopeByDepartment($query, string $department)
    {
        return $query->where('department', $department);
    }

    /**
     * Scope pour les utilisateurs vérifiés
     */
    public function scopeVerified($query)
    {
        return $query->whereNotNull('email_verified_at');
    }

    // ==========================================
    // MÉTHODES MÉTIER DYM
    // ==========================================

    /**
     * Vérifier si l'utilisateur peut approuver des devis
     */
    public function canApproveQuotes(): bool
    {
        return $this->can_approve_quotes || 
               $this->hasRole(['admin', 'manager']) ||
               $this->can('quotes.approve');
    }

    /**
     * Vérifier si l'utilisateur peut gérer les tarifs
     */
    public function canManagePricing(): bool
    {
        return $this->can_manage_pricing || 
               $this->hasRole(['admin', 'manager']) ||
               $this->can('pricing.edit');
    }

    /**
     * Vérifier si l'utilisateur peut importer les temps laser
     */
    public function canImportLaserTime(): bool
    {
        return $this->can_import_laser_time || 
               $this->hasRole(['admin', 'operator']) ||
               $this->can('api.laser-time.import');
    }

    /**
     * Obtenir le montant maximum autorisé pour les devis
     */
    public function getMaxQuoteAmount(): ?float
    {
        if ($this->hasRole('admin')) {
            return null; // Pas de limite pour admin
        }
        
        return $this->max_quote_amount;
    }

    /**
     * Mettre à jour la dernière connexion
     */
    public function updateLastLogin(?string $ipAddress = null): void
    {
        $this->update([
            'last_login_at' => now(),
            'last_login_ip' => $ipAddress ?? request()->ip(),
            'login_attempts' => 0, // Reset des tentatives
        ]);
    }

    /**
     * Vérifier si le mot de passe doit être changé
     */
    public function mustChangePassword(): bool
    {
        return $this->force_password_change || 
               ($this->password_changed_at && $this->password_changed_at->lt(now()->subMonths(6)));
    }

    public function notifications()
    {
        return $this->hasMany(\App\Models\Notification::class, 'notifiable_id');
    }

    /**
     * Obtenir le code couleur du rôle pour l'interface
     */
    public function getRoleColorAttribute(): string
    {
        return match($this->primary_role) {
            'admin' => 'red',
            'manager' => 'purple',
            'commercial' => 'green',
            'operator' => 'blue',
            default => 'gray'
        };
    }

    // ==========================================
    // ÉVÉNEMENTS ELOQUENT
    // ==========================================

    /**
     * Boot du modèle
     */
    protected static function boot()
    {
        parent::boot();

        // Automatiquement définir created_by lors de la création
        static::creating(function ($user) {
            if (auth()->check()) {
                $user->created_by = auth()->id();
            }
        });

        // Automatiquement définir updated_by lors de la modification
        static::updating(function ($user) {
            if (auth()->check()) {
                $user->updated_by = auth()->id();
            }
        });
        
        // Log spécial pour les changements de statut
        static::updated(function ($user) {
            if ($user->isDirty('is_active')) {
                $status = $user->is_active ? 'activé' : 'désactivé';
                $user->logActivity("Compte utilisateur {$status}");
            }
        });
    }
}
