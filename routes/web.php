<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\Hh\HhController;
use App\Http\Controllers\InboundController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\OutboundController;
use App\Http\Controllers\SapLogController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\TraceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [\App\Http\Controllers\LandingController::class, 'index'])->name('home');
Route::get('/tentang', [\App\Http\Controllers\LandingController::class, 'index'])->name('landing');
Route::get('/login', [AuthController::class, 'show'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dasbor', [DashboardController::class, 'index'])->middleware('perm:dashboard')->name('dashboard');

    Route::middleware('perm:master')->prefix('master')->name('master.')->group(function () {
        Route::get('barang', [MasterController::class, 'items'])->name('items');
        Route::get('lokasi', [MasterController::class, 'locations'])->name('locations');
        Route::get('mitra', [MasterController::class, 'partners'])->name('partners');
        Route::get('pengguna', [MasterController::class, 'users'])->name('users');
    });

    Route::middleware('perm:inbound')->prefix('inbound')->name('inbound.')->group(function () {
        Route::get('/', [InboundController::class, 'index'])->name('index');
        Route::get('putaway-logs', [InboundController::class, 'putawayLogs'])->name('putaway-logs');
        Route::get('{doc}', [InboundController::class, 'show'])->name('show');
        Route::post('{doc}/area', [InboundController::class, 'setArea'])->middleware('perm:inbound.manage')->name('area');
        Route::post('{doc}/close', [InboundController::class, 'close'])->middleware('perm:inbound.manage')->name('close');
    });

    Route::middleware('perm:outbound')->prefix('outbound')->name('outbound.')->group(function () {
        Route::get('/', [OutboundController::class, 'index'])->name('index');
        Route::get('picking', [OutboundController::class, 'picking'])->name('picking');
        Route::get('{doc}', [OutboundController::class, 'show'])->name('show');
        Route::get('{doc}/picking-list', [OutboundController::class, 'printPicking'])->name('print-picking');
        Route::get('{doc}/surat-jalan', [OutboundController::class, 'printDelivery'])->name('print-delivery');
        Route::post('{doc}/allocate', [OutboundController::class, 'allocate'])->middleware('perm:outbound.manage')->name('allocate');
        Route::post('{doc}/unallocate', [OutboundController::class, 'unallocate'])->middleware('perm:outbound.manage')->name('unallocate');
        Route::post('{doc}/pod', [OutboundController::class, 'pod'])->middleware('perm:outbound.manage')->name('pod');
    });

    Route::middleware('perm:stock')->prefix('stok')->name('stock.')->group(function () {
        Route::get('lpn', [StockController::class, 'lpns'])->name('lpns');
        Route::get('lpn/{lpn}', [StockController::class, 'show'])->name('show');
        Route::get('lpn/{lpn}/label', [StockController::class, 'label'])->name('label');
        Route::post('lpn/{lpn}/status', [StockController::class, 'status'])->middleware('perm:stock.status')->name('status');
        Route::get('ringkasan', [StockController::class, 'summary'])->name('summary');
        Route::get('lokasi', [StockController::class, 'locations'])->name('locations');
        Route::get('mutasi', [StockController::class, 'movements'])->name('movements');
    });

    Route::middleware('perm:count')->prefix('opname')->name('counts.')->group(function () {
        Route::get('/', [CountController::class, 'index'])->name('index');
        Route::get('{count}', [CountController::class, 'show'])->name('show');
        Route::post('{count}/approve', [CountController::class, 'approve'])->middleware('perm:count.approve')->name('approve');
        Route::post('{count}/reject', [CountController::class, 'reject'])->middleware('perm:count.approve')->name('reject');
    });

    Route::middleware('perm:trace')->group(function () {
        Route::get('lacak', [TraceController::class, 'index'])->name('trace.index');
        Route::post('lacak/recall', [TraceController::class, 'recall'])->middleware('perm:stock.status')->name('trace.recall');
    });

    Route::get('integrasi-sap', [SapLogController::class, 'index'])->middleware('perm:sap')->name('sap.index');
    Route::get('integrasi-sap/{message}', [SapLogController::class, 'show'])->middleware('perm:sap')->name('sap.show');

    Route::get('implementasi', [\App\Http\Controllers\ImplementationController::class, 'index'])->middleware('perm:guide')->name('implementation.index');
    Route::get('implementasi/template/{name}', [\App\Http\Controllers\ImplementationController::class, 'template'])->middleware('perm:guide')->name('implementation.template');
    Route::post('implementasi/centang', [\App\Http\Controllers\ImplementationController::class, 'toggle'])->middleware('perm:impl.manage')->name('implementation.toggle');
    Route::get('panduan', [GuideController::class, 'index'])->middleware('perm:guide')->name('guide.index');
    Route::get('panduan/{slug}', [GuideController::class, 'show'])->middleware('perm:guide')->name('guide.show');
});

