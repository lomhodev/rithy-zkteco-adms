<?php

use Illuminate\Support\Facades\Route;
use Rithy\ZktecoAdms\Http\Controllers\IclockController;

// Strictly for ZKTeco devices, do not change the URI.
Route::get('/iclock/cdata', [IclockController::class, 'handshake']);
Route::post('/iclock/cdata', [IclockController::class, 'receiveRecords']);
Route::get('/iclock/getrequest', [IclockController::class, 'getrequest']);
Route::post('/iclock/devicecmd', [IclockController::class, 'deviceCmd']);
Route::get('/iclock/devicecmd', [IclockController::class, 'deviceCmd']);
