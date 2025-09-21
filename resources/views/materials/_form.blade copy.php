{{-- 
    Formulaire partagé pour la création et modification des matériaux
    
    Fichier : resources/views/materials/_form.blade.php
    
    Ce partial contient les champs communs entre create.blade.php et edit.blade.php
    pour éviter la duplication de code et faciliter la maintenance.
    
    Variables attendues :
    - $material (optionnel) : Instance du matériau pour l'édition
    - $isEditing (boolean) : true pour édition, false pour création
    
    Usage :
    @include('materials._form', ['material' => $material ?? null, 'isEditing' => isset($material)])
--}}

@php
    $isEditing = $isEditing ?? false;
    $material = $material ?? new App\Models\Material();
@endphp

{{-- =============================================================================
     CHAMPS PRINCIPAUX
     ============================================================================= --}}
<div class="row">
    <!-- Nom du matériau -->
    <div class="col-md-8 mb-3">
        <label for="name" class="form-label required">
            Nom du matériau <span class="text-danger">*</span>
        </label>
        <input type="text" 
               class="form-control @error('name') is-invalid @enderror" 
               id="name" 
               name="name" 
               value="{{ old('name', $material->name) }}" 
               placeholder="Ex: Acier noir, Aluminium, Inox 304..."
               required
               maxlength="100"
               autocomplete="off">
        
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        
        <div class="form-text">
            <i class="fas fa-info-circle text-info"></i>
            Le nom doit être unique et clairement identifier le matériau
        </div>
    </div>

    <!-- Couleur d'identification -->
    <div class="col-md-4 mb-3">
        <label for="color_code" class="form-label">Couleur d'identification</label>
        <div class="input-group">
            <input type="color" 
                   class="form-control form-control-color @error('color_code') is-invalid @enderror" 
                   id="color_code" 
                   name="color_code" 
                   value="{{ old('color_code', $material->color_code ?: '#4A5568') }}" 
                   title="Choisir la couleur du matériau">
            <input type="text" 
                   class="form-control" 
                   id="color_text" 
                   placeholder="#RRGGBB" 
                   maxlength="7"
                   readonly
                   tabindex="-1">
        </div>
        
        @error('color_code')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        
        <div class="form-text">
            <i class="fas fa-palette text-info"></i>
            Couleur utilisée dans l'interface pour identifier rapidement le matériau
        </div>
    </div>
</div>

{{-- =============================================================================
     CONFIGURATION AVANCÉE
     ============================================================================= --}}
<div class="row">
    <!-- Slug personnalisé -->
    <div class="col-md-6 mb-3">
        <label for="slug" class="form-label">
            Slug (URL) 
            <span class="text-muted">(optionnel)</span>
        </label>
        <div class="input-group">
            <span class="input-group-text">
                <i class="fas fa-link text-muted"></i>
            </span>
            <input type="text" 
                   class="form-control @error('slug') is-invalid @enderror" 
                   id="slug" 
                   name="slug" 
                   value="{{ old('slug', $material->slug) }}" 
                   placeholder="Auto-généré depuis le nom"
                   maxlength="100"
                   pattern="^[a-z0-9]+(?:-[a-z0-9]+)*$"
                   autocomplete="off">
        </div>
        
        @error('slug')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        
        <div class="form-text">
            <i class="fas fa-info-circle text-info"></i>
            Laissez vide pour génération automatique. Format : lettres minuscules et tirets uniquement
        </div>
    </div>

    <!-- Ordre d'affichage -->
    <div class="col-md-6 mb-3">
        <label for="sort_order" class="form-label">Ordre d'affichage</label>
        <div class="input-group">
            <span class="input-group-text">
                <i class="fas fa-sort-numeric-down text-muted"></i>
            </span>
            <input type="number" 
                   class="form-control @error('sort_order') is-invalid @enderror" 
                   id="sort_order" 
                   name="sort_order" 
                   value="{{ old('sort_order', $material->sort_order ?: 0) }}" 
                   min="0" 
                   max="9999"
                   step="1"
                   placeholder="0">
        </div>
        
        @error('sort_order')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        
        <div class="form-text">
            <i class="fas fa-info-circle text-info"></i>
            Plus le nombre est faible, plus le matériau apparaîtra en premier dans les listes
        </div>
    </div>
