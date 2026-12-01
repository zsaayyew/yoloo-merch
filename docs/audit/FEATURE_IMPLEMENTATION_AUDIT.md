# Audit Implementasi Fitur YOLOO Merch

## Ringkasan eksekutif

Audit ini membandingkan source code saat ini dengan Master PRD `docs/PRD WEBSITE YOLOO MERCH - FINAL.md` dan konteks proyek `docs/AI_CONTEXT_YOLOO_MERCH.md`. Pemeriksaan source bersifat read-only. `php artisan test` dijalankan: 122 tes lulus, 503 assertion. Tidak ada perubahan source, migration/seed manual, atau transaksi bisnis pada database aplikasi dalam audit ini; test runner memakai konfigurasi test proyek. Status di bawah adalah tingkat implementasi kode, bukan pernyataan bahwa konten bisnis telah diverifikasi atau UI sudah lulus pemeriksaan browser.

Master PRD mendaftarkan **75 functional requirement**: CP 17, CAT 12, ORD 17, ADM 9, FIN 20. Penilaian kode saat ini: **17 IMPLEMENTED, 47 PARTIAL, 11 NOT IMPLEMENTED, 0 UNVERIFIED, 0 BROKEN**. Status PARTIAL juga dipakai jika alur utama ada tetapi penerimaan, data bisnis, integrasi, akses route, atau kondisi UI yang diwajibkan belum lengkap. Tidak ada fitur yang diberi status IMPLEMENTED hanya karena file atau route tersedia.

Kesenjangan paling berdampak: halaman dashboard ADM dan ringkasan kosong; banyak route ADM/FIN tidak terdaftar; tabel media, testimonial, collaboration, dan galeri hanya kerangka; halaman publik ulasan dan galeri mengembalikan koleksi kosong. Jalur katalog, kalkulator, keranjang/checkout, dan sebagian operasi FIN memiliki implementasi serta tes, tetapi cakupan pengujian belum menyentuh banyak alur publik/admin end-to-end.

## Cakupan dan metode

- Sumber requirement: Master PRD (bagian A 1–14; CP bagian 15; CAT bagian 16; ORD bagian 17; ADM bagian 18; FIN bagian 19) dan AI_CONTEXT bagian 5–13. Tidak ada berkas Sub-PRD terpisah yang ditemukan di `docs/`.
- Diperiksa: `routes/`, `app/` (controller, middleware, request, model, service, policy, enum, support), `database/migrations`, `database/seeders`, `resources/views`, `resources/css`, `resources/js`, `public`, konfigurasi, dan tes.
- Verifikasi: `php artisan route:list --json` (route yang benar-benar terdaftar); `php artisan test` (122 lulus); pemeriksaan isi source dan migration. Tidak ada perubahan ke database aplikasi/development. Browser visual, breakpoint perangkat, koneksi eksternal, kredensial deployment, dan konfigurasi usaha nyata tidak diverifikasi.
- Label `UNVERIFIED` berarti akses/kondisi tidak cukup untuk menilai; pada register source-code ini semua fitur mendapat bukti statis, sehingga ketidakpastian runtime dicatat di bagian keterbatasan, bukan disamarkan sebagai hasil.

## Ringkasan status per domain

| Domain | Total FR | Implemented | Partial | Not implemented | Unverified | Broken |
|---|---:|---:|---:|---:|---:|---:|
| CP | 17 | 1 | 11 | 5 | 0 | 0 |
| CAT | 12 | 7 | 5 | 0 | 0 | 0 |
| ORD | 17 | 6 | 11 | 0 | 0 | 0 |
| ADM | 9 | 1 | 6 | 2 | 0 | 0 |
| FIN | 20 | 2 | 14 | 4 | 0 | 0 |
| **Total** | **75** | **17** | **47** | **11** | **0** | **0** |

## Register requirement

### PRD-01 CP — Company Profile & Promotional Website

Sumber: Master PRD §15, halaman 631–808; routes `routes/public.php`; controllers `app/Http/Controllers/PublicSite/CompanyProfile/`; views `resources/views/public/{home,about,reviews,gallery,contact}`; JS `resources/js/public/{mobile-nav,gallery-filter}.js`.

