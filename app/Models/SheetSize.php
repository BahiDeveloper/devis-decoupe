<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SheetSize extends Model
{
    use HasFactory;

    protected $fillable = [
        'designation',
        'width_mm',
        'height_mm',
        'active'
    ];

    /**
     * Relation avec les prix des plaques
     * Une taille de plaque peut avoir plusieurs prix associés (pour différents matériaux/épaisseurs)
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function sheetPrices(): HasMany
    {
        return $this->hasMany(SheetPrice::class, 'size_id');
    }

    /**
     * Relation avec les matériaux à travers les prix
     * Permet d'accéder à tous les matériaux disponibles pour cette taille
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasManyThrough
     */
    public function materials()
    {
        return $this->hasManyThrough(
            Material::class,
            SheetPrice::class,
            'size_id', // Clé étrangère dans sheet_prices
            'id', // Clé primaire dans materials
            'id', // Clé primaire dans sheet_sizes
            'material_id' // Clé étrangère dans sheet_prices
        );
    }
}
