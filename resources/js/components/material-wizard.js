// ===============================================
// resources/js/components/material-wizard.js
// ===============================================

// Logique Alpine.js modulaire et réutilisable
window.materialWizardSteps = {
    
    // Composant Step 1
    step1() {
        return {
            form: {
                name: '',
                slug: '',
                description: '',
                color_code: '#4A5568',
                sort_order: 0
            },
            errors: {},
            validations: {},
            isLoading: false,

            // Méthodes communes
            async validateField(field, value) {
                try {
                    const response = await this.apiCall('/materials/wizard/validate-field', {
                        field, 
                        value
                    });
                    
                    if (response.valid) {
                        delete this.errors[field];
                        this.validations[field] = response.message;
                    } else {
                        delete this.validations[field];
                        this.errors[field] = response.message;
                    }
                } catch (error) {
                    console.error('Validation error:', error);
                }
            },

            async apiCall(url, data) {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(data)
                });
                return response.json();
            },

            get isValid() {
                return this.form.name.length >= 2 && 
                       Object.keys(this.errors).length === 0;
            }
        }
    },

    // Composant Step 2
    step2() {
        return {
            pricingData: [],
            standardThicknesses: [0.8, 1, 1.2, 1.5, 1.7, 2, 3, 4, 5, 6, 7, 8, 8.9, 10, 12, 15],
            
            addStandardThickness(thickness) {
                if (!this.hasThickness(thickness)) {
                    this.addPricingRow(thickness);
                }
            },

            hasThickness(thickness) {
                return this.pricingData.some(row => row.thickness === thickness);
            },

            addPricingRow(thickness = 1.0) {
                this.pricingData.push({
                    thickness: thickness,
                    sheet_price: 0,
                    cutting_fee: 0,
                    active: true,
                    errors: {}
                });
            }
        }
    }
};

// Auto-initialisation des composants
document.addEventListener('alpine:init', () => {
    Alpine.data('materialWizardStep1', () => window.materialWizardSteps.step1());
    Alpine.data('materialWizardStep2', () => window.materialWizardSteps.step2());
});

// ===============================================
// tailwind.config.js - Configuration étendue
// ===============================================

module.exports = {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    
    theme: {
        extend: {
            // Couleurs personnalisées projet
            colors: {
                primary: {
                    50: '#eff6ff',
                    500: '#3b82f6',
                    600: '#2563eb',
                    700: '#1d4ed8',
                },
                success: {
                    50: '#f0fdf4',
                    500: '#22c55e',
                    600: '#16a34a',
                },
                // Couleurs métier
                material: {
                    steel: '#6B7280',
                    inox: '#E5E7EB',
                    aluminum: '#9CA3AF',
                    galva: '#D1D5DB'
                }
            },
            
            // Animations personnalisées
            animation: {
                'wizard-pulse': 'wizardPulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                'slide-in': 'slideIn 0.3s ease-out',
                'fade-in': 'fadeIn 0.3s ease-out'
            },
            
            keyframes: {
                wizardPulse: {
                    '0%, 100%': {
                        boxShadow: '0 0 0 0 rgba(59, 130, 246, 0.4)'
                    },
                    '50%': {
                        boxShadow: '0 0 0 8px rgba(59, 130, 246, 0.1)'
                    }
                },
                slideIn: {
                    '0%': {
                        opacity: '0',
                        transform: 'translateX(-10px)'
                    },
                    '100%': {
                        opacity: '1',
                        transform: 'translateX(0)'
                    }
                }
            },
            
            // Spacing pour le wizard
            spacing: {
                '18': '4.5rem',
                '88': '22rem'
            }
        },
    },
    
    plugins: [
        require('@tailwindcss/forms'),
        require('@tailwindcss/typography'),
    ],
    
    // Purge optimisé pour production
    safelist: [
        'animate-wizard-pulse',
        'animate-slide-in',
        {
            pattern: /bg-(red|green|blue|yellow|purple|pink|gray)-(50|100|500|600|700)/
        }
    ]
};