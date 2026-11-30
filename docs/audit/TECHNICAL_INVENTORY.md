# Inventaris Teknis YOLOO Merch

## Ringkasan stack dan batas pemeriksaan

| Area | Fakta source/config |
|---|---|
| Backend/framework | PHP `^8.3`, Laravel `^13.17` dari `composer.json` (AI_CONTEXT menyebut Laravel 11+, sehingga versi README/context tidak sepenuhnya diselaraskan dengan dependency aktual). |
| Bahasa | PHP, Blade, JavaScript ES modules, CSS/Tailwind. |
| Database | Laravel DB abstraction/Eloquent; `config/database.php` mendukung konfigurasi environment; migration menggunakan schema builder. AI_CONTEXT menyebut MySQL. Credential/connection runtime tidak dicetak dalam laporan. |
| Template | Blade. |
| CSS | Tailwind CSS `^4` via `@tailwindcss/vite`; custom CSS entry `app.css`, `public.css`, `admin.css`; tidak teridentifikasi Bootstrap/SASS. |
| JavaScript | Vanilla ES modules; tidak ada React/Vue/Alpine pada package manifest. |
| Package manager/build | Composer + npm/package-lock, Vite `^8`, Laravel Vite plugin, Tailwind Vite plugin. |
| Auth | Laravel session/web guard, `LoginController`, `EnsureUserIsActive`, alias role/active pada `bootstrap/app.php`; route registration aktual memakai `auth` + `active`. |
| File storage | Laravel local/private dan public disks pada `config/filesystems.php`; public URL `/storage`, symlink config `public/storage`; upload code menyimpan file order private. |
| Test | PHPUnit 12 / Laravel test runner; 122 passed, 503 assertions pada audit run. 11 test files terdaftar. |
| PDF | `barryvdh/laravel-dompdf` `^3.1`. |
| External integrations | Email melalui Laravel mail; link WhatsApp `wa.me`; QRIS dirancang sebagai pencatatan/manual instruction. Tidak ditemukan payment gateway/WhatsApp API. |
| Current runtime verification | `php artisan route:list --json` menghasilkan 43 route total: 16 admin, 23 public app, 4 framework/Boost/storage/health. Route listing tidak menguji respons HTTP. |

## Peta folder

| Path | Isi/fungsi | Ketergantungan/penggunaan |
|---|---|---|
| `app/Console/Commands` | `PurgeExpiredOrderingData` untuk lifecycle data upload/order lama | Ordering; scheduling/config perlu diverifikasi runtime. |
| `app/Enums` | Status role, product, price, order, request, payment, refund, expense, attachment | Dipakai validation, workflow dan tampilan status. |
| `app/Http/Controllers/PublicSite` | Company profile, katalog, cart, checkout, custom order, attachment | Route `routes/public.php`; memanggil service/request/views. |
| `app/Http/Controllers/Admin` | Auth, account, content, catalog, sales, finance, dashboard | Harus dipasangkan dengan route/role; banyak route belum terdaftar. |
| `app/Http/Requests` | Validation untuk public dan admin forms | Dipanggil controller; jadi sumber label/error messages. |
| `app/Http/Middleware` | Active user dan role gate | Alias di bootstrap; beberapa route tidak menerapkan role middleware pada daftar aktual. |
| `app/Mail` | `OrderSubmissionReceived` | Email pengajuan order; provider/config runtime belum diverifikasi. |
| `app/Models` | 32 model domain/admin | Sumber casts/relations/fillable; sebagian model seperti catalog/ADM awalnya minim konfigurasi. |
| `app/Policies` | 7 policies order, payment, refund, invoice, payment-method, user/request | Harus dipanggil route/controller; keberadaan class bukan bukti permission endpoint. |
| `app/Providers` | Service provider | Registrasi aplikasi/service. |
| `app/Services/Audit` | Audit event logger | Dipakai tindakan sensitif Owner; penggunaan semua alur belum terverifikasi. |
| `app/Services/Catalog` | `CatalogData`, `PriceCalculator`, configuration validator/payload builder | CAT → ORD; unit tests price calculator. |
| `app/Services/Ordering` | Cart, attachments, submissions, code generator | Guest ordering; tidak ada dedicated feature suite ordering. |
| `app/Services/Sales` | Transaction calculator, status transitions, quote conversion | FIN sales flows; unit/persistence tests sebagian. |
| `app/Services/Finance` | Payment ledger, invoice, report | FIN ledger/PDF/report; route coverage belum lengkap. |
| `app/Support` | Money/phone number helpers | Validasi/format uang dan kontak. |
| `bootstrap` | Laravel app config, middleware aliases/guest redirect | Routing `web.php`, exception configuration. |
| `config` | app/auth/database/filesystem/mail/session/cache/queue/logging dan domain admin | Environment-specific; `.env` tidak diinventarisasi nilainya untuk melindungi secret. |
| `database/migrations` | 35 migration total: framework 3 + domain 32 | Skema utama, namun sejumlah migration ADM hanya stub. |
| `database/seeders` | 9 seeder files | DatabaseSeeder hanya memanggil role/owner/admin; demo ORD/public dan gallery-category tidak otomatis dipanggil. |
| `database/factories` | User factory | Fixture/auth test. |
| `database/dumps` | SQL snapshot `yoloo_merch.sql` | Contains migration, roles and user rows/password hashes; treat as sensitive artifact. |
| `resources/views` | 175 Blade files, public/admin/components/layouts/sections | UI layer; route/controller provide data. |
| `resources/css`, `resources/js` | 22 stylesheet/script files | Vite entry points in `vite.config.js`. |
| `public` | 6 tracked asset/entry files (favicon, brand images, robots, index) | Publicly served static content. |
| `tests` | 11 test files | Feature/domain and unit test suites. |
| `docs` | Master PRD, AI_CONTEXT, README, audit output | Source of requirements and team ownership. |

