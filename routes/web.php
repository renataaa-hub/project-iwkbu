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

// Root: tamu melihat landing page publik, pengguna yang sudah login langsung ke dashboard
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('landing');
})->name('home');

// =========================================================
// AUTHENTICATED ROUTES
// =========================================================
Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('can:dashboard.view')->name('dashboard');
    Route::get('/dashboard/cabang/{branch}', [DashboardController::class, 'branch'])->middleware('can:dashboard.view')->name('dashboard.branch');
    Route::get('/dashboard/perusahaan/{company}', [DashboardController::class, 'company'])->middleware('can:dashboard.view')->name('dashboard.company');

    // Profile (Laravel Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ---------------------------------------------------------
    // TRANSACTION
    // ---------------------------------------------------------
    Route::prefix('transaction')->name('transaction.')->group(function () {
        Route::get('billings/get-vehicles', [Transaction\BillingController::class, 'getVehicles'])
            ->middleware('can:billings.view')->name('billings.get_vehicles');
        Route::resource('billings', Transaction\BillingController::class)->only(['index', 'create', 'store', 'show', 'destroy'])
            ->middlewareFor(['index', 'show'], 'can:billings.view')
            ->middlewareFor(['create', 'store'], 'can:billings.generate')
            ->middlewareFor('destroy', 'can:billings.delete');
        Route::resource('payments', Transaction\PaymentController::class)->only(['index', 'show', 'store', 'destroy'])
            ->middlewareFor(['index', 'show'], 'can:payments.view')
            ->middlewareFor('store', 'can:payments.create')
            ->middlewareFor('destroy', 'can:payments.delete');
        Route::get('payments/{payment}/proof', [Transaction\PaymentController::class, 'proof'])
            ->middleware('can:payments.view')->name('payments.proof');
        Route::post('payments/{payment}/verify', [Transaction\PaymentController::class, 'verify'])
            ->middleware('can:payments.verify')->name('payments.verify');

        // Kunjungan penagihan: tagihan dicetak -> On Going -> Data Selesai
        Route::post('billings/{billing}/print', [Transaction\CollectionVisitController::class, 'markPrinted'])
            ->middleware('can:visits.manage')->name('billings.print');

        Route::prefix('visits')->name('visits.')->controller(Transaction\CollectionVisitController::class)->group(function () {
            Route::get('ongoing', 'ongoing')->middleware('can:visits.view')->name('ongoing');
            Route::get('completed', 'completed')->middleware('can:visits.completed')->name('completed');
            Route::get('{visit}', 'show')->name('show');
            Route::get('{visit}/report', 'report')->name('report');
            Route::get('{visit}/letter/pdf', 'letterPdf')->name('letter.pdf');
            Route::get('{visit}/signed-letter', 'signedLetter')->name('signed-letter.show');
            Route::get('{visit}/photos/{photo}', 'photo')->name('photos.show');

            Route::middleware('can:visits.manage')->group(function () {
                Route::get('{visit}/letter', 'editLetter')->name('letter.edit');
                Route::put('{visit}/letter', 'updateLetter')->name('letter.update');
                Route::post('{visit}/signed-letter', 'uploadSignedLetter')->name('signed-letter.store');
                Route::post('{visit}/photos', 'storePhoto')->name('photos.store');
                Route::delete('{visit}/photos/{photo}', 'destroyPhoto')->name('photos.destroy');
                Route::patch('{visit}/vehicles', 'updateAllVehicles')->name('vehicles.bulk');
                Route::patch('{visit}/vehicles/{visitVehicle}', 'updateVehicle')->name('vehicles.update');
                Route::post('{visit}/complete', 'complete')->name('complete');
            });
        });

        // Rekap Pembayaran (drill-down manual)
        Route::prefix('rekap-pembayaran')->name('rekap-pembayaran.')->controller(Transaction\RekapPembayaranController::class)->group(function () {
            Route::middleware('can:rekap-pembayaran.view')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/companies/{company}/vehicle-types', 'vehicles')->name('vehicles');
                Route::get('/companies/{company}/vehicle-types/{vehicleType}/vehicles', 'vehicleList')->name('vehicle-list');
                Route::get('/history/{vehicle}', 'history')->name('history');
            });
            Route::post('/store', 'store')->middleware('can:rekap-pembayaran.create')->name('store');
        });
    });

    // ---------------------------------------------------------
    // MASTER DATA
    // ---------------------------------------------------------
    Route::prefix('master')->name('master.')->group(function () {
        // Data master: hak akses mengikuti permission <modul>.view/create/edit/delete
        $masters = [
            'branches' => Master\BranchController::class,
            'companies' => Master\CompanyController::class,
            'vehicle-types' => Master\VehicleTypeController::class,
            'tariffs' => Master\TariffController::class,
            'vehicles' => Master\VehicleController::class,
        ];
        foreach ($masters as $module => $controller) {
            Route::resource($module, $controller)->only(['index', 'store', 'update', 'destroy'])
                ->middlewareFor('index', "can:{$module}.view")
                ->middlewareFor('store', "can:{$module}.create")
                ->middlewareFor('update', "can:{$module}.edit")
                ->middlewareFor('destroy', "can:{$module}.delete");
        }

        // Documents Upload
        Route::controller(Master\DocumentUploadController::class)->prefix('documents')->name('documents.')->group(function () {
            Route::get('{document}/download', 'download')->middleware('can:documents.view')->name('download');
            Route::get('{document}/progress', 'progress')->middleware('can:documents.view')->name('progress');
            Route::post('{document}/execute', 'execute')->middleware('can:imports.execute')->name('execute');
            // Menghapus seluruh data operasional: hanya Super Admin
            Route::post('reset', 'reset')->middleware('can:data.reset')->name('reset');
        });
        Route::resource('documents', Master\DocumentUploadController::class)->only(['index', 'store', 'show', 'destroy'])
            ->middlewareFor(['index', 'show'], 'can:documents.view')
            ->middlewareFor('store', 'can:documents.upload')
            ->middlewareFor('destroy', 'can:documents.delete');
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
        Route::patch('users/{user}/activate', [Setting\UserController::class, 'activate'])
            ->middleware('can:users.edit')->name('users.activate');
        Route::resource('users', Setting\UserController::class)->only(['index', 'store', 'update', 'destroy'])
            ->middlewareFor('index', 'can:users.view')
            ->middlewareFor('store', 'can:users.create')
            ->middlewareFor('update', 'can:users.edit')
            ->middlewareFor('destroy', 'can:users.delete');
        Route::resource('roles', Setting\RoleController::class)->only(['index', 'update'])
            ->middlewareFor('index', 'can:roles.view')
            ->middlewareFor('update', 'can:roles.edit');
        // Route::get('general', [Setting\SettingController::class, 'index'])->name('general.index');
        // Route::put('general', [Setting\SettingController::class, 'update'])->name('general.update');
    });

    // ---------------------------------------------------------
    // AUDIT LOG
    // ---------------------------------------------------------
    // Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});

require __DIR__.'/auth.php';
