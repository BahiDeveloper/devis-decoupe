resources/views/
├── layouts/
│   ├── app.blade.php              # Layout principal
│   ├── auth.blade.php             # Layout authentification  
│   └── pdf.blade.php              # Layout PDF
├── components/                    # Composants réutilisables
│   ├── navigation/
│   ├── forms/
│   ├── tables/
│   └── widgets/
├── dashboard/
│   ├── index.blade.php            # Dashboard principal
│   └── analytics.blade.php       # Analytics avancés
├── quotes/                        # Cœur métier
│   ├── index.blade.php
│   ├── create.blade.php  
│   ├── show.blade.php
│   └── partials/
├── clients/, materials/, reports/ # Autres modules
└── pdf/                          # Templates PDF




index à créer en ligne si ce n'est pas fait: 

-- Index composé pour les requêtes de rapport
CREATE INDEX idx_quotes_created_status ON quotes(created_at, status);
CREATE INDEX idx_quotes_client_created ON quotes(client_id, created_at);
CREATE INDEX idx_quotes_user_created ON quotes(user_id, created_at);
CREATE INDEX idx_quotes_status_accepted_at ON quotes(status, accepted_at);