## Route inventory — aktual dari `route:list`

### Public application routes (23)

| Route name | Method/path | Controller/action | Domain/notes |
|---|---|---|---|
| `home` | GET `/` | `HomeController@index` | CP |
| `about` | GET `/tentang-kami` | `AboutController@index` | CP |
| `reviews` | GET `/ulasan-kolaborasi` | `ReviewController@index` | CP; content collection currently empty. |
| `gallery` | GET `/galeri` | `GalleryController@index` | CP; collections currently empty. |
| `contact` | GET `/kontak` | `ContactController@index` | CP/settings. |
| `catalog.index` | GET `/produk` | `CatalogController@index` | CAT |
| `catalog.category` | GET `/produk/kategori/{category:slug}` | `CatalogController@category` | CAT |
| `products.show` | GET `/produk/{product:slug}` | `ProductController@show` | CAT |
| `products.estimate` | POST `/produk/{product:slug}/estimasi` | `PriceEstimateController` | CAT |
| `cart.index` | GET `/keranjang` | `CartController@index` | ORD |
| `cart.store` | POST `/keranjang` | `CartController@store` | ORD |
| `cart.update` | PATCH `/keranjang/{cartItem}` | `CartController@update` | ORD |
| `cart.destroy` | DELETE `/keranjang/{cartItem}` | `CartController@destroy` | ORD |
| `checkout.customer` | GET `/checkout` | `CheckoutController@customer` | ORD |
| `checkout.customer.store` | POST `/checkout` | `CheckoutController@storeCustomer` | ORD |
| `checkout.summary` | GET `/checkout/ringkasan` | `CheckoutController@summary` | ORD |
| `checkout.submit` | POST `/checkout/kirim` | `CheckoutController@submit` | ORD, throttle 5/10 min |
| `orders.success` | GET `/pesanan/berhasil/{code}` | `CheckoutController@success` | ORD |
| `custom-orders.create` | GET `/custom-order` | `CustomOrderController@create` | ORD |
| `custom-orders.store` | POST `/custom-order` | `CustomOrderController@store` | ORD, throttle 5/10 min |
| `custom-orders.success` | GET `/custom-order/berhasil/{code}` | `CustomOrderController@success` | ORD |
| `attachments.store` | POST `/lampiran` | `AttachmentController@store` | ORD, throttle 30/min |
| `attachments.destroy` | DELETE `/lampiran/{attachment}` | `AttachmentController@destroy` | ORD |

### Admin application routes (16)

