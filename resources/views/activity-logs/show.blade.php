{{-- resources/views/activity-logs/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Détail de l\'activité')

@push('styles')
<style>
    .activity-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 12px;
    }
    
    .property-card {
        transition: all 0.3s ease;
        border-radius: 8px;
    }
    
    .property-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .property-label {
        font-weight: 600;
        color: #4a5568;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .property-value {
        font-size: 1rem;
        color: #2d3748;
        margin-top: 0.25rem;
    }
    
    .context-badge {
        background: #f7fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 0.5rem 0.75rem;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
    }
    
    .timeline-item {
        position: relative;
        padding-left: 2rem;
        padding-bottom: 1rem;
    }
    
    .timeline-item::before {
        content: '';
        position: absolute;
        left: 0.5rem;
        top: 0;
        width: 2px;
        height: 100%;
        background: #e2e8f0;
    }
    
    .timeline-marker {
        position: absolute;
        left: 0;
        top: 0.5rem;
        width: 1rem;
        height: 1rem;
        border-radius: 50%;
        border: 2px solid white;
        box-shadow: 0 0 0 2px #4299e1;
    }
    
    .json-viewer {
        background: #1a202c;
        color: #a0aec0;
        border-radius: 8px;
        font-family: 'Fira Code', 'Monaco', 'Consolas', monospace;
        font-size: 0.875rem;
        line-height: 1.5;
    }
    
    .json-key { color: #4299e1; }
    .json-string { color: #48bb78; }
    .json-number { color: #ed8936; }
    .json-boolean { color: #9f7aea; }
    .json-null { color: #e53e3e; }
    
    .back-button {
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: white;
        backdrop-filter: blur(10px);
    }
    
    .back-button:hover {
        background: rgba(255, 255, 255, 0.2);
        color: white;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">
    {{-- En-tête de l'activité --}}
    <div class="activity-header p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <div class="d-flex align-items-center mb-2">
                    <div class="bg-white bg-opacity-20 rounded-circle p-2 me-3">
                        @switch($activity->event)
                            @case('created')
                                <i class="fas fa-plus fa-lg"></i>
                                @break
                            @case('updated')
                                <i class="fas fa-edit fa-lg"></i>
                                @break
                            @case('deleted')
                                <i class="fas fa-trash fa-lg"></i>
                                @break
                            @default
                                <i class="fas fa-bolt fa-lg"></i>
                        @endswitch
                    </div>
                    <div>
                        <h1 class="h3 mb-0">{{ $activity->description }}</h1>
                        <p class="mb-0 opacity-75">
                            Activité #{{ $activity->id }} - 
                            {{ $activity->created_at->format('d/m/Y à H:i:s') }}
                        </p>
                    </div>
                </div>
            </div>
            
            <div>
                <a href="{{ route('activity-logs.index') }}" class="btn back-button">
                    <i class="fas fa-arrow-left me-2"></i>Retour à la liste
                </a>
            </div>
        </div>
        
        {{-- Informations contextuelles rapides --}}
        <div class="row mt-3">
            <div class="col-md-3">
                <div class="context-badge">
                    <i class="fas fa-user text-primary"></i>
                    <span>{{ $activity->causer?->name ?? 'Système automatique' }}</span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="context-badge">
                    <i class="fas fa-cube text-success"></i>
                    <span>{{ class_basename($activity->subject_type ?? 'Système') }}</span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="context-badge">
                    <i class="fas fa-clock text-warning"></i>
                    <span>{{ $activity->created_at->diffForHumans() }}</span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="context-badge">
                    @if(isset($context['ip_address']))
                        <i class="fas fa-map-marker-alt text-info"></i>
                        <span>{{ $context['ip_address'] }}</span>
                    @else
                        <i class="fas fa-question-circle text-muted"></i>
                        <span>IP inconnue</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        {{-- Informations principales --}}
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle text-primary me-2"></i>
                        Informations détaillées
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="property-card bg-light p-3 mb-3">
                                <div class="property-label">Type d'action</div>
                                <div class="property-value">
                                    <span class="badge 
                                        @if($activity->event === 'created') bg-success
                                        @elseif($activity->event === 'updated') bg-warning
                                        @elseif($activity->event === 'deleted') bg-danger
                                        @else bg-secondary @endif fs-6">
                                        @switch($activity->event)
                                            @case('created') Création @break
                                            @case('updated') Modification @break
                                            @case('deleted') Suppression @break
                                            @default {{ ucfirst($activity->event) }}
                                        @endswitch
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="property-card bg-light p-3 mb-3">
                                <div class="property-label">Type d'élément</div>
                                <div class="property-value">
                                    {{ class_basename($activity->subject_type ?? 'Système') }}
                                    @if($activity->subject_id)
                                        <span class="text-muted">(ID: {{ $activity->subject_id }})</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="property-card bg-light p-3 mb-3">
                                <div class="property-label">Utilisateur</div>
                                <div class="property-value">
                                    @if($activity->causer)
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" 
                                                 style="width: 32px; height: 32px; font-size: 14px; font-weight: 600;">
                                                {{ strtoupper(substr($activity->causer->name, 0, 2)) }}
                                            </div>
                                            <div>
                                                <div class="fw-semibold">{{ $activity->causer->name }}</div>
                                                <small class="text-muted">{{ $activity->causer->email }}</small>
                                            </div>
                                        </div>
                                    @else
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-robot text-muted me-2"></i>
                                            <span class="text-muted">Système automatique</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="property-card bg-light p-3 mb-3">
                                <div class="property-label">Date et heure</div>
                                <div class="property-value">
                                    <div>{{ $activity->created_at->format('d/m/Y à H:i:s') }}</div>
                                    <small class="text-muted">{{ $activity->created_at->diffForHumans() }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    {{-- Description complète --}}
                    <div class="property-card bg-light p-3">
                        <div class="property-label">Description</div>
                        <div class="property-value">
                            {{ $activity->description }}
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Propriétés de l'activité --}}
            @if($properties && count($properties) > 0)
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-list-ul text-primary me-2"></i>
                        Propriétés et données modifiées
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($properties as $label => $value)
                            <div class="col-md-6 mb-3">
                                <div class="property-card border p-3 h-100">
                                    <div class="property-label">{{ $label }}</div>
                                    <div class="property-value">
                                        @if(is_array($value))
                                            <div class="json-viewer p-2">
                                                <pre class="mb-0">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                            </div>
                                        @elseif(strlen($value) > 100)
                                            <div class="text-truncate" title="{{ $value }}">
                                                {{ $value }}
                                            </div>
                                            <small class="text-muted">Cliquez pour voir le contenu complet</small>
                                        @else
                                            <span class="@if(is_numeric($value)) text-primary fw-semibold @endif">
                                                {{ $value }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
            
            {{-- Données JSON brutes (pour les développeurs) --}}
            <div class="card">
                <div class="card-header bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-code text-primary me-2"></i>
                            Données techniques (JSON)
                        </h5>
                        <button class="btn btn-sm btn-outline-secondary" onclick="copyToClipboard('jsonData')">
                            <i class="fas fa-copy me-1"></i>Copier
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="json-viewer p-3" id="jsonData">
                        <pre class="mb-0">{{ json_encode($activity->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                </div>
            </div>
        </div>
        
        {{-- Sidebar avec informations contextuelles --}}
        <div class="col-lg-4">
            {{-- Informations système --}}
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-server text-primary me-2"></i>
                        Informations techniques
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="property-label">Adresse IP</div>
                        <div class="property-value">
                            <code>{{ $context['ip_address'] ?? 'Non disponible' }}</code>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="property-label">Navigateur</div>
                        <div class="property-value">
                            {{ $context['user_agent'] ?? 'Non disponible' }}
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="property-label">Session ID</div>
                        <div class="property-value">
                            <code class="small">{{ substr($context['session_id'] ?? 'N/A', 0, 16) }}...</code>
                        </div>
                    </div>
                    
                    <div class="mb-0">
                        <div class="property-label">Nom du log</div>
                        <div class="property-value">
                            <span class="badge bg-info">{{ $activity->log_name ?? 'application' }}</span>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Objet concerné --}}
            @if($activity->subject)
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-bullseye text-primary me-2"></i>
                        Élément concerné
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-light rounded p-2 me-3">
                            @switch($activity->subject_type)
                                @case('App\Models\Quote')
                                    <i class="fas fa-file-invoice text-primary fa-lg"></i>
                                    @break
                                @case('App\Models\Client')
                                    <i class="fas fa-user-tie text-success fa-lg"></i>
                                    @break
                                @case('App\Models\User')
                                    <i class="fas fa-user text-info fa-lg"></i>
                                    @break
                                @default
                                    <i class="fas fa-cube text-muted fa-lg"></i>
                            @endswitch
                        </div>
                        <div>
                            <div class="fw-semibold">{{ class_basename($activity->subject_type) }}</div>
                            <small class="text-muted">ID: {{ $activity->subject_id }}</small>
                        </div>
                    </div>
                    
                    {{-- Informations spécifiques selon le type --}}
                    @if($activity->subject_type === 'App\Models\Quote')
                        <div class="property-card bg-light p-2 mb-2">
                            <small class="property-label">Numéro</small>
                            <div class="property-value">{{ $activity->subject->quote_number ?? 'N/A' }}</div>
                        </div>
                        @if(isset($activity->properties['client_name']))
                        <div class="property-card bg-light p-2 mb-2">
                            <small class="property-label">Client</small>
                            <div class="property-value">{{ $activity->properties['client_name'] }}</div>
                        </div>
                        @endif
                        @if(isset($activity->properties['total_ttc']))
                        <div class="property-card bg-light p-2">
                            <small class="property-label">Montant</small>
                            <div class="property-value text-primary fw-semibold">
                                {{ number_format($activity->properties['total_ttc'], 0, ',', ' ') }} FCFA
                            </div>
                        </div>
                        @endif
                    @endif
                    
                    {{-- Lien vers l'objet si accessible --}}
                    @if($activity->subject_type === 'App\Models\Quote' && $activity->subject)
                        <div class="mt-3">
                            <a href="{{ route('quotes.show', $activity->subject) }}" 
                               class="btn btn-sm btn-outline-primary w-100">
                                <i class="fas fa-external-link-alt me-1"></i>
                                Voir le devis
                            </a>
                        </div>
                    @endif
                </div>
            </div>
            @endif
            
            {{-- Timeline des activités récentes --}}
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-history text-primary me-2"></i>
                        Activités récentes
                    </h5>
                </div>
                <div class="card-body">
                    @php
                        // Récupérer quelques activités récentes du même utilisateur ou du même objet
                        $recentActivities = \Spatie\Activitylog\Models\Activity::with('causer')
                            ->where('id', '!=', $activity->id)
                            ->where(function($q) use ($activity) {
                                $q->where('causer_id', $activity->causer_id)
                                  ->orWhere(function($q2) use ($activity) {
                                      $q2->where('subject_type', $activity->subject_type)
                                         ->where('subject_id', $activity->subject_id);
                                  });
                            })
                            ->orderBy('created_at', 'desc')
                            ->limit(5)
                            ->get();
                    @endphp
                    
                    @if($recentActivities->count() > 0)
                        <div class="timeline">
                            @foreach($recentActivities as $recentActivity)
                                <div class="timeline-item">
                                    <div class="timeline-marker 
                                        @if($recentActivity->event === 'created') bg-success
                                        @elseif($recentActivity->event === 'updated') bg-warning
                                        @elseif($recentActivity->event === 'deleted') bg-danger
                                        @else bg-secondary @endif">
                                    </div>
                                    <div class="small">
                                        <div class="fw-semibold">{{ Str::limit($recentActivity->description, 50) }}</div>
                                        <div class="text-muted">
                                            {{ $recentActivity->created_at->diffForHumans() }}
                                            • {{ $recentActivity->causer?->name ?? 'Système' }}
                                        </div>
                                        <a href="{{ route('activity-logs.show', $recentActivity) }}" 
                                           class="text-primary text-decoration-none small">
                                            Voir détails →
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-clock fa-2x mb-2"></i>
                            <div>Aucune autre activité récente</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Fonction pour copier le JSON dans le presse-papiers
function copyToClipboard(elementId) {
    const element = document.getElementById(elementId);
    const text = element.textContent;
    
    navigator.clipboard.writeText(text).then(function() {
        // Feedback visuel
        const button = event.target.closest('button');
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-check me-1"></i>Copié !';
        button.classList.add('btn-success');
        button.classList.remove('btn-outline-secondary');
        
        setTimeout(() => {
            button.innerHTML = originalText;
            button.classList.remove('btn-success');
            button.classList.add('btn-outline-secondary');
        }, 2000);
    }).catch(function(err) {
        console.error('Erreur lors de la copie: ', err);
        alert('Impossible de copier le texte');
    });
}

// Syntax highlighting pour le JSON
document.addEventListener('DOMContentLoaded', function() {
    // Simple syntax highlighting pour JSON
    document.querySelectorAll('.json-viewer pre').forEach(function(block) {
        let html = block.innerHTML;
        
        // Coloration des chaînes
        html = html.replace(/"([^"]+)":/g, '<span class="json-key">"$1"</span>:');
        html = html.replace(/"([^"]+)"/g, '<span class="json-string">"$1"</span>');
        
        // Coloration des nombres
        html = html.replace(/:\s*(\d+\.?\d*)/g, ': <span class="json-number">$1</span>');
        
        // Coloration des booléens
        html = html.replace(/:\s*(true|false)/g, ': <span class="json-boolean">$1</span>');
        
        // Coloration des null
        html = html.replace(/:\s*(null)/g, ': <span class="json-null">$1</span>');
        
        block.innerHTML = html;
    });
});

// Gestion des tooltips pour les valeurs tronquées
document.querySelectorAll('.text-truncate').forEach(function(element) {
    element.addEventListener('click', function() {
        if (this.classList.contains('text-truncate')) {
            this.classList.remove('text-truncate');
            this.nextElementSibling.style.display = 'none';
        } else {
            this.classList.add('text-truncate');
            this.nextElementSibling.style.display = 'block';
        }
    });
});
</script>
@endpush