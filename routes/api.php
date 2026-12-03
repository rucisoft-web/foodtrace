<?php

use App\Http\Controllers\Api\SapController;
use Illuminate\Support\Facades\Route;

// API untuk SAP Business One. Header: Authorization: Bearer <token per company code>
Route::prefix('v1/sap')->middleware('sap.token')->group(function () {
    Route::post('documents', [SapController::class, 'documents']);       // campuran SO/PO
    Route::post('outbound-docs', [SapController::class, 'documents']);   // SO (obj_type 17)
    Route::post('inbound-docs', [SapController::class, 'documents']);    // PO (obj_type 22)
    Route::get('goods-issues', [SapController::class, 'outbox'])->defaults('type', 'GI');
    Route::get('goods-receipts', [SapController::class, 'outbox'])->defaults('type', 'GR');
    Route::post('ack/{message}', [SapController::class, 'ack']);
});
