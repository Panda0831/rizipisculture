<?php

use App\Http\Controllers\Api\AlimentController;
use App\Http\Controllers\Api\BassinController;
use App\Http\Controllers\Api\CarnetSanitaireController;
use App\Http\Controllers\Api\CycleElevageController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DepenseCycleController;
use App\Http\Controllers\Api\DistributionAlimentController;
use App\Http\Controllers\Api\EspeceController;
use App\Http\Controllers\Api\ExploitationController;
use App\Http\Controllers\Api\MortaliteController;
use App\Http\Controllers\Api\MouvementStockController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PilotageBassinsController;
use App\Http\Controllers\Api\PrelevementEauController;
use App\Http\Controllers\Api\RecolteController;
use App\Http\Controllers\Api\TraitementController;
use App\Http\Controllers\Api\UserManagementController;
use App\Http\Controllers\Api\VenteController;
use Illuminate\Support\Facades\Route;

// API requests come through the Angular app on the same origin. The web middleware
// starts Laravel's session and validates the XSRF token so Breeze authentication
// can protect these routes with the existing session guard.
Route::middleware(['web', 'auth'])->group(function (): void {
    Route::get('me', [UserManagementController::class, 'me']);
    Route::get('users', [UserManagementController::class, 'index']);
    Route::post('users', [UserManagementController::class, 'store']);
    Route::patch('users/{managedUser}', [UserManagementController::class, 'update']);
    Route::post('aliments/{aliment}/restock', [AlimentController::class, 'restock']);
    Route::get('dashboard', DashboardController::class);
    Route::get('pilotage-bassins', PilotageBassinsController::class);
    Route::get('carnet-sanitaire', [CarnetSanitaireController::class, 'index']);
    Route::get('mouvements-stock', [MouvementStockController::class, 'index']);
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::get('cycles-elevage/{cycle}/consommation', [CycleElevageController::class, 'consommation']);
    Route::get('cycles-elevage/{cycle}/finance', [CycleElevageController::class, 'finance']);
    Route::get('cycles-elevage/{cycle}/performance', [CycleElevageController::class, 'performance']);
    Route::get('cycles-elevage/{cycle}/tracabilite', [CycleElevageController::class, 'tracabilite']);
    Route::post('cycles-elevage/{cycle}/certificat', [CycleElevageController::class, 'scellerCertificat']);
    Route::post('cycles-elevage/{cycle}/certificat/verifier', [CycleElevageController::class, 'verifierCertificat']);
    Route::get('cycles-elevage/{cycle}/rapport.csv', [CycleElevageController::class, 'rapportCsv']);
    Route::get('cycles-elevage/{cycle}/fcr', [CycleElevageController::class, 'fcr']);
    Route::post('cycles-elevage/{cycle}/fermer', [CycleElevageController::class, 'fermer']);

    Route::apiResources([
        'exploitations' => ExploitationController::class,
        'bassins' => BassinController::class,
        'especes' => EspeceController::class,
        'cycles-elevage' => CycleElevageController::class,
        'depenses-cycle' => DepenseCycleController::class,
        'aliments' => AlimentController::class,
        'distributions-aliment' => DistributionAlimentController::class,
        'mortalites' => MortaliteController::class,
        'prelevements-eau' => PrelevementEauController::class,
        'traitements' => TraitementController::class,
        'recoltes' => RecolteController::class,
        'ventes' => VenteController::class,
    ]);
});
