<?php

namespace App\Domain\Vehicle\Services;

use App\Domain\Vehicle\Models\Vehicle;
use App\Domain\Vehicle\Models\VehicleHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Gestion des tags metier sur vehicule ou ligne de programme (CDC §VI).
 *
 * Tags supportes :
 *   renouvellement_programme : ligne issue d'un programme de renouvellement F02
 *   gage                     : vehicule finance par credit-bail, propriete bancaire
 *   fonds_propre             : vehicule finance sur fonds propres
 *   en_location_interne      : affecte en location a une autre direction
 *   demande_maintenance      : maintenance demandee (F23)
 *   en_maintenance           : actuellement en maintenance
 *   sinistre                 : sinistre declare (F22)
 *   en_reparation            : reparation en cours
 *
 * S'applique sur Vehicle ou ProgramLine (champs tags/current_tags JSON).
 */
class VehicleTagService
{
    public const TAG_RENEWAL_PROGRAM = 'renouvellement_programme';
    public const TAG_PLEDGE = 'gage';
    public const TAG_OWN_FUNDS = 'fonds_propre';
    public const TAG_INTERNAL_RENT = 'en_location_interne';
    public const TAG_MAINTENANCE_REQUESTED = 'demande_maintenance';
    public const TAG_IN_MAINTENANCE = 'en_maintenance';
    public const TAG_INCIDENT = 'sinistre';
    public const TAG_IN_REPAIR = 'en_reparation';

    public const ALL_TAGS = [
        self::TAG_RENEWAL_PROGRAM,
        self::TAG_PLEDGE,
        self::TAG_OWN_FUNDS,
        self::TAG_INTERNAL_RENT,
        self::TAG_MAINTENANCE_REQUESTED,
        self::TAG_IN_MAINTENANCE,
        self::TAG_INCIDENT,
        self::TAG_IN_REPAIR,
    ];

    /**
     * Retourne la cle du champ tags selon le type d'entite.
     */
    protected function tagsColumn(Model $entity): string
    {
        return $entity instanceof Vehicle ? 'current_tags' : 'tags';
    }

    /**
     * Teste si un tag est pose sur l'entite.
     */
    public function hasTag(Model $entity, string $tag): bool
    {
        $tags = (array) ($entity->{$this->tagsColumn($entity)} ?? []);
        return in_array($tag, $tags, true);
    }

    /**
     * Pose un tag sur l'entite. No-op si deja present.
     */
    public function addTag(Model $entity, string $tag, ?string $motif = null): void
    {
        if (!in_array($tag, self::ALL_TAGS, true)) {
            throw new InvalidArgumentException("Tag inconnu : {$tag}");
        }

        if ($this->hasTag($entity, $tag)) {
            return;
        }

        $column = $this->tagsColumn($entity);
        $tags = (array) ($entity->{$column} ?? []);
        $tags[] = $tag;

        DB::transaction(function () use ($entity, $column, $tags, $tag, $motif) {
            $entity->{$column} = array_values(array_unique($tags));
            $entity->save();

            if ($entity instanceof Vehicle) {
                VehicleHistory::create([
                    'vehicle_id' => $entity->id,
                    'action' => 'tag_added',
                    'changed_by' => Auth::id(),
                    'old_values' => null,
                    'new_values' => ['tag' => $tag],
                    'comment' => $motif ?? "Tag ajoute : {$tag}",
                ]);
            }
        });
    }

    /**
     * Retire un tag de l'entite. No-op si absent.
     */
    public function removeTag(Model $entity, string $tag, ?string $motif = null): void
    {
        if (!$this->hasTag($entity, $tag)) {
            return;
        }

        $column = $this->tagsColumn($entity);
        $tags = array_values(array_diff((array) ($entity->{$column} ?? []), [$tag]));

        DB::transaction(function () use ($entity, $column, $tags, $tag, $motif) {
            $entity->{$column} = $tags;
            $entity->save();

            if ($entity instanceof Vehicle) {
                VehicleHistory::create([
                    'vehicle_id' => $entity->id,
                    'action' => 'tag_removed',
                    'changed_by' => Auth::id(),
                    'old_values' => ['tag' => $tag],
                    'new_values' => null,
                    'comment' => $motif ?? "Tag retire : {$tag}",
                ]);
            }
        });
    }

    /**
     * Retourne la liste des tags portes par l'entite.
     * @return string[]
     */
    public function tags(Model $entity): array
    {
        return (array) ($entity->{$this->tagsColumn($entity)} ?? []);
    }
}