| ID | Requirement | Status | Bukti dan gap utama | Tindak lanjut |
|---|---|---|---|---|
| CP-FR-001 | Beranda berurutan | PARTIAL | `HomeController@index`, `public/home/index.blade.php` dan 11 section tersedia; sebagian section konten/galeri/ulasan kosong atau tersembunyi. | Cocokkan urutan dan isi final dengan PAGE-CP-001; verifikasi data terbit. |
| CP-FR-002 | Navigasi global | PARTIAL | Public layout/navbar memiliki navigasi, tetapi implementasi lengkap target/keadaan aktif belum dibuktikan lintas halaman. | Uji semua tautan dan konsistensi navbar. |
| CP-FR-003 | Navigasi mobile | IMPLEMENTED | `resources/js/public/mobile-nav.js` serta markup navigasi responsif tersedia. | Tes keyboard dan beberapa viewport secara manual. |
| CP-FR-004 | CTA dan tujuan | PARTIAL | CTA ada pada home/about dan route names digunakan; tujuan WhatsApp/data usaha bergantung konfigurasi. | Periksa setiap CTA dan URL tujuan aktual. |
| CP-FR-005 | Produk unggulan | PARTIAL | `HomeController` meminta produk aktif lewat `CatalogData`; tampilan punya empty state. Data/urutan/penetapan unggulan belum dibuktikan. | Sepakati mekanisme unggulan dan verifikasi data nyata. |
| CP-FR-006 | Tentang Kami | PARTIAL | About controller/view ada dan membaca setting; nilai bisnis yang disetujui belum tersedia/terverifikasi. | Lengkapi konten owner dan validasi semua bidang. |
| CP-FR-007 | Panduan pemesanan | PARTIAL | Tautan alur web/WhatsApp ada pada beberapa section; verifikasi lengkap kanal tidak dilakukan. | Uji alur dan kontak yang dikonfirmasi. |
| CP-FR-008 | Ulasan publik | NOT IMPLEMENTED | `ReviewController@index` tidak memperoleh record; tabel testimonial migration berisi hanya ID/timestamps. | Lengkapi schema ADM, query published, lalu integrasi CP. |
| CP-FR-009 | Kolaborasi | NOT IMPLEMENTED | Tabel collaboration masih stub; halaman review tidak menerima data kolaborasi. | Lengkapi schema dan CRUD ADM sebelum render publik. |
| CP-FR-010 | Grid galeri | NOT IMPLEMENTED | `GalleryController@index` mengirim `Collection` kosong; schema galeri stub. | Lengkapi ADM gallery data dan query publik. |
| CP-FR-011 | Filter galeri | NOT IMPLEMENTED | `gallery-filter.js` ada, tetapi controller tidak memasok kategori/item sehingga tidak ada dataset untuk filter. | Integrasikan data published dan uji reset/filter. |
| CP-FR-012 | Lightbox | NOT IMPLEMENTED | Modul shared lightbox tersedia, namun galeri publik tidak memperoleh item; alur page tidak dapat dipastikan berfungsi. | Uji tombol, Escape, fokus, mobile setelah galeri terisi. |
| CP-FR-013 | Kontak | PARTIAL | `ContactController` dan view ada; kontak resmi adalah data `SiteSetting` yang perlu dikonfirmasi. | Isi dan verifikasi nomor, handle, email, lokasi/jam. |
| CP-FR-014 | Tautan eksternal | PARTIAL | Link diproduksi dari setting; nilai tujuan usaha belum dikonfirmasi. | Uji wa.me, Instagram, mailto, peta hanya bila lokasi disetujui. |
| CP-FR-015 | Footer global | PARTIAL | Footer reusable ada pada public layout; kelengkapan identitas/link/hak cipta perlu validasi terhadap PRD dan data resmi. | Periksa seluruh halaman dan konten footer. |
| CP-FR-016 | SEO dasar | PARTIAL | Beberapa Blade menyediakan title/description/alt; audit runtime seluruh halaman, canonical/metadata, heading, dan asset belum selesai. | Audit metadata per halaman dan HTML ter-render. |
| CP-FR-017 | Konten kosong | PARTIAL | Home memiliki conditional/empty state, tetapi ulasan dan galeri memang kosong karena integrasi data belum ada. | Uji empty/error state semua section dan halaman. |

### PRD-02 CAT — Product Catalog & Customization

Sumber: Master PRD §16, halaman 968–1112; route `produk*`; controllers `PublicSite/Catalog`; services `app/Services/Catalog`; views `resources/views/public/catalog`; JS `resources/js/public/{product-configurator,price-calculator}`.

