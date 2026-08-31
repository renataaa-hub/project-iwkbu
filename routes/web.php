<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Master;
use App\Http\Controllers\Transaction;
use App\Http\Controllers\Setting;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — IWKBU Monitoring
|--------------------------------------------------------------------------
|
| Route diorganisir per modul:
| 1. Root redirect ke dashboard
| 2. Dashboard (authenticated)
| 3. Master Data (prefix: master)
| 4. Billing & Invoice
| 5. Payment & Verification
| 6. Reports
| 7. Import
| 8. Settings (users, roles, general)
| 9. Audit Log
|
| Semua route di bawah middleware 'auth'.
| Permission di-handle oleh Policy/Middleware di Controller.
|
*/

// Root redirect ke dashboard jika sudah login, ke login jika belum
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// =========================================================
// AUTHENTICATED ROUTES
// =========================================================
Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile (Laravel Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ---------------------------------------------------------
    // TRANSACTION
    // ---------------------------------------------------------
    Route::prefix('transaction')->name('transaction.')->group(function () {
        Route::get('billings/get-vehicles', [Transaction\BillingController::class, 'getVehicles'])->name('billings.get_vehicles');
        Route::resource('billings', Transaction\BillingController::class);
        Route::resource('payments', Transaction\PaymentController::class)->only(['index', 'store', 'destroy']);

        // Rekap Pembayaran (drill-down manual)
        Route::prefix('rekap-pembayaran')->name('rekap-pembayaran.')->group(function () {
            Route::get('/', [Transaction\RekapPembayaranController::class, 'index'])->name('index');
            Route::get('/companies/{company}/vehicle-types', [Transaction\RekapPembayaranController::class, 'vehicles'])->name('vehicles');
            Route::get('/companies/{company}/vehicle-types/{vehicleType}/vehicles', [Transaction\RekapPembayaranController::class, 'vehicleList'])->name('vehicle-list');
            Route::post('/store', [Transaction\RekapPembayaranController::class, 'store'])->name('store');
            Route::get('/history/{vehicle}', [Transaction\RekapPembayaranController::class, 'history'])->name('history');
        });
    });

    // ---------------------------------------------------------
    // MASTER DATA
    // ---------------------------------------------------------
    Route::prefix('master')->name('master.')->group(function () {
        Route::resource('branches', Master\BranchController::class);
        Route::resource('counters', Master\CounterController::class);
        Route::resource('companies', \App\Http\Controllers\Master\CompanyController::class);
        Route::resource('vehicle-types', \App\Http\Controllers\Master\VehicleTypeController::class);
        Route::resource('tariffs', \App\Http\Controllers\Master\TariffController::class);
        Route::resource('vehicles', \App\Http\Controllers\Master\VehicleController::class);
        
        // Documents Upload
        Route::get('documents/{document}/download', [\App\Http\Controllers\Master\DocumentUploadController::class, 'download'])->name('documents.download');
        Route::post('documents/{document}/execute', [\App\Http\Controllers\Master\DocumentUploadController::class, 'execute'])->name('documents.execute');
        Route::resource('documents', \App\Http\Controllers\Master\DocumentUploadController::class)->only(['index', 'store', 'show', 'destroy']);
    });

    // ---------------------------------------------------------
    // BILLING & INVOICE
    // ---------------------------------------------------------
    // Route::resource('billings', Billing\BillingController::class)->only(['index', 'show']);
    // Route::post('billings/generate', [Billing\BillingController::class, 'generate'])->name('billings.generate');
    // Route::resource('invoices', Billing\InvoiceController::class)->only(['index', 'show']);
    // Route::get('invoices/{invoice}/pdf', [Billing\InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');

    // ---------------------------------------------------------
    // PAYMENT
    // ---------------------------------------------------------
    // Route::resource('payments', Payment\PaymentController::class);
    // Route::prefix('payments/verification')->name('payments.verification.')->group(function () {
    //     Route::get('/', [Payment\PaymentVerificationController::class, 'index'])->name('index');
    //     Route::get('/{payment}', [Payment\PaymentVerificationController::class, 'show'])->name('show');
    //     Route::post('/{payment}/approve', [Payment\PaymentVerificationController::class, 'approve'])->name('approve');
    //     Route::post('/{payment}/reject', [Payment\PaymentVerificationController::class, 'reject'])->name('reject');
    // });

    // ---------------------------------------------------------
    // REPORTS
    // ---------------------------------------------------------
    // Route::prefix('reports')->name('reports.')->group(function () {
    //     Route::get('/', [Report\ReportController::class, 'index'])->name('index');
    //     Route::get('/outstanding', [Report\ReportController::class, 'outstanding'])->name('outstanding');
    //     Route::get('/payment', [Report\ReportController::class, 'payment'])->name('payment');
    //     Route::get('/vehicle', [Report\ReportController::class, 'vehicle'])->name('vehicle');
    //     Route::get('/invoice', [Report\ReportController::class, 'invoice'])->name('invoice');
    //     Route::get('/revenue', [Report\ReportController::class, 'revenue'])->name('revenue');
    //     Route::get('/export/{type}', [Report\ReportController::class, 'export'])->name('export');
    // });

    // ---------------------------------------------------------
    // IMPORT
    // ---------------------------------------------------------
    // Route::prefix('imports')->name('imports.')->group(function () {
    //     Route::get('/', [Import\ImportController::class, 'index'])->name('index');
    //     Route::post('/upload', [Import\ImportController::class, 'upload'])->name('upload');
    //     Route::post('/preview', [Import\ImportController::class, 'preview'])->name('preview');
    //     Route::post('/execute', [Import\ImportController::class, 'execute'])->name('execute');
    // });

    // ---------------------------------------------------------
    // SETTINGS / ADMIN
    // ---------------------------------------------------------
    Route::prefix('setting')->name('setting.')->group(function () {
        Route::resource('users', Setting\UserController::class);
        Route::resource('roles', Setting\RoleController::class);
        // Route::get('general', [Setting\SettingController::class, 'index'])->name('general.index');
        // Route::put('general', [Setting\SettingController::class, 'update'])->name('general.update');
    });

    // ---------------------------------------------------------
    // AUDIT LOG
    // ---------------------------------------------------------
    // Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});

require __DIR__.'/auth.php';