</div>

{{-- =============================================================================
     DESCRIPTION
     ============================================================================= --}}
<div class="mb-3">
    <label for="description" class="form-label">
        Description 
        <span class="text-muted">(optionnelle)</span>
    </label>
    <textarea class="form-control @error('description') is-invalid @enderror" 
              id="description" 
              name="description" 
              rows="3" 
              maxlength="1000"
              placeholder="Description détaillée du matériau, ses propriétés, usages recommandés...">{{ old('description', $material->description) }}</textarea>
    
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    
    <div class="form-text d-flex justify-content-between">
        <span>
            <i class="fas fa-align-left text-info"></i>
            Description optionnelle pour préciser les caractéristiques du matériau
        </span>
        <span id="charCount" class="text-muted small">0 / 1000</span>
    </div>
</div>

{{-- =============================================================================
     STATUT D'ACTIVATION
     ============================================================================= --}}
<div class="mb-4">
    <div class="form-check form-switch">
        <input class="form-check-input" 
               type="checkbox" 
               id="active" 
               name="active" 
               value="1"
               {{ old('active', $material->active ?? true) ? 'checked' : '' }}>
        <label class="form-check-label d-flex align-items-center" for="active">
            <span class="me-2">
                <strong>Matériau actif</strong>
            </span>
            <span id="statusIndicator" class="badge bg-success">Actif</span>
        </label>
    </div>
    
    <div class="form-text mt-2">
        <div id="statusDescription">
            <i class="fas fa-toggle-on text-success"></i>
            <span id="statusText">
                Un matériau actif peut être utilisé pour créer des devis.
                {{ $isEditing && $material->exists ? 
                   ($material->quoteLines()->whereHas('quote', function($q) { 
                       $q->whereIn('status', ['brouillon', 'provisoire', 'envoye']); 
                   })->exists() ? 
                   'Attention : Ce matériau est utilisé dans des devis en cours.' : 
                   'Ce matériau peut être désactivé sans impact.') : 
                   'Décochez pour créer un matériau en mode brouillon.' }}
            </span>
        </div>
        
        @if($isEditing && $material->exists && $material->quoteLines()->count() > 0)
            <div class="alert alert-info mt-2 py-2">
                <i class="fas fa-info-circle"></i>
                <strong>Impact :</strong> Ce matériau est utilisé dans {{ $material->quoteLines()->count() }} ligne(s) de devis.
                @if($material->quoteLines()->whereHas('quote', function($q) { $q->whereIn('status', ['brouillon', 'provisoire', 'envoye']); })->exists())
                    <br><strong class="text-warning">Prudence requise lors de la désactivation.</strong>
                @endif
            </div>
        @endif
    </div>
</div>

{{-- =============================================================================
     APERÇU EN TEMPS RÉEL (COLLAPSIBLE)
     ============================================================================= --}}
<div class="card bg-light mb-4" id="previewCard" style="display: none;">
    <div class="card-header py-2">
        <h6 class="mb-0 d-flex justify-content-between align-items-center">
            <span>
                <i class="fas fa-eye text-info"></i>
                Aperçu du matériau
            </span>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="closePreview">
                <i class="fas fa-times"></i>
            </button>
        </h6>
    </div>
    <div class="card-body py-2">
        <div class="d-flex align-items-center">
            <!-- Couleur prévisualisée -->
            <div id="previewColor" 
                 class="material-preview-color me-3" 
                 style="width: 40px; height: 40px; border-radius: 50%; border: 2px solid #dee2e6; transition: all 0.3s ease;">
            </div>
            
            <!-- Informations du matériau -->
            <div class="flex-grow-1">
                <h6 class="mb-1" id="previewName">Nom du matériau</h6>
                <div class="small text-muted mb-1">
                    <i class="fas fa-link"></i>
                    <span id="previewSlug">slug-automatique</span>
                </div>
                <div>
                    <span id="previewStatus" class="badge bg-success">Actif</span>
                    <span class="badge bg-light text-dark" id="previewOrder">Ordre: 0</span>
                </div>
            </div>
        </div>
        
        <!-- Description (conditionnelle) -->
        <div class="mt-2" id="previewDescription" style="display: none;">
            <small class="text-muted fst-italic" id="previewDescriptionText"></small>
        </div>
    </div>