| ID | Requirement | Status | Bukti dan gap utama | Tindak lanjut |
|---|---|---|---|---|
| CAT-FR-001 | Tampil kategori aktif | IMPLEMENTED | `CatalogData::categories()` membatasi `is_active=true`; kategori tersedia pada halaman katalog. | Uji data produksi/kosong. |
| CAT-FR-002 | Kartu produk aktif | PARTIAL | `CatalogController` mengambil produk aktif dan kartu menampilkan nama/model/harga; ketersediaan gambar bergantung `product_images`. | Validasi fallback image dan payload data. |
| CAT-FR-003 | Pencarian/filter | IMPLEMENTED | `CatalogController::listing()` memfilter nama/deskripsi, kategori, model harga, pagination. | Uji kombinasi query dan pagination di browser. |
| CAT-FR-004 | Detail produk | IMPLEMENTED | `ProductController::show`, detail view, spesifikasi, foto, pricing. | Cakupan route invalid/nonaktif tersedia; manual visual belum. |
| CAT-FR-005 | Variasi/opsi | IMPLEMENTED | `CatalogData::groups/values` dan configurator memuat grup/nilai aktif per produk. | Uji produk tanpa opsi dan opsi wajib. |
| CAT-FR-006 | Validasi konfigurasi | IMPLEMENTED | `ProductConfigurationValidator` memeriksa value milik produk, satu per grup, wajib, kombinasi terlarang dan minimum. | Tambahkan verifikasi alur browser/integrasi ORD. |
| CAT-FR-007 | Informasi harga model | IMPLEMENTED | `CatalogData::PRICE_MODELS`, `price-display` membedakan fixed, starting_from, calculator, quotation. | Validasi label/angka data nyata. |
| CAT-FR-008 | Kalkulator estimasi | IMPLEMENTED | `PriceCalculator::estimate()` server-side; tes unit calculator tersedia; frontend request lewat `PriceEstimateController`. | Manual test semua model dan error pricing. |
| CAT-FR-009 | Tier/biaya tambahan | PARTIAL | Service mendukung `minimum_quantity`, `quantity_tiers`, `option_surcharges`, matrix, extra fee/minimum total. UI breakdown/aturan tidak terbukti lengkap untuk seluruh skema. | Uji setiap struktur konfigurasi yang didukung dan tampilkan rincian. |
| CAT-FR-010 | Konfigurasi ke ORD | PARTIAL | `ConfigurationPayloadBuilder` membuat payload; cart service menerima dan memvalidasi ulang. Tes lintas domain end-to-end belum ditemukan. | Uji payload berubah/tampered dan quotation. |
| CAT-FR-011 | Galeri foto produk/lightbox | PARTIAL | `product-gallery` dan dialog ada, bergantung image record/path yang sah. | Uji disk public, foto hilang, keyboard, touch. |
| CAT-FR-012 | Loading/kosong/error/not found | IMPLEMENTED | Listing menampilkan error DB/empty, detail not-found, konfigurator status/loading/error. | Manual verifikasi pesan dan recovery. |

### PRD-03 ORD — Customer Ordering & Online Purchase

Sumber: Master PRD §17, halaman 1202–1440; route `keranjang`, `checkout`, `custom-order`, `lampiran`; controllers dan services `PublicSite/Ordering`, `Services/Ordering`; request classes `PublicSite/*`.

