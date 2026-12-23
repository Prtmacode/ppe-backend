
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DetectionController;
use App\Http\Controllers\RfidAttendanceController;

// =====================================
// PUBLIC API
// =====================================

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);


// =====================================
// API YANG MEMERLUKAN LOGIN
// =====================================

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });


    // =================================
    // KHUSUS ADMIN
    // =================================

    Route::middleware('role:admin')
        ->prefix('admin')
        ->group(function () {

            Route::get('/dashboard/summary', [
                DetectionController::class, 'summary'
            ]);

            Route::get('/detections', [
                DetectionController::class, 'index'
            ]);

            // Registrasi kartu RFID
            Route::post('/rfid/cards', [
                RfidAttendanceController::class, 'registerCard'
            ]);

        });


    // =================================
    // KHUSUS USER
    // =================================

    Route::middleware('role:user')
        ->prefix('user')
        ->group(function () {

            Route::get('/dashboard/summary', [
                DetectionController::class, 'summary'
            ]);

            Route::get('/detections', [
                DetectionController::class, 'index'
            ]);

        });

});


// =====================================
// RFID DEVICE API
// Dilindungi X-RFID-TOKEN
// =====================================

Route::post('/rfid/tap-in', [
    RfidAttendanceController::class, 'tapIn'
]);

Route::post('/rfid/tap-out', [
    RfidAttendanceController::class, 'tapOut'
]);


// =====================================
// API PENERIMA DATA YOLO
// Sementara tetap terbuka
// =====================================

Route::post('/detections', [
    DetectionController::class, 'store'
]);
