<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DeviceController;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('api')->prefix('api')->group(function () {
    Route::post('/create_code_device', [DeviceController::class, 'create']);
    Route::post('/update_device', [DeviceController::class, 'update']);
    Route::post('/check_code_device', [DeviceController::class, 'check']); // ✅ mới thêm
});