| ID | Requirement | Status | Bukti dan gap utama | Tindak lanjut |
|---|---|---|---|---|
| ORD-FR-001 | Tambah item cart | PARTIAL | `CartController@store` memanggil `CartService`; tidak ada feature test ordering khusus di suite yang ditemukan. | Uji request valid, stale product, harga berubah. |
| ORD-FR-002 | Kelola cart | PARTIAL | Route GET/PATCH/DELETE dan `CartService`; detail empty/error/quantity perlu browser verification. | Uji kalkulasi ulang dan tampilan unavailable. |
| ORD-FR-003 | Cart guest/session | IMPLEMENTED | Cart token cookie/sesi dan masa berlaku di service/model; route publik tanpa login. | Uji expiry multi-session secara manual. |
| ORD-FR-004 | Hanya eligible direct purchase | IMPLEMENTED | `CartService` memvalidasi produk aktif, `allows_direct_purchase`, menolak quotation. | Uji manipulasi request langsung. |
| ORD-FR-005 | Data checkout guest | IMPLEMENTED | `CheckoutCustomerRequest` memvalidasi input; `PhoneNumber` mendukung normalisasi. | Uji nomor dan validasi browser. |
| ORD-FR-006 | Informasi pickup | PARTIAL | Flow checkout mengarah pickup, namun informasi lokasi bergantung SiteSetting dan record aktual. | Verifikasi setting publik sebelum penggunaan. |
| ORD-FR-007 | Ringkasan dan persetujuan | PARTIAL | Summary page/session tersedia; inspeksi manual seluruh larangan QRIS dan estimasi masih diperlukan. | Uji harga update dan no-payment-information. |
| ORD-FR-008 | Submit direct order atomik | PARTIAL | `OrderSubmissionService`, token/code generator, DB transaction tersedia; tes feature alur end-to-end tidak ditemukan. | Uji atomic failure, race, retry, snapshot. |
| ORD-FR-009 | Konfirmasi order | PARTIAL | Success route session-protected di controller; validasi tampilan seluruh status/pickup belum. | Uji sesi pemilik kode dan session lain. |
| ORD-FR-010 | Custom request form | PARTIAL | Controller/request/view tersedia; validasi detail sesuai seluruh acceptance criteria perlu diuji manual. | Uji tenggat, deskripsi, opsi referensi. |
| ORD-FR-011 | Upload lampiran aman | IMPLEMENTED | `AttachmentService` memvalidasi tipe/ukuran, simpan private sementara; request upload routes tersedia. | Uji MIME spoofing, batas jumlah, cleanup. |
| ORD-FR-012 | Submit custom request | PARTIAL | `CustomRequestSubmissionService` menyimpan request dan lampiran dalam transaksi; acceptance flow belum punya tes khusus. | Uji file/session gagal dan hasil sukses. |
| ORD-FR-013 | Cegah duplikasi submit | IMPLEMENTED | `SubmissionToken` dan layanan submission mengunci token sekali pakai. | Uji replay dan concurrent submit. |
| ORD-FR-014 | Kontrak data ke FIN | PARTIAL | Order/request/item/attachment schema tersedia; kontrak payload dengan listing/finance tidak sepenuhnya diuji. | Uji integrasi data dan snapshot antar domain. |
| ORD-FR-015 | Email penerimaan | PARTIAL | Mail class dan pengiriman tersedia secara source; SMTP, queue, dan delivered mail tidak diverifikasi. | Uji mail fake dan konfigurasi lingkungan. |
| ORD-FR-016 | Link WhatsApp otomatis | PARTIAL | Link/CTA disusun pada halaman sukses; nomor resmi dan isi pesan belum diverifikasi. | Uji URL encode dan data kontak yang disetujui. |
| ORD-FR-017 | Proteksi spam | IMPLEMENTED | Throttle `5,10` pada submit checkout/custom order. Honeypot tidak teridentifikasi pada form; requirement mengizinkan throttle dan honeypot/captcha bersama sebagai salah satu kombinasi. | Pastikan limit berbasis key/IP berperilaku sesuai. |

### PRD-04 ADM — Admin Dashboard & CMS

Sumber: Master PRD §18, halaman 1501–1520; `routes/admin.php`; `Admin/*` controllers; migrations 01–15; admin Blade views.

