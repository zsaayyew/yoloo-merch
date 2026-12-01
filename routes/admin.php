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
use App\Http\Controllers\Admin\Account\UserController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Catalog\CategoryController;
use App\Http\Controllers\Admin\Catalog\PricingConfigurationController;
use App\Http\Controllers\Admin\Catalog\ProductController;
use App\Http\Controllers\Admin\Catalog\ProductOptionController;
use App\Http\Controllers\Admin\Content\AboutContentController;
use App\Http\Controllers\Admin\Content\CollaborationController;
use App\Http\Controllers\Admin\Content\GalleryCategoryController;
use App\Http\Controllers\Admin\Content\GalleryItemController;
use App\Http\Controllers\Admin\Content\HomepageContentController;
use App\Http\Controllers\Admin\Content\MediaController;
use App\Http\Controllers\Admin\Content\SiteSettingController;
use App\Http\Controllers\Admin\Content\TestimonialController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Finance\ExpenseCategoryController;
use App\Http\Controllers\Admin\Finance\ExpenseController;
use App\Http\Controllers\Admin\Finance\PaymentController;
use App\Http\Controllers\Admin\Finance\PaymentProofController;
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
use App\Http\Controllers\Admin\Sales\CustomerStatusController;
use App\Http\Controllers\Admin\Sales\OrderCancellationController;
use App\Http\Controllers\Admin\Sales\OrderController;
use App\Http\Controllers\Admin\Sales\OrderStatusController;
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
        // PRD-05 FIN - pengaturan QRIS (FIN-FR-020): semua boleh melihat, hanya Owner yang boleh mengubah
        Route::get('payment-settings', [PaymentSettingController::class, 'index'])->name('payment-settings.index');
        Route::put('payment-settings/qris', [PaymentSettingController::class, 'update'])->name('payment-settings.update');
        // PRD-05 FIN - pengeluaran (FIN-FR-012)
        Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::get('expenses/{expense}/edit', [ExpenseController::class, 'edit'])
            ->whereNumber('expense')->name('expenses.edit');
        Route::put('expenses/{expense}', [ExpenseController::class, 'update'])
            ->whereNumber('expense')->name('expenses.update');
        Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])
            ->whereNumber('expense')->name('expenses.destroy');

        Route::get('expense-categories', [ExpenseCategoryController::class, 'index'])->name('expense-categories.index');
        Route::post('expense-categories', [ExpenseCategoryController::class, 'store'])->name('expense-categories.store');
        Route::put('expense-categories/{expenseCategory}', [ExpenseCategoryController::class, 'update'])
            ->whereNumber('expenseCategory')->name('expense-categories.update');
        // PRD-04 ADM - konten (ADM-FR-003, ADM-FR-007)
        Route::prefix('content')->name('content.')->group(function () {
            Route::get('homepage', [HomepageContentController::class, 'edit'])->name('homepage.edit');
            Route::put('homepage', [HomepageContentController::class, 'update'])->name('homepage.update');

            Route::get('about', [AboutContentController::class, 'edit'])->name('about.edit');
            Route::put('about', [AboutContentController::class, 'update'])->name('about.update');

            Route::get('settings', [SiteSettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SiteSettingController::class, 'update'])->name('settings.update');

            Route::resource('testimonials', TestimonialController::class)->except(['show']);
            Route::patch('testimonials/{testimonial}/publish', [TestimonialController::class, 'publish'])
                ->name('testimonials.publish');

            Route::resource('collaborations', CollaborationController::class)->except(['show']);
            Route::patch('collaborations/{collaboration}/publish', [CollaborationController::class, 'publish'])
                ->name('collaborations.publish');

            Route::resource('gallery-categories', GalleryCategoryController::class)->except(['show']);

            Route::resource('gallery', GalleryItemController::class)->except(['show']);
            Route::patch('gallery/{gallery}/publish', [GalleryItemController::class, 'publish'])
                ->name('gallery.publish');
        });

        // PRD-04 ADM - katalog dan konfigurasi harga (ADM-FR-004 s.d. ADM-FR-006)
        Route::resource('categories', CategoryController::class)->except(['show']);

        Route::resource('products', ProductController::class)->except(['show', 'destroy']);
        Route::patch('products/{product}/archive', [ProductController::class, 'archive'])
            ->name('products.archive');
        Route::patch('products/{product}/images/{image}/primary', [ProductController::class, 'primaryImage'])
            ->name('products.images.primary');
        Route::delete('products/{product}/images/{image}', [ProductController::class, 'destroyImage'])
            ->name('products.images.destroy');

        Route::get('products/{product}/options', [ProductOptionController::class, 'index'])
            ->name('products.options.index');
        Route::post('products/{product}/options', [ProductOptionController::class, 'storeGroup'])
            ->name('products.options.store');
        Route::delete('products/{product}/options/{group}', [ProductOptionController::class, 'destroyGroup'])
            ->name('products.options.destroy');
        Route::post('products/{product}/options/{group}/values', [ProductOptionController::class, 'storeValue'])
            ->name('products.options.values.store');
        Route::patch('products/{product}/options/{group}/values/{value}/toggle', [ProductOptionController::class, 'toggleValue'])
            ->name('products.options.values.toggle');
        Route::delete('products/{product}/options/{group}/values/{value}', [ProductOptionController::class, 'destroyValue'])
            ->name('products.options.values.destroy');

        Route::get('pricing', [PricingConfigurationController::class, 'index'])->name('pricing.index');
        Route::get('pricing/{product}/create', [PricingConfigurationController::class, 'create'])
            ->name('pricing.create');
        Route::post('pricing/{product}', [PricingConfigurationController::class, 'store'])
            ->name('pricing.store');
        Route::get('pricing/configuration/{pricing}/edit', [PricingConfigurationController::class, 'edit'])
            ->name('pricing.edit');
        Route::put('pricing/configuration/{pricing}', [PricingConfigurationController::class, 'update'])
            ->name('pricing.update');
        Route::patch('pricing/configuration/{pricing}/toggle', [PricingConfigurationController::class, 'toggle'])
            ->name('pricing.toggle');

        // PRD-04 ADM - media (ADM-FR-008)
        Route::get('media', [MediaController::class, 'index'])->name('media.index');
        Route::post('media', [MediaController::class, 'store'])->name('media.store');
        Route::patch('media/{media}', [MediaController::class, 'update'])->name('media.update');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

        // PRD-04 ADM - user management, hanya Owner (ADM-FR-009)
        Route::resource('users', UserController::class)
            ->except(['show'])
            ->middleware('role:owner');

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

        // PRD-05 FIN - status pengerjaan dan pembatalan order (FIN-FR-010, FIN-FR-016; batal: Owner via policy)
        Route::patch('orders/{order}/status', [OrderStatusController::class, 'update'])
            ->whereNumber('order')->name('orders.status.update');
        Route::post('orders/{order}/cancel', [OrderCancellationController::class, 'store'])
            ->whereNumber('order')->name('orders.cancel');

        // PRD-05 FIN - pembayaran, void, refund (FIN-FR-008, 009, 019; void dan refund: Owner via policy)
        Route::post('orders/{order}/payments', [PaymentController::class, 'store'])
            ->whereNumber('order')->name('orders.payments.store');
        Route::get('orders/{order}/payment-proofs/{paymentProof}/download', [PaymentProofController::class, 'download'])
            ->whereNumber('order')->whereNumber('paymentProof')->name('orders.payment-proofs.download');
        Route::post('orders/{order}/payment-proofs/{paymentProof}/verify', [PaymentProofController::class, 'verify'])
            ->whereNumber('order')->whereNumber('paymentProof')->name('orders.payment-proofs.verify');
        Route::post('orders/{order}/payment-proofs/{paymentProof}/reject', [PaymentProofController::class, 'reject'])
            ->whereNumber('order')->whereNumber('paymentProof')->name('orders.payment-proofs.reject');
        Route::post('payments/{payment}/void', [PaymentVoidController::class, 'store'])
            ->whereNumber('payment')->name('payments.void');
        Route::post('payments/{payment}/refunds', [RefundController::class, 'store'])
            ->whereNumber('payment')->name('payments.refunds.store');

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
        Route::patch('customers/{customer}/status', [CustomerStatusController::class, 'update'])
            ->whereNumber('customer')->name('customers.status.update');
    });
});

// PRD-04 ADM - dashboard, konten, katalog, harga, media, user (Owner)

// PRD-05 FIN - (sisa) transaksi manual, invoice, pengeluaran, laporan, QRIS
// PRD-05 FIN - (sisa) status order, pembatalan, pembayaran, refund, invoice, pengeluaran, laporan, QRIS
