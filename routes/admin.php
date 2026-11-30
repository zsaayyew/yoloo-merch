<?php

/*
|--------------------------------------------------------------------------
| Route Admin Dashboard
|--------------------------------------------------------------------------
| Di-load dari routes/web.php dengan: require __DIR__.'/admin.php';
| Semua route di sini memakai prefix "admin", nama "admin.*",
| middleware auth + active, dan role:owner untuk aksi khusus Owner.
| Daftar route lengkap ada di dokumen rancangan bagian 4.5.
*/

use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Content\GalleryItemController;
use App\Http\Controllers\Admin\Content\GalleryCategoryController;
use App\Http\Controllers\Admin\Content\TestimonialController;
use App\Http\Controllers\Admin\Content\CollaborationController;
use App\Http\Controllers\Admin\Content\SiteSettingController;
use App\Http\Controllers\Admin\Catalog\CategoryController;
use App\Http\Controllers\Admin\Catalog\ProductController;
use App\Http\Controllers\Admin\Catalog\PricingConfigurationController;
use App\Http\Controllers\Admin\Account\UserController;
use App\Http\Controllers\Admin\Finance\ExpenseCategoryController;
use App\Http\Controllers\Admin\Finance\ExpenseController;
use App\Http\Controllers\Admin\Finance\InvoiceController;
use App\Http\Controllers\Admin\Finance\PaymentController;
use App\Http\Controllers\Admin\Finance\PaymentSettingController;
use App\Http\Controllers\Admin\Finance\PaymentVoidController;
use App\Http\Controllers\Admin\Finance\RefundController;
use App\Http\Controllers\Admin\Finance\ReportController;
use App\Http\Controllers\Admin\Sales\AttachmentDownloadController;
use App\Http\Controllers\Admin\Sales\OrderCancellationController;
use App\Http\Controllers\Admin\Sales\OrderStatusController;
use App\Http\Controllers\Admin\Sales\CustomerController;
use App\Http\Controllers\Admin\Sales\OrderController;
use App\Http\Controllers\Admin\Sales\QuotationController;
use App\Http\Controllers\Admin\Sales\RequestConversionController;
use App\Http\Controllers\Admin\Sales\RequestStatusController;
use Illuminate\Support\Facades\Route;

