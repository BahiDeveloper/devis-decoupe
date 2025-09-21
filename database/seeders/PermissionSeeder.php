<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Réinitialiser le cache des permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Définition des permissions par catégorie
        $permissions = [
            
            // =============================================================================
            // TABLEAU DE BORD
            // =============================================================================
            'Tableau de bord' => [
                [
                    'name' => 'voir-tableau-bord',
                    'description' => 'Accéder au tableau de bord principal'
                ],
                [
                    'name' => 'voir-analytics',
                    'description' => 'Consulter les analyses et statistiques'
                ],
                [
                    'name' => 'voir-stats-tableau-bord',
                    'description' => 'Voir les statistiques détaillées'
                ]
            ],

            // =============================================================================
            // GESTION DES RÔLES
            // =============================================================================
            'Gestion des rôles' => [
                [
                    'name' => 'voir-roles',
                    'description' => 'Consulter la liste des rôles'
                ],
                [
                    'name' => 'creer-roles',
                    'description' => 'Créer de nouveaux rôles'
                ],
                [
                    'name' => 'modifier-roles',
                    'description' => 'Modifier les rôles existants'
                ],
                [
                    'name' => 'supprimer-roles',
                    'description' => 'Supprimer des rôles'
                ],
                // [
                //     'name' => 'supprimer-force-roles',
                //     'description' => 'Suppression forcée des rôles (super-admin)'
                // ],
                // [
                //     'name' => 'dupliquer-roles',
                //     'description' => 'Dupliquer des rôles'
                // ],
                [
                    'name' => 'actions-lot-roles',
                    'description' => 'Actions en lot sur les rôles'
                ],
                [
                    'name' => 'exporter-roles',
                    'description' => 'Exporter la liste des rôles'
                ],
                // [
                //     'name' => 'importer-roles',
                //     'description' => 'Importer des rôles'
                // ],
                [
                    'name' => 'stats-roles',
                    'description' => 'Consulter les statistiques des rôles'
                ],
                [
                    'name' => 'rechercher-roles',
                    'description' => 'Rechercher dans les rôles'
                ]
            ],

            // =============================================================================
            // GESTION DES PERMISSIONS
            // =============================================================================
            'Gestion des permissions' => [
                [
                    'name' => 'voir-permissions',
                    'description' => 'Consulter la liste des permissions'
                ],
                // [
                //     'name' => 'creer-permissions',
                //     'description' => 'Créer de nouvelles permissions'
                // ],
                // [
                //     'name' => 'modifier-permissions',
                //     'description' => 'Modifier les permissions existantes'
                // ],
                // [
                //     'name' => 'supprimer-permissions',
                //     'description' => 'Supprimer des permissions'
                // ],
                [
                    'name' => 'synchroniser-permissions',
                    'description' => 'Synchroniser les permissions depuis le code'
                ],
                [
                    'name' => 'gerer-permissions',
                    'description' => 'Accéder à la gestion des permissions utilisateurs/rôles'
                ],
                [
                    'name' => 'attribuer-permissions-roles',
                    'description' => 'Attribuer des permissions aux rôles'
                ],
                [
                    'name' => 'attribuer-permissions-users',
                    'description' => 'Attribuer des permissions directes aux utilisateurs'
                ],
                [
                    'name' => 'stats-permissions',
                    'description' => 'Consulter les statistiques des permissions'
                ]
            ],

            // =============================================================================
            // GESTION DES UTILISATEURS
            // =============================================================================
            'Gestion des utilisateurs' => [
                [
                    'name' => 'voir-utilisateurs',
                    'description' => 'Consulter la liste des utilisateurs'
                ],
                [
                    'name' => 'creer-utilisateurs',
                    'description' => 'Créer de nouveaux utilisateurs'
                ],
                [
                    'name' => 'modifier-utilisateurs',
                    'description' => 'Modifier les utilisateurs existants'
                ],
                [
                    'name' => 'supprimer-utilisateurs',
                    'description' => 'Supprimer des utilisateurs'
                ],
                [
                    'name' => 'actions-lot-utilisateurs',
                    'description' => 'Actions en lot sur les utilisateurs'
                ]
            ],

            // =============================================================================
            // MATÉRIAUX
            // =============================================================================
            'Matériaux' => [
                [
                    'name' => 'voir-materiaux',
                    'description' => 'Consulter la liste des matériaux'
                ],
                [
                    'name' => 'creer-materiaux',
                    'description' => 'Créer de nouveaux matériaux'
                ],
                [
                    'name' => 'modifier-materiaux',
                    'description' => 'Modifier les matériaux existants'
                ],
                [
                    'name' => 'supprimer-materiaux',
                    'description' => 'Supprimer des matériaux'
                ],
                [
                    'name' => 'exporter-materiaux',
                    'description' => 'Exporter les données des matériaux'
                ],
                [
                    'name' => 'activer-desactiver-materiaux',
                    'description' => 'Activer/désactiver des matériaux'
                ],
                [
                    'name' => 'actions-lot-materiaux',
                    'description' => 'Actions en lot sur les matériaux'
                ],
                [
                    'name' => 'voir-tarifs-materiaux',
                    'description' => 'Consulter les tarifs des matériaux'
                ],
                [
                    'name' => 'calculer-couts-materiaux',
                    'description' => 'Calculer les coûts des matériaux'
                ],
                [
                    'name' => 'utiliser-wizard-materiaux',
                    'description' => 'Utiliser l\'assistant de création de matériaux'
                ],
                [
                    'name' => 'valider-etapes-wizard',
                    'description' => 'Valider les étapes du wizard matériaux'
                ],
                [
                    'name' => 'sauvegarder-progres-wizard',
                    'description' => 'Sauvegarder le progrès du wizard'
                ],
                [
                    'name' => 'finaliser-wizard',
                    'description' => 'Finaliser le wizard matériaux'
                ],
                [
                    'name' => 'annuler-wizard',
                    'description' => 'Annuler le wizard matériaux'
                ]
            ],

            // =============================================================================
            // PRIX DES FEUILLES
            // =============================================================================
            'Prix des feuilles' => [
                [
                    'name' => 'voir-prix-feuilles',
                    'description' => 'Consulter les prix des feuilles'
                ],
                [
                    'name' => 'creer-prix-feuilles',
                    'description' => 'Créer de nouveaux prix de feuilles'
                ],
                [
                    'name' => 'modifier-prix-feuilles',
                    'description' => 'Modifier les prix des feuilles existants'
                ],
                [
                    'name' => 'supprimer-prix-feuilles',
                    'description' => 'Supprimer des prix de feuilles'
                ],
                [
                    'name' => 'voir-prix-par-materiau',
                    'description' => 'Consulter les prix par matériau'
                ],
                [
                    'name' => 'mise-a-jour-lot-prix',
                    'description' => 'Mise à jour en lot des prix'
                ],
                [
                    'name' => 'voir-historique-prix',
                    'description' => 'Consulter l\'historique des prix'
                ]
            ],

            // =============================================================================
            // FORFAITS DE DÉCOUPE
            // =============================================================================
            'Forfaits de découpe' => [
                [
                    'name' => 'voir-forfaits-decoupe',
                    'description' => 'Consulter les forfaits de découpe'
                ],
                [
                    'name' => 'creer-forfaits-decoupe',
                    'description' => 'Créer de nouveaux forfaits de découpe'
                ],
                [
                    'name' => 'modifier-forfaits-decoupe',
                    'description' => 'Modifier les forfaits de découpe existants'
                ],
                [
                    'name' => 'supprimer-forfaits-decoupe',
                    'description' => 'Supprimer des forfaits de découpe'
                ],
                [
                    'name' => 'forfaits-par-materiau',
                    'description' => 'Voir les forfaits par matériau'
                ],
                [
                    'name' => 'rapport-couverture-forfaits',
                    'description' => 'Générer des rapports de couverture'
                ],
                [
                    'name' => 'mise-a-jour-lot-forfaits',
                    'description' => 'Mise à jour en lot des forfaits'
                ],
                [
                    'name' => 'importer-forfaits',
                    'description' => 'Importer des forfaits depuis fichier'
                ],
                [
                    'name' => 'cloner-forfaits',
                    'description' => 'Cloner des forfaits entre matériaux'
                ],
                [
                    'name' => 'suggestions-forfaits',
                    'description' => 'Voir les suggestions d\'optimisation'
                ]
            ],

            // =============================================================================
            // FRAIS DE PRÉPARATION
            // =============================================================================
            'Frais de préparation' => [
                [
                    'name' => 'voir-frais-preparation',
                    'description' => 'Consulter les frais de préparation'
                ],
                [
                    'name' => 'creer-frais-preparation',
                    'description' => 'Créer de nouveaux frais de préparation'
                ],
                [
                    'name' => 'modifier-frais-preparation',
                    'description' => 'Modifier les frais de préparation existants'
                ],
                [
                    'name' => 'supprimer-frais-preparation',
                    'description' => 'Supprimer des frais de préparation'
                ],
                [
                    'name' => 'activer-desactiver-frais-preparation',
                    'description' => 'Activer/désactiver des frais de préparation'
                ],
                [
                    'name' => 'suppression-lot-frais-preparation',
                    'description' => 'Suppression en lot des frais de préparation'
                ]
            ],

            // =============================================================================
            // GESTION CLIENTS
            // =============================================================================
            'Gestion clients' => [
                [
                    'name' => 'voir-clients',
                    'description' => 'Consulter la liste des clients'
                ],
                [
                    'name' => 'creer-clients',
                    'description' => 'Créer de nouveaux clients'
                ],
                [
                    'name' => 'modifier-clients',
                    'description' => 'Modifier les clients existants'
                ],
                [
                    'name' => 'supprimer-clients',
                    'description' => 'Supprimer des clients'
                ],
                [
                    'name' => 'voir-devis-client',
                    'description' => 'Consulter les devis d\'un client'
                ],
                [
                    'name' => 'voir-stats-client',
                    'description' => 'Consulter les statistiques d\'un client'
                ],
                [
                    'name' => 'activer-desactiver-clients',
                    'description' => 'Activer/désactiver des clients'
                ],
                [
                    'name' => 'rechercher-clients',
                    'description' => 'Rechercher dans les clients'
                ],
                [
                    'name' => 'actions-lot-clients',
                    'description' => 'Actions en lot sur les clients'
                ]
            ],

            // =============================================================================
            // GESTION DES DEVIS
            // =============================================================================
            'Gestion des devis' => [
                [
                    'name' => 'voir-devis',
                    'description' => 'Consulter la liste des devis'
                ],
                [
                    'name' => 'creer-devis',
                    'description' => 'Créer de nouveaux devis'
                ],
                [
                    'name' => 'modifier-devis',
                    'description' => 'Modifier les devis existants'
                ],
                [
                    'name' => 'supprimer-devis',
                    'description' => 'Supprimer des devis'
                ],
                [
                    'name' => 'dupliquer-devis',
                    'description' => 'Dupliquer des devis'
                ],
                [
                    'name' => 'envoyer-devis',
                    'description' => 'Envoyer des devis aux clients'
                ],
                [
                    'name' => 'accepter-devis',
                    'description' => 'Marquer un devis comme accepté'
                ],
                [
                    'name' => 'refuser-devis',
                    'description' => 'Marquer un devis comme refusé'
                ],
                [
                    'name' => 'annuler-devis',
                    'description' => 'Annuler des devis'
                ],
                [
                    'name' => 'changer-mode-devis',
                    'description' => 'Changer le mode d\'un devis'
                ],
                [
                    'name' => 'finaliser-devis',
                    'description' => 'Finaliser des devis'
                ],
                [
                    'name' => 'suppression-lot-devis',
                    'description' => 'Suppression en lot des devis'
                ],
                [
                    'name' => 'exporter-devis',
                    'description' => 'Exporter des devis'
                ],
                [
                    'name' => 'previsualiser-devis',
                    'description' => 'Prévisualiser des devis'
                ],
                [
                    'name' => 'voir-timeline-devis',
                    'description' => 'Consulter la timeline d\'un devis'
                ],
                [
                    'name' => 'devis-par-statut',
                    'description' => 'Filtrer les devis par statut'
                ],
                [
                    'name' => 'rechercher-devis',
                    'description' => 'Rechercher dans les devis'
                ]
            ],

            // =============================================================================
            // PDF DEVIS
            // =============================================================================
            'PDF Devis' => [
                [
                    'name' => 'generer-pdf-devis',
                    'description' => 'Générer le PDF d\'un devis'
                ],
                [
                    'name' => 'previsualiser-pdf-devis',
                    'description' => 'Prévisualiser le PDF d\'un devis'
                ],
                [
                    'name' => 'envoyer-pdf-client',
                    'description' => 'Envoyer le PDF par email au client'
                ]
            ],

            // =============================================================================
            // LIGNES DE DEVIS
            // =============================================================================
            'Lignes de devis' => [
                [
                    'name' => 'voir-lignes-devis',
                    'description' => 'Consulter les lignes de devis'
                ],
                [
                    'name' => 'creer-lignes-devis',
                    'description' => 'Créer de nouvelles lignes de devis'
                ],
                [
                    'name' => 'modifier-lignes-devis',
                    'description' => 'Modifier les lignes de devis existantes'
                ],
                [
                    'name' => 'supprimer-lignes-devis',
                    'description' => 'Supprimer des lignes de devis'
                ],
                [
                    'name' => 'changer-mode-ligne',
                    'description' => 'Changer le mode d\'une ligne de devis'
                ],
                [
                    'name' => 'mettre-a-jour-temps-laser',
                    'description' => 'Mettre à jour le temps laser'
                ],
                [
                    'name' => 'reordonner-lignes',
                    'description' => 'Réordonner les lignes de devis'
                ]
            ],

            // =============================================================================
            // FICHIERS DXF
            // =============================================================================
            'Fichiers DXF' => [
                [
                    'name' => 'voir-fichiers-dxf',
                    'description' => 'Consulter les fichiers DXF'
                ],
                [
                    'name' => 'telecharger-dxf',
                    'description' => 'Télécharger des fichiers DXF'
                ],
                [
                    'name' => 'supprimer-fichiers-dxf',
                    'description' => 'Supprimer des fichiers DXF'
                ],
                [
                    'name' => 'uploader-dxf',
                    'description' => 'Uploader des fichiers DXF'
                ],
                [
                    'name' => 'traiter-dxf',
                    'description' => 'Traiter des fichiers DXF'
                ],
                [
                    'name' => 'annuler-traitement-dxf',
                    'description' => 'Annuler le traitement DXF'
                ],
                [
                    'name' => 'analyser-dxf',
                    'description' => 'Analyser des fichiers DXF'
                ]
            ],

            // =============================================================================
            // HISTORIQUE
            // =============================================================================
            'Historique' => [
                [
                    'name' => 'voir-historique-devis',
                    'description' => 'Consulter l\'historique des devis'
                ],
                [
                    'name' => 'voir-details-historique',
                    'description' => 'Voir les détails d\'un historique'
                ]
            ],

            // =============================================================================
            // GÉNÉRATION PDF
            // =============================================================================
            'Génération PDF' => [
                [
                    'name' => 'generer-pdf-quote',
                    'description' => 'Générer le PDF d\'un devis'
                ],
                [
                    'name' => 'telecharger-pdf-quote',
                    'description' => 'Télécharger le PDF d\'un devis'
                ],
                [
                    'name' => 'envoyer-email-pdf',
                    'description' => 'Envoyer le PDF par email'
                ],
                [
                    'name' => 'rapport-pdf-devis',
                    'description' => 'Générer un rapport PDF des devis'
                ]
            ],

            // =============================================================================
            // PARAMÈTRES SYSTÈME
            // =============================================================================
            'Paramètres système' => [
                [
                    'name' => 'voir-parametres-systeme',
                    'description' => 'Consulter les paramètres système'
                ],
                [
                    'name' => 'creer-parametres-systeme',
                    'description' => 'Créer de nouveaux paramètres système'
                ],
                [
                    'name' => 'modifier-parametres-systeme',
                    'description' => 'Modifier les paramètres système existants'
                ],
                [
                    'name' => 'supprimer-parametres-systeme',
                    'description' => 'Supprimer des paramètres système'
                ],
                [
                    'name' => 'mettre-a-jour-valeur-parametre',
                    'description' => 'Mettre à jour la valeur d\'un paramètre'
                ],
                [
                    'name' => 'parametres-par-categorie',
                    'description' => 'Consulter les paramètres par catégorie'
                ],
                [
                    'name' => 'mise-a-jour-lot-parametres',
                    'description' => 'Mise à jour en lot des paramètres'
                ]
            ],

            // =============================================================================
            // RECHERCHE GLOBALE
            // =============================================================================
            'Recherche globale' => [
                [
                    'name' => 'utiliser-recherche',
                    'description' => 'Utiliser la fonction de recherche'
                ],
                [
                    'name' => 'recherche-globale',
                    'description' => 'Effectuer une recherche globale'
                ],
                [
                    'name' => 'voir-suggestions-recherche',
                    'description' => 'Voir les suggestions de recherche'
                ],
                [
                    'name' => 'tableau-bord-recherche',
                    'description' => 'Accéder au tableau de bord de recherche'
                ]
            ],

            // =============================================================================
            // RAPPORTS & EXPORTS
            // =============================================================================
            'Rapports & Exports' => [
                [
                    'name' => 'voir-rapports',
                    'description' => 'Consulter les rapports'
                ],
                [
                    'name' => 'rapports-devis',
                    'description' => 'Générer des rapports de devis'
                ],
                [
                    'name' => 'rapports-clients',
                    'description' => 'Générer des rapports clients'
                ],
                [
                    'name' => 'rapports-financiers',
                    'description' => 'Générer des rapports financiers'
                ],
                [
                    'name' => 'exporter-rapports',
                    'description' => 'Exporter des rapports'
                ]
            ],

            // =============================================================================
            // NOTIFICATIONS
            // =============================================================================
            'Notifications' => [
                [
                    'name' => 'voir-notifications',
                    'description' => 'Consulter les notifications'
                ],
                [
                    'name' => 'listing-notifications',
                    'description' => 'Voir la liste complète des notifications'
                ],
                [
                    'name' => 'compteur-notifications',
                    'description' => 'Voir le compteur de notifications non lues'
                ],
                [
                    'name' => 'notifications-recentes',
                    'description' => 'Consulter les notifications récentes'
                ],
                [
                    'name' => 'marquer-lu-notification',
                    'description' => 'Marquer une notification comme lue'
                ],
                [
                    'name' => 'accuser-reception-notification',
                    'description' => 'Accuser réception d\'une notification'
                ],
                [
                    'name' => 'marquer-toutes-lues',
                    'description' => 'Marquer toutes les notifications comme lues'
                ],
                [
                    'name' => 'actions-lot-notifications',
                    'description' => 'Actions en lot sur les notifications'
                ],
                [
                    'name' => 'supprimer-notifications',
                    'description' => 'Supprimer des notifications'
                ],
                [
                    'name' => 'stream-notifications',
                    'description' => 'Recevoir les notifications en temps réel'
                ],
                [
                    'name' => 'ping-notifications',
                    'description' => 'Utiliser le ping des notifications'
                ],
                [
                    'name' => 'forcer-deconnexion-notifications',
                    'description' => 'Forcer la déconnexion des notifications'
                ],
                [
                    'name' => 'stats-connexions-notifications',
                    'description' => 'Voir les statistiques de connexions notifications'
                ]
            ],

            // =============================================================================
            // LOGS D'ACTIVITÉ
            // =============================================================================
            'Logs d\'activité' => [
                [
                    'name' => 'voir-logs-activite',
                    'description' => 'Consulter les logs d\'activité'
                ],
                [
                    'name' => 'voir-details-log',
                    'description' => 'Voir les détails d\'un log d\'activité'
                ],
                [
                    'name' => 'exporter-logs',
                    'description' => 'Exporter les logs d\'activité'
                ],
                [
                    'name' => 'api-logs',
                    'description' => 'Accéder à l\'API des logs'
                ],
                [
                    'name' => 'nettoyer-logs',
                    'description' => 'Nettoyer les anciens logs'
                ]
            ]
        ];

        // Créer les permissions
        foreach ($permissions as $category => $categoryPermissions) {
            foreach ($categoryPermissions as $permission) {
                Permission::firstOrCreate([
                    'name' => $permission['name'],
                    'guard_name' => 'web'
                ], [
                    'category' => $category,
                    'description' => $permission['description']
                ]);
            }
        }

        // Créer ou récupérer le rôle super-admin
        $superAdminRole = Role::firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web'
        ], [
            'category' => 'Administration',
            'description' => 'Super administrateur avec tous les droits'
        ]);

        // Attribuer TOUTES les permissions au rôle super-admin
        $allPermissions = Permission::all();
        $superAdminRole->syncPermissions($allPermissions);

        // Optionnel : Créer d'autres rôles de base
        $adminRole = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web'
        ], [
            'category' => 'Administration',
            'description' => 'Administrateur avec la plupart des droits'
        ]);

        $userRole = Role::firstOrCreate([
            'name' => 'user',
            'guard_name' => 'web'
        ], [
            'category' => 'Utilisateur',
            'description' => 'Utilisateur standard'
        ]);

        // Permissions de base pour l'admin (excluant certaines permissions super-admin)
        $adminPermissions = Permission::whereNotIn('name', [
            'supprimer-force-roles',
            'importer-roles',
            'synchroniser-permissions',
            'nettoyer-logs',
            'forcer-deconnexion-notifications'
        ])->get();
        $adminRole->syncPermissions($adminPermissions);


        // Permissions de base pour l'utilisateur standard
        $userPermissions = Permission::whereIn('name', [
            'voir-tableau-bord',
            'voir-devis',
            'voir-clients',
            'voir-materiaux',
            'voir-tarifs-materiaux',
            'voir-prix-feuilles',
            'voir-forfaits-decoupe',
            'voir-frais-preparation',
            'generer-pdf-devis',
            'voir-lignes-devis',
            'voir-fichiers-dxf',
            'voir-historique-devis',
            'utiliser-recherche',
            'voir-notifications'
        ])->get();
        $userRole->syncPermissions($userPermissions);

        $this->command->info('✅ Permissions et rôles créés avec succès !');
        $this->command->info('📊 Total des permissions créées : ' . Permission::count());
        $this->command->info('🔑 Total des rôles créés : ' . Role::count());
        $this->command->info('👑 Le rôle "super-admin" a reçu toutes les permissions');
}}