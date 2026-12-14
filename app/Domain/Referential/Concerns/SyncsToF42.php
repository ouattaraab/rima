<?php

namespace App\Domain\Referential\Concerns;

/**
 * Chaque modele legacy (Brand, Color, Structure...) implemente ces
 * methodes pour declarer comment il se projete en F42.
 * L'Observer SyncsToF42Observer appelle ces methodes automatiquement.
 */
interface SyncsToF42
{
    /** Code F42 cible (ex: 'VEH-13' pour Couleurs). */
    public function f42ReferentialCode(): string;

    /** Code business stable de la valeur F42 (ex: 'ROUGE'). Doit etre deterministe. */
    public function f42ValueCode(): string;

    /** Libelle lisible (ex: 'Rouge'). */
    public function f42Label(): string;

    /** Payload libre de la valeur (name, is_active, ...). */
    public function f42ValueJson(): array;

    /** Scope hierarchique optionnel (ex: {brand_code: 'PEUGEOT'} pour un VehicleModel). */
    public function f42ScopeJson(): ?array;

    /** True si la valeur doit etre active en F42. */
    public function f42IsActive(): bool;
}