// ===== Handheld (/hh): layar untuk operator gudang, meniru alur handheld LARGO =====
Route::prefix('hh')->name('hh.')->group(function () {
    Route::get('pengaturan', [HhController::class, 'settings'])->name('settings');
    Route::get('ping', [HhController::class, 'ping'])->name('ping');
    Route::get('login', [HhController::class, 'loginForm'])->name('login');
    Route::post('login', [HhController::class, 'login']);

    Route::middleware(['auth', 'perm:hh'])->group(function () {
        Route::get('/', [HhController::class, 'menu'])->name('menu');
        Route::post('logout', [HhController::class, 'logout'])->name('logout');
        // Inbound
        Route::get('receiving', [HhController::class, 'receivingList'])->name('receiving');
        Route::get('receiving/{doc}', [HhController::class, 'receivingDoc'])->name('receiving.doc');
        Route::post('receiving/{doc}/dock', [HhController::class, 'receivingDock'])->name('receiving.dock');
        Route::get('receiving/{doc}/tally/{line}', [HhController::class, 'tallyForm'])->name('tally');
        Route::post('receiving/{doc}/tally/{line}', [HhController::class, 'tallySave']);
        Route::get('putaway', [HhController::class, 'putawayForm'])->name('putaway');
        Route::post('putaway', [HhController::class, 'putawaySave']);
        // Outbound
        Route::get('picking', [HhController::class, 'pickingList'])->name('picking');
        Route::get('picking/{doc}', [HhController::class, 'pickingDoc'])->name('picking.doc');
        Route::post('picking/{doc}', [HhController::class, 'pickingScan']);
        Route::get('checker', [HhController::class, 'checkerList'])->name('checker');
        Route::get('checker/{doc}', [HhController::class, 'checkerDoc'])->name('checker.doc');
        Route::post('checker/{doc}', [HhController::class, 'checkerScan']);
        Route::get('loading', [HhController::class, 'loadingList'])->name('loading');
        Route::get('loading/{doc}', [HhController::class, 'loadingDoc'])->name('loading.doc');
        Route::post('loading/{doc}', [HhController::class, 'loadingSave']);
        Route::get('pod', [HhController::class, 'podList'])->name('pod');
        Route::get('pod/{doc}', [HhController::class, 'podDoc'])->name('pod.doc');
        Route::post('pod/{doc}', [HhController::class, 'podSave']);
        // Stok (BARU)
        Route::get('cek', [HhController::class, 'inquiry'])->name('inquiry');
        Route::get('pindah', [HhController::class, 'moveForm'])->name('move');
        Route::post('pindah', [HhController::class, 'moveSave']);
        Route::get('status', [HhController::class, 'statusForm'])->name('status');
        Route::post('status', [HhController::class, 'statusSave']);
        Route::get('opname', [HhController::class, 'countList'])->name('count');
        Route::get('opname/{count}', [HhController::class, 'countDoc'])->name('count.doc');
        Route::post('opname/{count}', [HhController::class, 'countSave']);
        Route::post('opname/{count}/submit', [HhController::class, 'countSubmit'])->name('count.submit');
    });
});
