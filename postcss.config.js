// postcss.config.js
export default {
    plugins: {
        tailwindcss: {},
        autoprefixer: {},
        // Ajout de cssnano pour la production
        ...(process.env.NODE_ENV === 'production' ? { cssnano: {} } : {})
    },
};