| ID | Requirement | Status | Bukti dan gap utama | Tindak lanjut |
|---|---|---|---|---|
| ADM-FR-001 | Login/logout/auth | IMPLEMENTED | `LoginController`, `LoginRequest`, active middleware, route auth dan `AuthTest` mencakup flow dasar. | Uji session fixation, akun nonaktif, role/lockout. |
| ADM-FR-002 | Dashboard overview | NOT IMPLEMENTED | Dashboard controller hanya `return view`; ringkasan content/sales section hanya komentar placeholder; sidebar placeholder. | Bangun overview dan menu berdasarkan role. |
| ADM-FR-003 | Content management | PARTIAL | Controllers/forms/views ada, tetapi route groups content tidak terdaftar aktual; SiteContent/Setting schema memadai sebagian. | Daftarkan route dan audit publikasi/validasi. |
| ADM-FR-004 | Produk/kategori | PARTIAL | Controllers, requests, views, CAT schema tersedia; route CRUD tidak tampil di `route:list`. Migration product/category tidak punya archive timestamps/soft delete. | Integrasikan route, permission, archive rule dan referential retention. |
| ADM-FR-005 | Variasi produk | PARTIAL | Controllers/request/UI dan option group/value schema ada; endpoint admin tidak terdaftar. | Lengkapi route, persistensi, akses, integrasi calculator. |
| ADM-FR-006 | Konfigurasi harga | PARTIAL | Pricing controller/request/view dan schema versioned config ada; endpoint admin tidak terdaftar. | Lengkapi route serta validasi/effective dating. |
| ADM-FR-007 | Testimonial/portfolio | PARTIAL | Controller/view/request ada tetapi tabel `testimonials` dan `collaborations` belum punya kolom domain. Route juga tidak terdaftar. | Sepakati schema ADM lintas CP, daftarkan route. |
| ADM-FR-008 | Media/publikasi | PARTIAL | Media controller/view/request ada tetapi `media` migration hanya id/timestamps. Gallery schemas juga stub; routes tidak terdaftar. | Lengkapi schema, storage lifecycle, publication state dan route. |
| ADM-FR-009 | User/role management | NOT IMPLEMENTED | `UserController`, request/policy tersedia, tetapi routes `/admin/users` tidak terdaftar di runtime; no feature tests for CRUD. | Daftarkan Owner-only routes dan uji Admin 403. |

### PRD-05 FIN — Sales, Transaction & Financial Management

Sumber: Master PRD §19, halaman 1739–2024; `Admin/Sales`, `Admin/Finance`, `Services/{Sales,Finance}`, models/migrations 16, 19–31.

| ID | Requirement | Status | Bukti dan gap utama | Tindak lanjut |
|---|---|---|---|---|
| FIN-FR-001 | Order/request list/search | PARTIAL | `/admin/orders` terdaftar dan `OrderController`; filter/search/empty/error acceptance belum dibuktikan lengkap. | Uji semua filter, pagination, request dan order. |
| FIN-FR-002 | Penerimaan dari ORD | PARTIAL | Model/migration bersama tersedia; ORD services menulis objek; integrasi runtime belum diliputi feature tests. | Uji transaksi submission hingga FIN detail/list. |
| FIN-FR-003 | Review request/quotation | PARTIAL | Controller/service/request routes status dan quotation terdaftar; file download/detail workflow perlu end-to-end test. | Uji perubahan status, quotation, audit. |
| FIN-FR-004 | Konversi request | IMPLEMENTED | `RequestConversionService`, controller, policy/request/route tersedia; status persistence tests exist. | Tambah race/rollback dan snapshot assertion. |
| FIN-FR-005 | Transaksi manual | NOT IMPLEMENTED | Form/controller mendukung konsep tetapi route create/store tidak terdaftar. | Integrasikan routes dan validasi total. |
| FIN-FR-006 | Item transaksi | PARTIAL | `OrderItem`, snapshot fields, order form/editor tersedia; tidak ada route manual order edit/create lengkap. | Uji item katalog/custom dan immutability. |
| FIN-FR-007 | Hitung total | IMPLEMENTED | `TransactionCalculator` dan unit test; service server-side. | Tambah regression kasus semua batas uang dan edit pascapayment. |
| FIN-FR-008 | Pembayaran | PARTIAL | `PaymentLedgerService` dan tests ada; `PaymentController` tersedia, tetapi payment POST tidak ada dalam route list aktual. | Daftarkan endpoint dan uji manual verification. |
| FIN-FR-009 | Void payment | NOT IMPLEMENTED | Policy/controller/request ada; route void tidak terdaftar. | Lengkapi route Owner-only dan audit reason. |
| FIN-FR-010 | Status request/order/payment | PARTIAL | `StatusTransitionService`, history migration, tests; hanya route update request tampak, route status order tidak ada. | Lengkapi endpoint dan uji permission/transisi. |
| FIN-FR-011 | Customer CRUD/history | PARTIAL | Customer controller + GET/POST/PATCH routes terbatas; menu/authorization/history acceptance belum tervalidasi menyeluruh. | Audit CRUD/disable dan riwayat transaksi. |
| FIN-FR-012 | Pengeluaran | PARTIAL | Expense/category controllers, schema, views tersedia; route tidak terdaftar aktual. | Daftarkan route dan uji total/filter/arsip. |
| FIN-FR-013 | Invoice PDF snapshot | PARTIAL | Invoice model/service/controller/views, dompdf dependency/migrations ada; routes invoice tidak terdaftar. | Uji snapshot immutable, PDF valid, download permission. |
| FIN-FR-014 | Revisi/batal invoice | PARTIAL | Service/controller/policy concepts tersedia; endpoint revision/cancel tidak terdaftar. | Uji owner-only, reason, linkage, immutability. |
| FIN-FR-015 | Laporan | PARTIAL | ReportService, controller/view/filter classes ada; route report tidak terdaftar. | Lengkapi routing, aggregate correctness, filters. |
| FIN-FR-016 | Batal transaksi final | PARTIAL | Controller/request/policy dan service dependencies tersedia; cancel route tidak terlihat pada route list. | Lengkapi route, audit log, ledger exclusion. |
| FIN-FR-017 | Bukti pembayaran | NOT IMPLEMENTED | Tidak ada route/view/service receipt khusus yang teridentifikasi. | Keputusan fitur Could; dokumentasikan tidak dikerjakan atau tambah. |
| FIN-FR-018 | Ekspor CSV | NOT IMPLEMENTED | Tidak ada export action/route yang teridentifikasi. | Keputusan fitur Could; dokumentasikan keputusan. |
| FIN-FR-019 | Refund | PARTIAL | Ledger, refund model/controller/request/policy tersedia; route refund tidak terdaftar. | Daftarkan Owner-only endpoint dan uji batas/ledger. |
| FIN-FR-020 | Konfigurasi QRIS | PARTIAL | Setting controller/policy/model/request/view ada; endpoint dan media table belum siap. | Selesaikan ADM media schema, route Owner write/Admin read, audit log. |