</div>

{{-- =============================================================================
     ACTIONS ET VALIDATION
     ============================================================================= --}}

{{-- Messages de validation en temps réel --}}
<div id="validationSummary" class="alert alert-warning" style="display: none;">
    <h6 class="alert-heading">
        <i class="fas fa-exclamation-triangle"></i>
        Veuillez corriger les erreurs suivantes :
    </h6>
    <ul id="validationErrors" class="mb-0"></ul>
</div>

{{-- Boutons d'action personnalisables --}}
<div class="d-flex justify-content-between align-items-center">
    <div>
        <a href="{{ $isEditing ? route('materials.show', $material) : route('materials.index') }}" 
           class="btn btn-outline-secondary">
            <i class="fas fa-times"></i> 
            {{ $isEditing ? 'Annuler les modifications' : 'Annuler' }}
        </a>
    </div>
    
    <div class="d-flex gap-2">
        <!-- Bouton aperçu -->
        <button type="button" class="btn btn-outline-info" id="togglePreview">
            <i class="fas fa-eye"></i> Aperçu
        </button>
        
        @if($isEditing)
            <!-- Bouton de comparaison pour l'édition -->
            <button type="button" class="btn btn-outline-warning" id="showChanges" style="display: none;">
                <i class="fas fa-history"></i> Voir les modifications
            </button>
        @endif
        
        <!-- Bouton de soumission -->
        <button type="submit" class="btn btn-primary" id="submitBtn">
            <i class="fas fa-save"></i> 
            {{ $isEditing ? 'Enregistrer les modifications' : 'Créer le matériau' }}
        </button>
    </div>
</div>

{{-- =============================================================================
     SCRIPTS JAVASCRIPT INTÉGRÉS
     ============================================================================= --}}
@push('scripts')
<script>
$(document).ready(function() {
    
    // Configuration pour différencier création/édition
    const isEditing = {{ $isEditing ? 'true' : 'false' }};
    const originalData = isEditing ? {
        name: '{{ addslashes($material->name ?? '') }}',
        slug: '{{ addslashes($material->slug ?? '') }}',
        description: '{{ addslashes($material->description ?? '') }}',
        color_code: '{{ $material->color_code ?? '#4A5568' }}',
        active: {{ ($material->active ?? true) ? 'true' : 'false' }},
        sort_order: {{ $material->sort_order ?? 0 }}
    } : null;

    // =============================================================================
    // GÉNÉRATION AUTOMATIQUE DU SLUG
    // =============================================================================
    $('#name').on('input', function() {
        const name = $(this).val();
        
        // Génère le slug si le champ est vide ou identique à l'original
        const shouldGenerateSlug = !isEditing || 
                                   $('#slug').val() === '' || 
                                   (originalData && $('#slug').val() === originalData.slug);
        
        if (shouldGenerateSlug) {
            const slug = generateSlug(name);
            $('#slug').val(slug);
        }
        
        updatePreview();
        if (isEditing) detectChanges();
        validateField('name');
    });

    // Validation et nettoyage du slug en temps réel
    $('#slug').on('input', function() {
        const slug = $(this).val();
        const cleanSlug = generateSlug(slug);
        
        if (slug !== cleanSlug) {
            $(this).val(cleanSlug);
        }
        
        updatePreview();
        if (isEditing) detectChanges();
        validateField('slug');
    });

    // =============================================================================
    // GESTION DES COULEURS
    // =============================================================================
    $('#color_code').on('input change', function() {
        const color = $(this).val();
        $('#color_text').val(color);
        updatePreview();
        if (isEditing) detectChanges();
    });

    $('#color_text').on('input', function() {
        const color = $(this).val();
        if (/^#[0-9A-Fa-f]{6}$/.test(color)) {
            $('#color_code').val(color);
            updatePreview();
            if (isEditing) detectChanges();
        }
    });

    // =============================================================================
    // COMPTEUR DE CARACTÈRES ET VALIDATION
    // =============================================================================
    $('#description').on('input', function() {
        const length = $(this).val().length;
        const maxLength = 1000;
        $('#charCount').text(`${length} / ${maxLength}`);
        
        // Alerte visuelle si proche de la limite
        if (length > maxLength * 0.9) {
            $('#charCount').addClass('text-warning fw-bold');
        } else if (length > maxLength * 0.8) {
            $('#charCount').addClass('text-warning').removeClass('fw-bold');
        } else {
            $('#charCount').removeClass('text-warning fw-bold');
        }
        
        updatePreview();
        if (isEditing) detectChanges();
    });

    // =============================================================================
    // GESTION DU STATUT ACTIF/INACTIF
    // =============================================================================
    $('#active').on('change', function() {
        const isActive = $(this).is(':checked');
        updateStatusDisplay(isActive);
        updatePreview();
        if (isEditing) detectChanges();
    });

    function updateStatusDisplay(isActive) {
        const indicator = $('#statusIndicator');
        const icon = $('#statusDescription i');
        const text = $('#statusText');
        
        if (isActive) {
            indicator.removeClass('bg-secondary').addClass('bg-success').text('Actif');
            icon.removeClass('fa-toggle-off text-secondary').addClass('fa-toggle-on text-success');
        } else {
            indicator.removeClass('bg-success').addClass('bg-secondary').text('Inactif');
            icon.removeClass('fa-toggle-on text-success').addClass('fa-toggle-off text-secondary');
        }
    }

    // =============================================================================
    // AUTRES CHAMPS
    // =============================================================================
    $('#sort_order').on('input change', function() {
        updatePreview();
        if (isEditing) detectChanges();
        validateField('sort_order');
    });

    // =============================================================================
    // DÉTECTION DES CHANGEMENTS (MODE ÉDITION)
    // =============================================================================
    function detectChanges() {
        if (!isEditing || !originalData) return;
        
        const currentData = getCurrentFormData();
        const hasChanges = Object.keys(originalData).some(key => {
            return currentData[key] !== originalData[key];
        });

        if (hasChanges) {
            $('#showChanges').show();
            $('#submitBtn')
                .removeClass('btn-outline-primary')
                .addClass('btn-warning')
                .html('<i class="fas fa-save"></i> Enregistrer les modifications');
        } else {
            $('#showChanges').hide();
            $('#submitBtn')
                .removeClass('btn-warning')
                .addClass('btn-outline-primary')
                .html('<i class="fas fa-save"></i> Aucune modification');
        }
    }

    function getCurrentFormData() {
        return {
            name: $('#name').val().trim(),
            slug: $('#slug').val().trim(),
            description: $('#description').val().trim(),
            color_code: $('#color_code').val(),
            active: $('#active').is(':checked'),
            sort_order: parseInt($('#sort_order').val()) || 0
        };
    }

    // =============================================================================
    // APERÇU EN TEMPS RÉEL
    // =============================================================================
    $('#togglePreview').on('click', function() {
        const isVisible = $('#previewCard').is(':visible');
        if (isVisible) {
            $('#previewCard').slideUp();
            $(this).html('<i class="fas fa-eye"></i> Aperçu');
        } else {
            updatePreview();
            $('#previewCard').slideDown();
            $(this).html('<i class="fas fa-eye-slash"></i> Masquer');
        }
    });

    $('#closePreview').on('click', function() {
        $('#previewCard').slideUp();
        $('#togglePreview').html('<i class="fas fa-eye"></i> Aperçu');
    });

    function updatePreview() {
        const data = getCurrentFormData();

        $('#previewName').text(data.name || 'Nom du matériau');
        $('#previewSlug').text(data.slug || 'slug-automatique');
        $('#previewColor').css('background-color', data.color_code);
        $('#previewOrder').text(`Ordre: ${data.sort_order}`);
        
        // Statut
        const statusBadge = $('#previewStatus');
        if (data.active) {
            statusBadge.removeClass('bg-secondary').addClass('bg-success').text('Actif');
        } else {
            statusBadge.removeClass('bg-success').addClass('bg-secondary').text('Inactif');
        }
        
        // Description
        if (data.description.trim()) {
            $('#previewDescriptionText').text(data.description);
            $('#previewDescription').show();
        } else {
            $('#previewDescription').hide();
        }
    }

    // =============================================================================
    // VALIDATION EN TEMPS RÉEL
    // =============================================================================
    function validateField(fieldName) {
        const value = $(`#${fieldName}`).val();
        const errors = [];

        switch (fieldName) {
            case 'name':
                if (!value || value.trim().length < 2) {
                    errors.push('Le nom doit contenir au moins 2 caractères');
                }
                break;
                
            case 'slug':
                if (value && !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(value)) {
                    errors.push('Le slug doit contenir uniquement des lettres minuscules, chiffres et tirets');
                }
                break;
                
            case 'sort_order':
                const num = parseInt(value);
                if (isNaN(num) || num < 0 || num > 9999) {
                    errors.push('L\'ordre doit être un nombre entre 0 et 9999');
                }
                break;
        }

        updateFieldValidation(fieldName, errors);
        updateValidationSummary();
    }

    function updateFieldValidation(fieldName, errors) {
        const field = $(`#${fieldName}`);
        
        if (errors.length > 0) {
            field.addClass('is-invalid').removeClass('is-valid');
            // Ajoute ou met à jour le message d'erreur
            let feedback = field.siblings('.invalid-feedback');
            if (feedback.length === 0) {
                feedback = $('<div class="invalid-feedback"></div>');
                field.after(feedback);
            }
            feedback.text(errors[0]);
        } else {
            field.removeClass('is-invalid').addClass('is-valid');
            field.siblings('.invalid-feedback').remove();
        }
    }

    function updateValidationSummary() {
        const allErrors = [];
        $('.is-invalid').each(function() {
            const feedback = $(this).siblings('.invalid-feedback').text();
            if (feedback) allErrors.push(feedback);
        });

        if (allErrors.length > 0) {
            $('#validationErrors').html(allErrors.map(err => `<li>${err}</li>`).join(''));
            $('#validationSummary').show();
        } else {
            $('#validationSummary').hide();
        }
    }

    // =============================================================================
    // FONCTIONS UTILITAIRES
    // =============================================================================
    function generateSlug(text) {
        return text
            .toLowerCase()
            .trim()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '') // Supprime les accents
            .replace(/[^a-z0-9\s-]/g, '') // Garde lettres, chiffres, espaces et tirets
            .replace(/\s+/g, '-') // Remplace espaces par tirets
            .replace(/-+/g, '-') // Supprime tirets multiples
            .replace(/^-|-$/g, ''); // Supprime tirets début/fin
    }

    // =============================================================================
    // INITIALISATION
    // =============================================================================
    
    // Synchronise les champs couleur
    $('#color_text').val($('#color_code').val());
    
    // Met à jour le compteur de caractères
    $('#description').trigger('input');
    
    // Met à jour l'affichage du statut
    updateStatusDisplay($('#active').is(':checked'));
    
    // Détection initiale des changements
    if (isEditing) detectChanges();
    
    // Focus sur le premier champ
    $('#name').focus();
});
</script>
@endpush

@push('styles')
<style>
    .material-preview-color {
        cursor: pointer;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .material-preview-color:hover {
        transform: scale(1.1);
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }
    
    .form-control.is-valid:focus {
        border-color: #1cc88a;
        box-shadow: 0 0 0 0.2rem rgba(28, 200, 138, 0.25);
    }
    
    .form-control.is-invalid:focus {
        border-color: #e74a3b;
        box-shadow: 0 0 0 0.2rem rgba(231, 74, 59, 0.25);
    }
    
    #previewCard {
        animation: slideDown 0.3s ease-out;
    }
    
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .required {
        position: relative;
    }
    
    .form-check-input:checked {
        background-color: #1cc88a;
        border-color: #1cc88a;
    }
    
    .badge {
        font-size: 0.75em;
    }
</style>
@endpush