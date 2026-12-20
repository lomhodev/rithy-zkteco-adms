<?php

use Illuminate\Support\Facades\Route;
use Rithy\ZktecoAdms\Http\Controllers\ZkDeviceController;

// Admin page for people, kept apart from the device endpoints so it can require a login.
Route::prefix('zk-devices')->group(function () {
    Route::get('/', [ZkDeviceController::class, 'index'])->name('zk-devices.index');
    Route::post('/{device}/sync-users', [ZkDeviceController::class, 'syncUsers'])->name('zk-devices.sync-users');
    Route::post('/{device}/sync-attendance', [ZkDeviceController::class, 'syncAttendance'])->name('zk-devices.sync-attendance');
    Route::post('/{device}/sync-biodata', [ZkDeviceController::class, 'syncBiodata'])->name('zk-devices.sync-biodata');
});