## Requirement lintas domain, aturan bersama, dan acceptance yang belum ditutup

- PRD §1–14 menetapkan alur end-to-end, status terpisah request/order/payment, pickup saja, estimasi non-final, snapshot transaksi, no customer order tracking, QRIS manual FIN-only, data usaha melalui SiteSetting, audit log untuk tindakan Owner, serta publikasi hanya konten approved. Source enum/service mencerminkan banyak aturan, tetapi alur gabungan belum diuji secara otomatis menyeluruh.
- Master PRD memuat 75 FR register dan acceptance scenarios CP/CAT/ORD/ADM/FIN. Tes sekarang 122/503 assertions, namun suite bernama hanya Auth, Seeder, Catalog, PublicPages, PaymentLedger, StatusTransition, TransactionCalculator, PriceCalculator, dan Example; tidak ada suite feature terpisah untuk alur checkout/custom order, dashboard/content CRUD, invoice, expense, report, upload UI, atau responsive behavior.
- Ada risiko bahwa file controller/form memberi kesan fitur siap, padahal route aktualnya absen. Route yang terdaftar harus dianggap sumber bukti untuk keterjangkauan halaman; `php artisan route:list --json` hanya mencatat sekitar 40 route aplikasi, termasuk satu route internal Boost dan route Laravel storage/health.

## Prioritas tindak lanjut

1. Lengkapi schema ADM yang masih stub (media, testimonials, collaboration, gallery) dan kontrak storage/publication sebelum mengisi data bisnis.
2. Sinkronkan daftar route aktual dengan daftar route ADM/FIN pada AI_CONTEXT; utamakan route konten/katalog Owner/Admin, order manual, pembayaran, invoice, expenses, report, user management, dan settings.
3. Implementasikan dashboard overview/sidebar; pastikan role/permission konsisten pada route dan view.
4. Tambah feature tests end-to-end untuk ordering guest, upload, integrasi ORD→FIN, route permission, dan setiap transaksi finansial penting.
5. Kumpulkan data usaha resmi dan produk/harga; ganti demo/placeholder hanya setelah owner menyetujui data.
6. Jalankan audit visual browser per halaman/resolusi dan keyboard/screen-reader sebelum menyatakan UI sesuai PRD.

## Keterbatasan

Tidak dilakukan browser session, screenshot, manual input/form submission, SMTP/WhatsApp, validasi akun external, load/performance/security scan khusus, atau review konten produksi. Tidak ada klaim bahwa halaman yang diuji secara source sudah tampil benar pada Laragon/host tertentu. Data dummy lokal yang sudah ada di repository tidak dianggap data bisnis valid.