// PRD-04 ADM - login/logout (ADM-FR-001)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])
        ->middleware('throttle:admin-login')
        ->name('login.store');

    Route::middleware(['auth', 'active', 'role:owner,admin'])->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        Route::resource('content/gallery', GalleryItemController::class)
            ->except(['show'])
            ->names('content.gallery');
        Route::resource('content/gallery-categories', GalleryCategoryController::class)
            ->except(['show'])
            ->names('content.gallery-categories');
        Route::resource('content/testimonials', TestimonialController::class)->except(['show'])->names('content.testimonials');
        Route::resource('content/collaborations', CollaborationController::class)->except(['show'])->names('content.collaborations');
        Route::get('content/settings', [SiteSettingController::class, 'edit'])->name('content.settings.edit');
        Route::put('content/settings', [SiteSettingController::class, 'update'])->name('content.settings.update');

        Route::resource('categories', CategoryController::class)->except(['show'])->names('categories');
        Route::resource('products', ProductController::class)->except(['show'])->names('products');
        Route::get('pricing', [PricingConfigurationController::class, 'index'])->name('pricing.index');
        Route::get('pricing/{product}/edit', [PricingConfigurationController::class, 'edit'])->name('pricing.edit');
        Route::put('pricing/{product}', [PricingConfigurationController::class, 'update'])->name('pricing.update');

        // PRD-05 FIN - daftar & detail order/request (FIN-FR-001, FIN-FR-002)
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{order}/edit', [OrderController::class, 'edit'])->whereNumber('order')->name('orders.edit');
        Route::put('orders/{order}', [OrderController::class, 'update'])->whereNumber('order')->name('orders.update');
        Route::patch('orders/{order}/notes', [OrderController::class, 'updateInternalNotes'])->whereNumber('order')->name('orders.notes.update');
        Route::get('orders/{order}', [OrderController::class, 'show'])
            ->whereNumber('order')->name('orders.show');
        Route::get('requests/{orderRequest}', [OrderController::class, 'showRequest'])
            ->whereNumber('orderRequest')->name('requests.show');
        Route::get('attachments/{attachment}/download', AttachmentDownloadController::class)
            ->whereNumber('attachment')->name('attachments.download');
        Route::patch('orders/{order}/status', [OrderStatusController::class, 'update'])
            ->whereNumber('order')->name('orders.status.update');
        Route::patch('orders/{order}/cancel', [OrderCancellationController::class, 'update'])
            ->middleware('role:owner')->whereNumber('order')->name('orders.cancel');
        Route::post('orders/{order}/payments', [PaymentController::class, 'store'])
            ->whereNumber('order')->name('orders.payments.store');
        Route::post('payments/{payment}/void', [PaymentVoidController::class, 'update'])
            ->middleware('role:owner')->whereNumber('payment')->name('payments.void');
        Route::post('payments/{payment}/refunds', [RefundController::class, 'store'])
            ->middleware('role:owner')->whereNumber('payment')->name('payments.refunds.store');

        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->whereNumber('invoice')->name('invoices.show');
        Route::get('invoices/{invoice}/download', [InvoiceController::class, 'download'])->whereNumber('invoice')->name('invoices.download');
        Route::post('orders/{order}/invoices', [InvoiceController::class, 'store'])->whereNumber('order')->name('orders.invoices.store');
        Route::post('invoices/{invoice}/revise', [InvoiceController::class, 'revise'])
            ->middleware('role:owner')->whereNumber('invoice')->name('invoices.revise');
        Route::patch('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])
            ->middleware('role:owner')->whereNumber('invoice')->name('invoices.cancel');

        Route::resource('expenses', ExpenseController::class)->except(['show', 'destroy'])->names('expenses');
        Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])->whereNumber('expense')->name('expenses.destroy');
        Route::resource('expense-categories', ExpenseCategoryController::class)->except(['show', 'destroy'])->names('expense-categories');
        Route::delete('expense-categories/{expense_category}', [ExpenseCategoryController::class, 'destroy'])
            ->whereNumber('expense_category')->name('expense-categories.destroy');
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('payment-settings', [PaymentSettingController::class, 'show'])->name('payment-settings.show');
        Route::get('payment-settings/qris-image', [PaymentSettingController::class, 'image'])->name('payment-settings.image');
        Route::put('payment-settings', [PaymentSettingController::class, 'update'])->middleware('role:owner')->name('payment-settings.update');

        Route::resource('users', UserController::class)->except(['show', 'destroy'])->middleware('role:owner')->names('users');
        Route::patch('users/{user}/deactivate', [UserController::class, 'destroy'])->middleware('role:owner')->whereNumber('user')->name('users.destroy');

        // PRD-05 FIN - review request, penawaran, konversi sekali (FIN-FR-003, 004, 005)
        Route::patch('requests/{orderRequest}/status', [RequestStatusController::class, 'update'])
            ->whereNumber('orderRequest')->name('requests.status.update');
        Route::put('requests/{orderRequest}/quotation', [QuotationController::class, 'update'])
            ->whereNumber('orderRequest')->name('requests.quotation.update');
        Route::post('requests/{orderRequest}/convert', [RequestConversionController::class, 'store'])
            ->whereNumber('orderRequest')->name('requests.convert');

        // PRD-05 FIN - pelanggan (FIN-FR-011)
        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])
            ->whereNumber('customer')->name('customers.show');
        Route::get('customers/{customer}/edit', [CustomerController::class, 'edit'])
            ->whereNumber('customer')->name('customers.edit');
        Route::put('customers/{customer}', [CustomerController::class, 'update'])
            ->whereNumber('customer')->name('customers.update');
    });
});

// PRD-04 ADM - dashboard, konten, katalog, harga, media, user (Owner)

// PRD-05 FIN - (sisa) status order, pembatalan, pembayaran, refund, invoice, pengeluaran, laporan, QRIS