All below run under `web`, `auth`, `active`, except login actions. `role:owner` is not displayed as middleware on any route in current route listing.

| Route name | Method/path | Controller/action |
|---|---|---|
| `admin.login` | GET `/admin/login` | `LoginController@create` |
| `admin.login.store` | POST `/admin/login` | `LoginController@store`, throttle `admin-login` |
| `admin.logout` | POST `/admin/logout` | `LoginController@destroy` |
| `admin.dashboard` | GET `/admin/dashboard` | `DashboardController` |
| `admin.orders.index` | GET `/admin/orders` | `OrderController@index` |
| `admin.orders.show` | GET `/admin/orders/{order}` | `OrderController@show` |
| `admin.requests.show` | GET `/admin/requests/{orderRequest}` | `OrderController@showRequest` |
| `admin.requests.convert` | POST `/admin/requests/{orderRequest}/convert` | `RequestConversionController@store` |
| `admin.requests.quotation.update` | PUT `/admin/requests/{orderRequest}/quotation` | `QuotationController@update` |
| `admin.requests.status.update` | PATCH `/admin/requests/{orderRequest}/status` | `RequestStatusController@update` |
| `admin.customers.index` | GET `/admin/customers` | `CustomerController@index` |
| `admin.customers.store` | POST `/admin/customers` | `CustomerController@store` |
| `admin.customers.create` | GET `/admin/customers/create` | `CustomerController@create` |
| `admin.customers.show` | GET `/admin/customers/{customer}` | `CustomerController@show` |
| `admin.customers.update` | PUT `/admin/customers/{customer}` | `CustomerController@update` |
| `admin.customers.edit` | GET `/admin/customers/{customer}/edit` | `CustomerController@edit` |

Actual route gaps despite controller/view files: CMS CRUD, product/category/pricing CRUD, media, user management, manual order create/edit, order status/cancel, attachment download, payments/void/refund, invoices, expenses/categories, reports, and payment settings. Internal `routes/admin.php` contains only the dashboard, order/request and customer routes.

### Framework/Boost routes (4)

`POST _boost/browser-logs` (Boost), `GET|HEAD storage/{path}` and `PUT storage/{path}` (Laravel local disk serving), and `GET|HEAD up` (health check). Tidak ada API route khusus ditemukan.

## Controller, model, request, service inventory

### Controllers (44 files)

`PublicSite/CompanyProfile`: `HomeController`, `AboutController`, `ReviewController`, `GalleryController`, `ContactController`.

`PublicSite/Catalog`: `CatalogController`, `ProductController`, `PriceEstimateController`.

`PublicSite/Ordering`: `CartController`, `CheckoutController`, `CustomOrderController`, `AttachmentController`.

`Admin`: `DashboardController`; `Auth/LoginController`; `Account/UserController`; `Content/{HomepageContentController,AboutContentController,SiteSettingController,MediaController,TestimonialController,CollaborationController,GalleryItemController,GalleryCategoryController}`; `Catalog/{CategoryController,ProductController,ProductOptionController,PricingConfigurationController}`; `Sales/{OrderController,OrderStatusController,RequestStatusController,QuotationController,RequestConversionController,OrderCancellationController,AttachmentDownloadController,CustomerController}`; `Finance/{ExpenseCategoryController,ExpenseController,InvoiceController,PaymentController,PaymentSettingController,PaymentVoidController,RefundController,ReportController}`.

### Models (32 files)

`User`, `Role`, `AuditLog`, `SiteContent`, `SiteSetting`, `Media`, `Testimonial`, `Collaboration`, `GalleryCategory`, `GalleryItem`, `Category`, `Product`, `ProductImage`, `OptionGroup`, `OptionValue`, `PricingConfiguration`, `Customer`, `Cart`, `CartItem`, `OrderRequest`, `Order`, `OrderItem`, `OrderAttachment`, `SubmissionToken`, `OrderStatusHistory`, `Payment`, `Refund`, `PaymentMethodConfiguration`, `Invoice`, `InvoiceSnapshot`, `ExpenseCategory`, `Expense`.

### Form requests (40 files)

Public: `AddCartItemRequest`, `CheckoutCustomerRequest`, `CustomOrderRequest`, `PriceEstimateRequest`, `SubmitOrderRequest`, `UpdateCartItemRequest`, `UploadAttachmentRequest`.

