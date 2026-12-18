<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\CycleElevageRequest;
use App\Http\Requests\Api\CycleIndexRequest;
use App\Http\Requests\Api\FermerCycleElevageRequest;
use App\Models\CycleElevage;
use App\Models\DistributionAliment;
use App\Models\User;
use App\Services\CryptoService;
use App\Services\CyclePerformanceService;
use App\Services\DashboardCache;
use App\Services\FcrService;
use App\Services\FinanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CycleElevageController extends ApiResourceController
{
    protected string $modelClass = CycleElevage::class;

    protected string $formRequestClass = CycleElevageRequest::class;

    protected array $searchableFields = ['statut', 'notes'];

    protected function query(User $user): Builder
    {
        return CycleElevage::query()->whereHas(
            'bassin.exploitation',
            fn (Builder $query) => $user->constrainExploitations($query),
        );
    }

    protected function filterIndexQuery(Builder $query, Request $request): Builder
    {
        $filters = app(CycleIndexRequest::class)->validated();

        if (isset($filters['bassin_id'])) {
            $query->where('bassin_id', $filters['bassin_id']);
        }
        if (isset($filters['exploitation_id'])) {
            $query->whereHas('bassin', fn (Builder $builder) => $builder->where('exploitation_id', $filters['exploitation_id']));
        }

        return $query;
    }

    public function consommation(Request $request, int $cycle): JsonResponse
    {
        $record = $this->query($request->user())->findOrFail($cycle);
        $feeds = DistributionAliment::query()
            ->where('cycle_elevage_id', $record->id)
            ->join('aliments', 'aliments.id', '=', 'distribution_aliments.aliment_id')
            ->selectRaw('distribution_aliments.aliment_id, aliments.nom as aliment_nom, COUNT(*) as nombre_distributions, SUM(distribution_aliments.quantite_kg) as quantite_totale_kg, SUM(distribution_aliments.montant_total) as montant_total, MAX(distribution_aliments.date_distribution) as derniere_distribution')
            ->groupBy('distribution_aliments.aliment_id', 'aliments.nom')
            ->orderBy('aliments.nom')
            ->get()
            ->map(static fn ($feed): array => [
                'aliment_id' => (int) $feed->aliment_id,
                'aliment_nom' => $feed->aliment_nom,
                'nombre_distributions' => (int) $feed->nombre_distributions,
                'quantite_totale_kg' => (float) $feed->quantite_totale_kg,
                'montant_total' => (float) $feed->montant_total,
                'derniere_distribution' => $feed->derniere_distribution,
            ]);

        return response()->json([
            'cycle_id' => $record->id,
            'nombre_distributions' => $feeds->sum('nombre_distributions'),
            'quantite_totale_kg' => round($feeds->sum('quantite_totale_kg'), 2),
            'montant_total' => round($feeds->sum('montant_total'), 2),
            'aliments' => $feeds->values(),
        ]);
    }

    public function finance(Request $request, int $cycle): JsonResponse
    {
        abort_unless($request->user()->canManage(), 403);
        $record = $this->query($request->user())->findOrFail($cycle);

        return response()->json(app(FinanceService::class)->margeSurAliments($record));
    }

    public function performance(Request $request, int $cycle): JsonResponse
    {
        $record = $this->query($request->user())->findOrFail($cycle);

        return response()->json(app(CyclePerformanceService::class)->calculer($record));
    }

    public function tracabilite(Request $request, int $cycle): JsonResponse
    {
        abort_unless($request->user()->canManage(), 403);
        $record = $this->query($request->user())->with(['bassin:id,nom', 'espece:id,nom_commun'])->findOrFail($cycle);
        $payload = $this->traceabilityPayload($record);

        return response()->json([
            ...$payload,
            'certificat' => $record->certificat_sha256 ? [
                'sha256' => $record->certificat_sha256,
                'key_id' => $record->certificat_key_id,
                'algorithm' => $record->certificat_algorithm,
                'scelle_at' => $record->certificat_scelle_at?->toIso8601String(),
                'legacy' => ! $record->certificat_ciphertext,
            ] : null,
        ]);
    }

    public function scellerCertificat(Request $request, int $cycle, CryptoService $crypto): JsonResponse
    {
        abort_unless($request->user()->canManage(), 403);
        $record = $this->query($request->user())->with(['bassin:id,nom', 'espece:id,nom_commun'])->findOrFail($cycle);
        $payload = $this->traceabilityPayload($record);

        try {
            $encrypted = $crypto->encrypt($payload);
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }

        $record->forceFill([
            'certificat_sha256' => $encrypted['sha256'],
            'certificat_signature' => null,
            'certificat_ciphertext' => $encrypted['ciphertext'],
            'certificat_nonce' => $encrypted['nonce'],
            'certificat_tag' => $encrypted['tag'],
            'certificat_key_id' => $encrypted['key_id'],
            'certificat_algorithm' => $encrypted['algorithm'],
            'certificat_scelle_at' => now(),
        ])->save();

        return response()->json([
            'sha256' => $record->certificat_sha256,
            'key_id' => $record->certificat_key_id,
            'algorithm' => $record->certificat_algorithm,
            'scelle_at' => $record->certificat_scelle_at?->toIso8601String(),
            'legacy' => false,
        ]);
    }

    public function verifierCertificat(Request $request, int $cycle, CryptoService $crypto): JsonResponse
    {
        abort_unless($request->user()->canManage(), 403);
        $record = $this->query($request->user())->with(['bassin:id,nom', 'espece:id,nom_commun'])->findOrFail($cycle);

        if (! $record->certificat_sha256) {
            return response()->json([
                'message' => 'Ce cycle ne possède pas encore de certificat scellé.',
            ], 422);
        }
        if (! $record->certificat_ciphertext || ! $record->certificat_nonce || ! $record->certificat_tag) {
            return response()->json([
                'message' => 'Ce certificat HMAC est ancien. Rescellez la traçabilité au format AES-256-GCM avant de la vérifier.',
            ], 422);
        }

        $payload = $this->traceabilityPayload($record);

        try {
            $verified = $crypto->verify(
                $payload,
                $record->certificat_ciphertext,
                $record->certificat_nonce,
                $record->certificat_tag,
            );
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }

        $sha256Actuel = $verified['sha256_actuel'] ?? null;
        $sha256Scelle = $verified['sha256_scelle'] ?? null;

        return response()->json([
            'valid' => (bool) ($verified['valid'] ?? false)
                && is_string($sha256Actuel)
                && is_string($sha256Scelle)
                && hash_equals((string) $record->certificat_sha256, $sha256Actuel)
                && hash_equals((string) $record->certificat_sha256, $sha256Scelle),
            'algorithm' => $verified['algorithm'] ?? $record->certificat_algorithm,
            'sha256_actuel' => $sha256Actuel,
            'sha256_scelle' => $sha256Scelle,
            'scelle_at' => $record->certificat_scelle_at?->toIso8601String(),
        ]);
    }

    /** @return array<string, mixed> */
    private function traceabilityPayload(CycleElevage $record): array
    {
        $harvests = $record->recoltes()
            ->with(['ventes' => fn ($query) => $query->select([
                'id', 'recolte_id', 'date_vente', 'client_nom', 'quantite_kg', 'montant_total', 'statut', 'numero_facture',
            ])->orderBy('date_vente')->orderBy('id')])
            ->orderBy('date_recolte')
            ->orderBy('id')
            ->get(['id', 'cycle_elevage_id', 'date_recolte', 'type', 'quantite_kg', 'nombre_poissons']);

        return [
            'cycle_id' => (int) $record->id,
            'bassin' => $record->bassin->nom,
            'espece' => $record->espece->nom_commun,
            'date_debut' => $record->date_debut->toDateString(),
            'effectif_depart' => (int) $record->effectif_depart,
            'recoltes' => $harvests->map(static fn ($harvest): array => [
                'id' => (int) $harvest->id,
                'date_recolte' => $harvest->date_recolte->toDateString(),
                'type' => $harvest->type,
                'quantite_kg' => (float) $harvest->quantite_kg,
                'nombre_poissons' => $harvest->nombre_poissons,
                'ventes' => $harvest->ventes->map(static fn ($sale): array => [
                    'id' => (int) $sale->id,
                    'date_vente' => $sale->date_vente->toDateString(),
                    'client_nom' => $sale->client_nom,
                    'quantite_kg' => (float) $sale->quantite_kg,
                    'montant_total' => (float) $sale->montant_total,
                    'statut' => $sale->statut,
                    'numero_facture' => $sale->numero_facture,
                ])->values()->all(),
            ])->values()->all(),
        ];
    }

    public function rapportCsv(Request $request, int $cycle)
    {
        abort_unless($request->user()->canManage(), 403);
        $record = $this->query($request->user())->with(['bassin:id,nom', 'espece:id,nom_commun'])->findOrFail($cycle);
        $rows = [[
            $record->date_debut->toDateString(), 'Ouverture du cycle', $record->bassin->nom, $record->espece->nom_commun,
            (string) $record->effectif_depart, 'alevins', '', 'en_cours', (string) $record->id,
        ]];

        foreach ($record->distributionAliments()->with('aliment:id,nom')->get() as $distribution) {
            $rows[] = [
                $distribution->date_distribution->toDateString(), 'Distribution aliment', $distribution->aliment?->nom ?? '',
                $distribution->observations ?? '', (string) $distribution->quantite_kg, 'kg', (string) $distribution->montant_total,
                '', (string) $distribution->id,
            ];
        }
        foreach ($record->depenses()->get() as $expense) {
            $rows[] = [
                $expense->date_depense->toDateString(), 'Dépense '.$expense->categorie, $expense->description,
                '', (string) $expense->montant, 'montant', (string) $expense->montant, '', (string) $expense->id,
            ];
        }
        foreach ($record->mortalites()->get() as $mortality) {
            $rows[] = [
                $mortality->date_deces->toDateString(), 'Mortalité', $record->bassin->nom,
                trim(($mortality->cause ?? '').' '.($mortality->observations ?? '')), (string) $mortality->nombre,
                'poissons', '', '', (string) $mortality->id,
            ];
        }
        foreach ($record->prelevementEaux()->get() as $sample) {
            $rows[] = [
                $sample->date_prelevement->toDateTimeString(), 'Prélèvement eau', $record->bassin->nom,
                trim('O₂ '.$sample->oxygene_mg_l.' mg/L; pH '.$sample->ph.'; '.($sample->observations ?? '')),
                '', '', '', $sample->alerte_qualite_eau ?? '', (string) $sample->id,
            ];
        }
        foreach ($record->traitements()->get() as $treatment) {
            $rows[] = [
                $treatment->date_traitement->toDateString(), 'Traitement', $record->bassin->nom,
                trim($treatment->produit.'; '.$treatment->motif.'; '.($treatment->observations ?? '')),
                (string) ($treatment->quantite_appliquee ?? ''), '', '', $treatment->avec_arret_recolte ? 'Arrêt récolte' : '',
                (string) $treatment->id,
            ];
        }
        foreach ($record->recoltes()->with('ventes')->get() as $harvest) {
            $rows[] = [
                $harvest->date_recolte->toDateString(), 'Récolte '.$harvest->type, $record->bassin->nom,
                (string) ($harvest->nombre_poissons ?? '').' poissons', (string) $harvest->quantite_kg, 'kg', '', '', (string) $harvest->id,
            ];
            foreach ($harvest->ventes as $sale) {
                $rows[] = [
                    $sale->date_vente->toDateString(), 'Vente', $sale->client_nom,
                    $sale->numero_facture ?? '', (string) $sale->quantite_kg, 'kg', (string) $sale->montant_total,
                    $sale->statut, (string) $sale->id,
                ];
            }
        }

        usort($rows, static fn (array $left, array $right): int => strcmp($left[0], $right[0]));

        return response()->streamDownload(static function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                return;
            }

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Date', 'Événement', 'Bassin / aliment / client', 'Détail', 'Quantité', 'Unité', 'Montant', 'Statut / alerte', 'Référence'], ';', '"', '\\');
            foreach ($rows as $row) {
                fputcsv($stream, $row, ';', '"', '\\');
            }
            fclose($stream);
        }, "rapport-cycle-{$record->id}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function fcr(Request $request, int $cycle): JsonResponse
    {
        $record = $this->query($request->user())->findOrFail($cycle);

        return response()->json(app(FcrService::class)->calculer($record));
    }

    public function fermer(Request $request, int $cycle): JsonResponse
    {
        abort_unless($request->user()->canManage(), 403);
        $record = $this->query($request->user())->findOrFail($cycle);
        $data = app(FermerCycleElevageRequest::class)->validated();

        $closed = DB::transaction(function () use ($record, $data): CycleElevage {
            $locked = CycleElevage::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->statut !== 'en_cours') {
                $this->invalid('cycle', 'Ce cycle est déjà fermé ou annulé.');
            }

            $locked->update([
                'date_fin' => $data['date_fin'],
                'effectif_actuel' => $locked->effectif_actuel ?? $locked->effectif_depart,
                'poids_moyen_fin_g' => $data['poids_moyen_fin_g'] ?? null,
                'statut' => 'termine',
            ]);

            return $locked->refresh();
        });
        app(DashboardCache::class)->forget((int) $request->user()->id);

        return response()->json($closed);
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        if ($record !== null) {
            return;
        }

        $activeCycleExists = CycleElevage::query()
            ->where('bassin_id', $data['bassin_id'])
            ->where('statut', 'en_cours')
            ->exists();

        if ($activeCycleExists) {
            $this->invalid('bassin_id', 'Ce bassin possède déjà un cycle d’élevage en cours.');
        }
    }

    protected function prepareForStore(array $data, User $user): array
    {
        $data['statut'] = 'en_cours';
        $data['date_fin'] = null;
        $data['effectif_actuel'] = $data['effectif_depart'];

        return $data;
    }
}
