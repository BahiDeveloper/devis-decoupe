{{-- resources/views/activity-logs/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Journal d\'Activité')

@push('styles')
<style>
    .activity-card {
        transition: all 0.3s ease;
        border-left: 4px solid transparent;
    }
    .activity-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .activity-created { border-left-color: #10b981; }
    .activity-updated { border-left-color: #f59e0b; }
    .activity-deleted { border-left-color: #ef4444; }
    .activity-other { border-left-color: #6b7280; }
    
    .stats-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .filter-panel {
        background: #f8fafc;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }
    
    .user-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: linear-gradient(45deg, #667eea, #764ba2);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 14px;
    }
    
    .model-badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
        border-radius: 0.375rem;
        font-weight: 500;
    }
    
    .event-badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
        border-radius: 0.375rem;
        font-weight: 500;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">
    {{-- En-tête avec statistiques --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h1 class="h3 mb-0">
                        <i class="fas fa-history text-primary me-2"></i>
                        Journal d'Activité
                    </h1>
                    <p class="text-muted mb-0">Traçabilité complète des actions sur la plateforme</p>
                </div>
                
                <div class="d-flex gap-2">
                    {{-- Bouton Export --}}
                    <div class="dropdown">
                        <button class="btn btn-outline-primary dropdown-toggle" type="button" 
                                data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-download me-1"></i> Exporter
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" onclick="exportActivities('excel')">
                                <i class="fas fa-file-excel text-success me-2"></i>Excel
                            </a></li>
                            <li><a class="dropdown-item" href="#" onclick="exportActivities('csv')">
                                <i class="fas fa-file-csv text-info me-2"></i>CSV
                            </a></li>
                            <li><a class="dropdown-item" href="#" onclick="exportActivities('pdf')">
                                <i class="fas fa-file-pdf text-danger me-2"></i>PDF
                            </a></li>
                        </ul>
                    </div>
                    
                    {{-- Bouton Actualiser --}}
                    <button class="btn btn-outline-secondary" onclick="location.reload()">
                        <i class="fas fa-sync-alt me-1"></i> Actualiser
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    {{-- Statistiques rapides --}}
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-list fa-2x mb-2 opacity-75"></i>
                    <h3 class="mb-1">{{ number_format($stats['total']) }}</h3>
                    <p class="mb-0 opacity-75">Total activités</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body text-center">
                    <i class="fas fa-calendar-day fa-2x mb-2 opacity-75"></i>
                    <h3 class="mb-1">{{ number_format($stats['today']) }}</h3>
                    <p class="mb-0 opacity-75">Aujourd'hui</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body text-center">
                    <i class="fas fa-calendar-week fa-2x mb-2 opacity-75"></i>
                    <h3 class="mb-1">{{ number_format($stats['week']) }}</h3>
                    <p class="mb-0 opacity-75">Cette semaine</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white h-100">
                <div class="card-body text-center">
                    <i class="fas fa-users fa-2x mb-2 opacity-75"></i>
                    <h3 class="mb-1">{{ number_format($stats['users_active_today']) }}</h3>
                    <p class="mb-0 opacity-75">Utilisateurs actifs</p>
                </div>
            </div>
        </div>
    </div>
    
    {{-- Panneau de filtres --}}
    <div class="card filter-panel mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('activity-logs.index') }}" id="filterForm">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-user text-primary me-1"></i>Utilisateur
                        </label>
                        <select name="user_id" class="form-select">
                            <option value="">Tous les utilisateurs</option>
                            @foreach($filterData['users'] as $user)
                                <option value="{{ $user->id }}" 
                                        {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-cube text-primary me-1"></i>Type d'élément
                        </label>
                        <select name="model_type" class="form-select">
                            <option value="">Tous les types</option>
                            @foreach($filterData['model_types'] as $key => $label)
                                <option value="{{ $key }}" 
                                        {{ request('model_type') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-bolt text-primary me-1"></i>Action
                        </label>
                        <select name="event" class="form-select">
                            <option value="">Toutes les actions</option>
                            @foreach($filterData['events'] as $event)
                                <option value="{{ $event['value'] }}" 
                                        {{ request('event') == $event['value'] ? 'selected' : '' }}>
                                    {{ $event['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-calendar text-primary me-1"></i>Période
                        </label>
                        <select name="period" class="form-select">
                            <option value="">Personnalisée</option>
                            <option value="today" {{ request('period') == 'today' ? 'selected' : '' }}>Aujourd'hui</option>
                            <option value="yesterday" {{ request('period') == 'yesterday' ? 'selected' : '' }}>Hier</option>
                            <option value="week" {{ request('period') == 'week' ? 'selected' : '' }}>7 derniers jours</option>
                            <option value="month" {{ request('period') == 'month' ? 'selected' : '' }}>30 derniers jours</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-search text-primary me-1"></i>Recherche
                        </label>
                        <input type="text" name="search" class="form-control" 
                               placeholder="Rechercher..." 
                               value="{{ request('search') }}">
                    </div>
                </div>
                
                {{-- Filtres de dates (affichés si période personnalisée) --}}
                <div class="row g-3 mt-2" id="dateFilters" style="{{ request('period') ? 'display: none;' : '' }}">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Date de début</label>
                        <input type="date" name="date_from" class="form-control" 
                               value="{{ request('date_from') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Date de fin</label>
                        <input type="date" name="date_to" class="form-control" 
                               value="{{ request('date_to') }}">
                    </div>
                </div>
                
                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1"></i>Filtrer
                    </button>
                    <a href="{{ route('activity-logs.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-1"></i>Réinitialiser
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    {{-- Liste des activités --}}
    <div class="row">
        <div class="col-12">
            @if($activities->count() > 0)
                <div class="card">
                    <div class="card-header bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-stream text-primary me-2"></i>
                                Activités récentes ({{ $activities->total() }} résultats)
                            </h5>
                            <small class="text-muted">
                                Page {{ $activities->currentPage() }} sur {{ $activities->lastPage() }}
                            </small>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        @foreach($activities as $activity)
                            <div class="activity-card activity-{{ $activity->event }} p-3 border-bottom">
                                <div class="d-flex align-items-start">
                                    {{-- Avatar utilisateur --}}
                                    <div class="user-avatar me-3 mt-1">
                                        {{ $activity->causer ? strtoupper(substr($activity->causer->name, 0, 2)) : 'SY' }}
                                    </div>
                                    
                                    {{-- Contenu principal --}}
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-1">{{ $activity->description }}</h6>
                                                <div class="d-flex gap-2 mb-1">
                                                    <span class="model-badge bg-light text-dark">
                                                        {{ class_basename($activity->subject_type ?? 'Système') }}
                                                    </span>
                                                    <span class="event-badge 
                                                        @if($activity->event === 'created') bg-success text-white
                                                        @elseif($activity->event === 'updated') bg-warning text-dark
                                                        @elseif($activity->event === 'deleted') bg-danger text-white
                                                        @else bg-secondary text-white @endif">
                                                        @switch($activity->event)
                                                            @case('created') Création @break
                                                            @case('updated') Modification @break
                                                            @case('deleted') Suppression @break
                                                            @default {{ ucfirst($activity->event) }}
                                                        @endswitch
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted d-block">
                                                    {{ $activity->created_at->format('d/m/Y H:i') }}
                                                </small>
                                                <small class="text-muted">
                                                    {{ $activity->created_at->diffForHumans() }}
                                                </small>
                                            </div>
                                        </div>
                                        
                                        {{-- Informations utilisateur --}}
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="text-muted small">
                                                <i class="fas fa-user me-1"></i>
                                                {{ $activity->causer?->name ?? 'Système automatique' }}
                                                @if($activity->properties && isset($activity->properties['system_info']['ip_address']))
                                                    <span class="mx-2">•</span>
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    {{ $activity->properties['system_info']['ip_address'] }}
                                                @endif
                                            </div>
                                            
                                            <a href="{{ route('activity-logs.show', $activity) }}" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye me-1"></i>Détails
                                            </a>
                                        </div>
                                        
                                        {{-- Propriétés importantes --}}
                                        @if($activity->properties && $activity->properties->count() > 0)
                                            <div class="mt-2">
                                                @if(isset($activity->properties['quote_number']))
                                                    <span class="badge bg-primary">
                                                        {{ $activity->properties['quote_number'] }}
                                                    </span>
                                                @endif
                                                @if(isset($activity->properties['client_name']))
                                                    <span class="badge bg-info">
                                                        {{ $activity->properties['client_name'] }}
                                                    </span>
                                                @endif
                                                @if(isset($activity->properties['total_ttc']))
                                                    <span class="badge bg-success">
                                                        {{ number_format($activity->properties['total_ttc'], 0, ',', ' ') }} FCFA
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                
                {{-- Pagination --}}
                <div class="d-flex justify-content-center mt-4">
                    {{ $activities->withQueryString()->links() }}
                </div>
            @else
                {{-- État vide --}}
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">Aucune activité trouvée</h4>
                        <p class="text-muted">
                            @if(request()->hasAny(['user_id', 'model_type', 'event', 'search', 'date_from', 'date_to', 'period']))
                                Aucune activité ne correspond à vos critères de recherche.
                                <br><a href="{{ route('activity-logs.index') }}" class="btn btn-primary mt-2">
                                    Afficher toutes les activités
                                </a>
                            @else
                                Aucune activité n'a encore été enregistrée sur la plateforme.
                            @endif
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modal d'export --}}
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('activity-logs.export') }}" method="POST" id="exportForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Exporter les activités</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="format" id="exportFormat">
                    <p>Voulez-vous exporter les activités avec les filtres actuels ?</p>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        L'export sera limité aux 10 000 activités les plus récentes.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-download me-1"></i>Exporter
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Gestion des filtres de période
document.querySelector('select[name="period"]').addEventListener('change', function() {
    const dateFilters = document.getElementById('dateFilters');
    if (this.value) {
        dateFilters.style.display = 'none';
        // Vider les champs de date
        document.querySelector('input[name="date_from"]').value = '';
        document.querySelector('input[name="date_to"]').value = '';
    } else {
        dateFilters.style.display = 'block';
    }
});

// Gestion de l'export
function exportActivities(format) {
    document.getElementById('exportFormat').value = format;
    
    // Copier les filtres actuels dans le formulaire d'export
    const filterForm = document.getElementById('filterForm');
    const exportForm = document.getElementById('exportForm');
    
    // Ajouter tous les champs de filtre au formulaire d'export
    const formData = new FormData(filterForm);
    for (let [key, value] of formData.entries()) {
        if (value) {
            let input = exportForm.querySelector(`input[name="${key}"]`);
            if (!input) {
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                exportForm.appendChild(input);
            }
            input.value = value;
        }
    }
    
    // Afficher le modal de confirmation
    const modal = new bootstrap.Modal(document.getElementById('exportModal'));
    modal.show();
}

// Auto-submit du formulaire avec un délai pour éviter les requêtes trop fréquentes
let filterTimeout;
document.querySelectorAll('#filterForm select, #filterForm input').forEach(element => {
    element.addEventListener('change', function() {
        clearTimeout(filterTimeout);
        filterTimeout = setTimeout(() => {
            if (this.type !== 'submit') {
                document.getElementById('filterForm').submit();
            }
        }, 300);
    });
});
</script>
@endpush