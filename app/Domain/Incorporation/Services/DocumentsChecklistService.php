<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Delivery;

/**
 * F07 CT-F07-02 — Checklist des documents administratifs obligatoires
 * par catégorie de véhicule (auto / moto).
 *
 * La validation de la fiche est bloquée tant qu'un document obligatoire manque.
 */
class DocumentsChecklistService
{
    /**
     * Documents obligatoires par nature.
     * clé = colonne `_path` sur deliveries.
     */
    public const REQUIRED_BY_NATURE = [
        'Vehicule' => [
            'bl_path' => 'Bon de livraison',
            'conformity_certificate_path' => 'Certificat de conformité',
            'provisional_reg_doc_path' => 'Document d\'immatriculation provisoire',
            'grey_card_path' => 'Carte grise (ou copie provisoire)',
            'warranty_book_path' => 'Carnet de garantie et d\'entretien',
        ],
        'Moto' => [
            'bl_path' => 'Bon de livraison',
            'conformity_certificate_path' => 'Certificat de conformité',
            'provisional_reg_doc_path' => 'Document d\'immatriculation provisoire',
            'warranty_book_path' => 'Carnet de garantie et d\'entretien',
        ],
    ];

    /**
     * @return array<string,string> clés = colonnes manquantes, valeurs = libellé document
     */
    public function missing(Delivery $delivery): array
    {
        $nature = $delivery->programLine?->nature ?? 'Vehicule';
        $required = self::REQUIRED_BY_NATURE[$nature] ?? self::REQUIRED_BY_NATURE['Vehicule'];

        $missing = [];
        foreach ($required as $column => $label) {
            if (empty($delivery->{$column})) {
                $missing[$column] = $label;
            }
        }
        return $missing;
    }

    public function isComplete(Delivery $delivery): bool
    {
        return count($this->missing($delivery)) === 0;
    }
}
