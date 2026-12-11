<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EtiquetteController;
use App\Http\Controllers\Api\V1\EvaluationController;
use App\Http\Controllers\Api\V1\MenuCycleController;
use App\Http\Controllers\Api\V1\PatientController;
use App\Http\Controllers\Api\V1\PrescriptionController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('api.auth')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::middleware('role:ahli_gizi,admin')->group(function (): void {
            Route::get('/patients', [PatientController::class, 'index']);
            Route::post('/patients', [PatientController::class, 'store']);
            Route::post('/patients/import', [PatientController::class, 'import']);
            Route::get('/patients/{patient}', [PatientController::class, 'show']);
            Route::patch('/patients/{patient}', [PatientController::class, 'update']);
            Route::get('/patients/{patient}/records', [PatientController::class, 'records']);
            Route::post('/patients/{patient}/records', [PatientController::class, 'storeRecord']);

            Route::get('/menu-cycle', [MenuCycleController::class, 'show']);
            Route::put('/menu-cycle', [MenuCycleController::class, 'update']);

            Route::get('/evaluation/summary', [EvaluationController::class, 'summary']);
            Route::post('/evaluation/run', [EvaluationController::class, 'run']);
            Route::post('/evaluation/blind-test', [EvaluationController::class, 'storeBlindTest']);
        });

        Route::middleware('role:ahli_gizi')->group(function (): void {
            Route::post('/prescriptions/generate/{record_id}', [PrescriptionController::class, 'generate']);
            Route::post('/prescriptions/{record_id}/validate', [PrescriptionController::class, 'validatePrescription']);
        });

        Route::middleware('role:ahli_gizi,juru_masak')->group(function (): void {
            Route::get('/etiquette', [EtiquetteController::class, 'index']);
            Route::get('/etiquette/{patient_id}', [EtiquetteController::class, 'showByPatient']);
        });

        Route::middleware('role:juru_masak')->group(function (): void {
            Route::post('/etiquette/{etiket_id}/print', [EtiquetteController::class, 'print']);
            Route::post('/etiquette/print-all', [EtiquetteController::class, 'printAll']);
        });

        Route::middleware('role:admin')->group(function (): void {
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::patch('/users/{user}', [UserController::class, 'update']);
        });
    });
});
