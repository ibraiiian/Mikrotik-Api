<?php

use App\Http\Controllers\Api\AttendanceApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::name('api.')->group(function () {
    Route::get('/attendance', [AttendanceApiController::class, 'getAttendance'])->name('attendance');
    Route::get('/attendance/today', [AttendanceApiController::class, 'getToday'])->name('attendance.today');
    Route::get('/monitoring', [AttendanceApiController::class, 'getMonitoring'])->name('monitoring');
    Route::post('/mikrotik/test', [AttendanceApiController::class, 'testMikrotik'])->name('mikrotik.test');
    Route::post('/attendance/sync', [AttendanceApiController::class, 'syncAttendance'])->name('attendance.sync');
});