Admin Auth: `LoginRequest`. Account: `UserRequest`. Catalog: `CategoryRequest`, `PricingConfigurationRequest`, `ProductOptionRequest`, `ProductRequest`. Content: `AboutContentRequest`, `CollaborationRequest`, `GalleryCategoryRequest`, `GalleryItemRequest`, `HomepageContentRequest`, `MediaUploadRequest`, `SiteSettingRequest`, `TestimonialRequest`. Sales/requests: `ManualOrderRequest`, `UpdateOrderStatusRequest`, `UpdateRequestStatusRequest`, `QuotationRequest`, `ConvertToOrderRequest`, `CancelOrderRequest`, `CustomerRequest`, `ChangeRequestStatusRequest`, `ConvertRequestRequest`, `CustomerRequest`, `QuotationRequest`. Finance: `CancelInvoiceRequest`, `ExpenseCategoryRequest`, `ExpenseRequest`, `PaymentSettingRequest`, `ReportFilterRequest`, `StorePaymentRequest`, `StoreRefundRequest`, `VoidPaymentRequest`. (Terdapat beberapa request name berdekatan/duplikat tujuan dalam namespace berbeda.)

### Middleware, policy, support

Middleware: `EnsureUserHasRole`, `EnsureUserIsActive`. Policies: `InvoicePolicy`, `OrderPolicy`, `OrderRequestPolicy`, `PaymentMethodConfigurationPolicy`, `PaymentPolicy`, `RefundPolicy`, `UserPolicy`. Support: `Money`, `PhoneNumber`; enums ada 13+ domain values; console command: `PurgeExpiredOrderingData`.

## Database/migration inventory

| Migration group | Tables | Domain | Audit notes |
|---|---|---|---|
| Laravel 0001–0003 | users, cache, jobs | Framework | Standard project tables. |
| 01–02 | roles, user role/status | ADM | Auth model baseline. |
| 03–09 | media, site_contents, site_settings, testimonials, collaborations, gallery_categories, gallery_items | ADM | 03, 06, 07, 08, 09 are scaffold stubs (`id` + timestamps); gaps block CMS/media/public content. |
| 10–15 | categories, products, product_images, option_groups, option_values, pricing_configurations | CAT/ADM | Functional columns; product/category use active/archive status fields; no conventional soft-delete/archive timestamp. |
| 16–23 | customers, carts, cart_items, order_requests, orders, order_items, order_attachments, submission_tokens | ORD + FIN | Customer shared schema; snapshots/file metadata/cookie token. |
| 24–32 | order_status_histories, payments, refunds, payment_method_configurations, invoices, invoice_snapshots, expense_categories, expenses, audit_logs | FIN/shared | Ledger/invoice/expense/audit tables. |

Models are present, but many are empty class bodies (notably initial catalog/admin models inspected earlier); controllers/services use `DB` query builder in places. Verify actual relations/casts/fillable against every migration before extending. No schema changes or DB write were made during this audit.

## Seeder inventory

| Seeder | Intended data | Called automatically? | Notes |
|---|---|---|---|
| `DatabaseSeeder` | Calls Role, OwnerUser, AdminUser seeders | Entry point | Does not call demo seeders. |
| `RoleSeeder`, `OwnerUserSeeder`, `AdminUserSeeder` | Auth roles/users | Yes via DatabaseSeeder | Owner credentials are environment based where configured; avoid dumping secrets. |
| `SiteSettingSeeder` | Business settings | No/empty implementation | No actual business profile data. |
| `GalleryCategorySeeder` | Gallery categories | No/empty implementation | No gallery seed data. |
| `ExpenseCategorySeeder` | Expense categories | Not in DatabaseSeeder | Data is system taxonomy. |
| `OrderingDemoSeeder` | Three ORD testing products | No | Local test-only demo seeder. |
| `DemoPublicContentSeeder` | Seven local public catalog demo products/placeholders | No | Additional local untracked seeder at audit time; not business data. |

## Blade, frontend assets, packages, tests

