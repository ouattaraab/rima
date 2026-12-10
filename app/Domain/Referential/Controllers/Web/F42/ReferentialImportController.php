<?php

namespace App\Domain\Referential\Controllers\Web\F42;

use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use App\Domain\Referential\Models\ReferentialValueVersion;
use App\Domain\Referential\Services\ReferentialResolver;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * F42 P1-8 - Import CSV des valeurs référentielles (déroulement §23).
 * Les mêmes contrôles qu'à la saisie s'appliquent ligne par ligne.
 *
 * Format CSV attendu (séparateur `;`) avec BOM UTF-8 optionnel :
 *   referential_code;value_code;label;value_json;owner_metier;value_type;unit;effective_from;effective_to;motif
 */
class ReferentialImportController extends Controller
{
    public function form(): View
    {
        $template = $this->templateHeaders();
        return view('f42.import.form', compact('template'));
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'dry_run' => ['nullable', 'boolean'],
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');
        if (!$handle) {
            return back()->with('error', 'Fichier CSV illisible.');
        }

        // Skip BOM
        $first = fgets($handle);
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $headers = str_getcsv($first, ';');
        $expected = $this->templateHeaders();
        if (array_map('trim', $headers) !== $expected) {
            fclose($handle);
            return back()->with('error', 'Entêtes CSV incorrects. Attendu : ' . implode(';', $expected));
        }

        $results = ['ok' => 0, 'errors' => []];
        $lineNumber = 1;
        $dryRun = (bool) ($data['dry_run'] ?? false);

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle, 0, ';')) !== false) {
                $lineNumber++;
                if (count(array_filter($row)) === 0) {
                    continue;
                }

                $r = array_combine($expected, array_pad(array_slice($row, 0, count($expected)), count($expected), null));

                try {
                    $this->importLine($r, $request->user()?->id);
                    $results['ok']++;
                } catch (\Throwable $e) {
                    $results['errors'][] = "Ligne {$lineNumber} ({$r['value_code']}) : " . $e->getMessage();
                }
            }
            fclose($handle);

            if ($dryRun || !empty($results['errors'])) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            return back()->with('error', 'Erreur import : ' . $e->getMessage());
        }

        $msg = "{$results['ok']} ligne(s) " . ($dryRun ? 'validées (dry-run)' : 'importées');
        if (!empty($results['errors'])) {
            $msg .= ' · ' . count($results['errors']) . ' erreur(s) : rollback intégral.';
            return back()
                ->with('error', $msg)
                ->with('import_errors', array_slice($results['errors'], 0, 20));
        }

        return back()->with('success', $msg);
    }

    protected function importLine(array $r, ?string $createdBy): void
    {
        $referentialCode = trim((string) $r['referential_code']);
        $valueCode = trim((string) $r['value_code']);

        $referential = Referential::where('code', $referentialCode)->firstOrFail();

        if (empty($r['effective_from'])) {
            throw new \RuntimeException('CT-F42-03 : date début obligatoire.');
        }
        if (empty($r['motif'])) {
            throw new \RuntimeException('CT-F42-09 : motif obligatoire.');
        }
        if (empty($r['owner_metier'])) {
            throw new \RuntimeException('CT-F42-09 : propriétaire métier obligatoire.');
        }
        if (empty($r['value_type']) || !in_array($r['value_type'], ReferentialValue::VALUE_TYPES)) {
            throw new \RuntimeException('CT-F42-10 : type de valeur manquant ou invalide.');
        }

        $from = CarbonImmutable::parse($r['effective_from'])->startOfDay();
        $to = !empty($r['effective_to']) ? CarbonImmutable::parse($r['effective_to'])->startOfDay() : null;

        if ($to && $to->lte($from)) {
            throw new \RuntimeException('CT-F42-04 : date de fin antérieure à la date de début.');
        }

        // CT-F42-02 : code déjà existant sur la même période active.
        $scope = !empty($r['value_json']) ? json_decode($r['value_json'], true) : null;
        ReferentialResolver::assertNoOverlap($referential->id, $valueCode, null, $from, $to);

        $value = ReferentialValue::create([
            'referential_id' => $referential->id,
            'code' => $valueCode,
            'label' => $r['label'] ?: $valueCode,
            'value_json' => $scope,
            'owner_metier' => $r['owner_metier'],
            'value_type' => $r['value_type'],
            'unit' => $r['unit'] ?: null,
            'status' => $from->lte(CarbonImmutable::today()) ? 'active' : 'scheduled',
            'effective_from' => $from,
            'effective_to' => $to,
            'motif' => $r['motif'],
            'created_by' => $createdBy,
        ]);

        ReferentialValueVersion::create([
            'referential_value_id' => $value->id,
            'version_data' => $value->toArray(),
            'changed_by' => $createdBy,
            'changed_at' => now(),
            'change_type' => 'create',
            'motif' => '[IMPORT CSV] ' . $r['motif'],
        ]);
    }

    public function template()
    {
        $filename = 'f42_import_template.csv';
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $this->templateHeaders(), ';');
            fputcsv($out, [
                'PRM-19', 'DEFAULT', '48 heures', '{"value":48,"unit":"heures"}',
                'DLA', 'duration', 'heures', '2026-12-10', '', 'Exemple import',
            ], ';');
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function templateHeaders(): array
    {
        return [
            'referential_code', 'value_code', 'label', 'value_json',
            'owner_metier', 'value_type', 'unit',
            'effective_from', 'effective_to', 'motif',
        ];
    }
}
