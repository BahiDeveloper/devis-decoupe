// ===============================================
// vite.config.js - Configuration professionnelle
// ===============================================

import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // CSS
                'resources/css/app.css',
                'resources/css/components/wizard.css',
                
                // JavaScript
                'resources/js/app.js',
                'resources/js/components/material-wizard.js',
                'resources/js/sheet-prices-index.js'  // ✅ Ajout du nouveau fichier

            ],
            refresh: true,
        }),
    ],
    build: {
        // Optimisations pour production
        rollupOptions: {
            output: {
                manualChunks: {
                    vendor: ['alpinejs'],
                    wizard: ['resources/js/components/material-wizard.js'],
                    'sheet-prices': ['resources/js/sheet-prices-index.js']  // ✅ Chunk dédié
                }
            }
        },
        // Source maps pour debug en production
        sourcemap: true,
        // Minification
        minify: 'terser',
        terserOptions: {
            compress: {
                drop_console: true, // Retire les console.log en prod
                drop_debugger: true
            }
        }
    }
    // ✅ Section CSS supprimée - sera gérée par postcss.config.js
});