- 175 Blade views under `resources/views`: public pages/sections, admin pages/forms/sections, components (`admin`, `catalog`, `form`, `ordering`, `table`, `ui`), layouts and partials. See complete sorted source inventory with `rg --files resources/views`.
- CSS files: `resources/css/{app,public,admin}.css`. JS files: `app.js`, `public.js`, `admin.js`, 6 public modules, 6 admin modules, 4 shared modules.
- Public tracked assets: favicon and 3 brand PNGs, `robots.txt`, `index.php`. No standalone font/icon library files were listed; Vite fonts plugin fetch/configures Instrument Sans.
- Production dependencies from `composer.json`: `laravel/framework`, `barryvdh/laravel-dompdf`; dev includes Laravel Boost, Faker, Pail, PAO, Pint, PHPUnit, Mockery, Collision. NPM dev: Tailwind/Vite integration, Tailwind, Laravel Vite plugin, Vite, concurrently; optional Laravel multiplex.
- Tests (11 files): Admin `AuthTest`, `SeederTest`; Catalog `CatalogTest`; CompanyProfile `PublicPagesTest`; Finance `PaymentLedgerServiceTest`, `StatusTransitionPersistenceTest`, `StatusTransitionServiceTest`, `TransactionCalculatorTest`; Unit `ExampleTest`, `PriceCalculatorTest`; shared `tests/TestCase.php`. Run result: 122 passed/503 assertions.

## Shared-component and dependency map

| Component | Depends on | Consumed by | Conflict/risk |
|---|---|---|---|
| Public layout/navbar/footer | Route names, brand assets, cart badge, Vite | All CP/CAT/ORD public pages | Global navigation and cart; coordinate domains. |
| Admin layout/sidebar/topbar | Auth user/role, admin CSS/JS, flash | All ADM/FIN pages | Sidebar/flash are placeholders; shared shell owned by ADM/coordinator. |
| CatalogData/PriceCalculator/validator | Product/category/options/pricing tables | CAT and ORD | Shared CAT↔ORD contract; keep signature/payload stable. |
| ConfigurationPayloadBuilder | Catalog models and current price | Detail-to-cart/quotation | Snapshot price must be recalculated at submit. |
| Cart/order services | Session/cart, customer, product, option, pricing | Guest ordering | Must not trust client estimates; transaction boundaries need tests. |
| TransactionCalculator/PaymentLedgerService | Order items, payments, refunds | FIN orders, invoices, reports | Money totals cross-cutting; immutable snapshots and rounding. |
| StatusTransitionService | Order/request/history/audit | FIN order workflow | Separate request/order/payment statuses; Owner-only terminal action. |
| SiteSetting/Media | Admin CMS and public CP/ORD; QRIS FIN | Home/About/Contact/Pickup/Invoice | Media schema/data gaps and external private content risk. |
| Shared UI/form/table/modal components | Tailwind utilities and shared JS | Many public/admin pages | Global visual changes affect many views and domain owners. |

## Configuration and external integration inventory

`config/{app,auth,database,filesystems,mail,session,queue,cache,logging,services,admin}.php`; `.env.example` (environment shape); `vite.config.js`, `phpunit.xml`, `composer.json/lock`, `package.json/lock`, `boost.json`, `bootstrap/app.php`, `routes/{web,public,admin,console}.php`. Secrets from `.env` intentionally not included. No API route grouping/REST API or webhook integration found. Public file serving is via Storage disk; order attachments use private path service.

## Potential conflicts and risks

1. `routes/admin.php`, admin shell, CSS/JS entry and shared UI components are shared integration surfaces.
2. ADM owns product/media/content migrations; CAT reads catalog; ORD/FIN share Customer/Order schemas. Coordinate schema/payload changes.
3. `database/dumps/yoloo_merch.sql` contains account records/password hashes. It is sensitive and should be handled as a credential-bearing dump; no secret values are copied here.
4. `admin.js` imports only app and submit guard; feature modules exist but are not globally imported. Check per-view `@push('scripts')` before concluding a module is inactive.
5. A large controller/request/view inventory exists beyond currently registered routes. Route availability is a significant integration gap.
6. `AGENTS.md` local setup directions request Boost setup; current installed dependency is already in composer manifest. This audit did not alter package/config. No runtime secrets or external services were inspected.
