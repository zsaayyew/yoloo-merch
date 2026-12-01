# Audit UI/UX dan Visual YOLOO Merch

## Ringkasan

Audit source visual meliputi 175 Blade view, 3 entry/global stylesheet, 16 modul JavaScript aplikasi, layout/partials/components, serta 6 asset file publik yang ditemukan. Tidak ada browser automation/screenshot pada sesi ini, sehingga hasil breakpoint nyata, overflow, hasil font dari jaringan, focus order visual, dan tampilan pada perangkat **belum diverifikasi**. CSS utility dan markup merupakan bukti implementasi source, bukan bukti visual ter-render.

Temuan paling kuat: public website mempunyai bahasa visual yang relatif konsisten melalui Tailwind utilities, font Instrument Sans, palet teal/ink, max-width 7xl, dan pola rounded cards. Admin masih berupa placeholder pada sidebar/dashboard; template admin memakai kerangka dasar dan styling yang berbeda-beda antarfungsi. Ada komponen umum empty/error/modal/table, tetapi tidak seluruh halaman memakainya secara konsisten. Konten galeri/testimoni kosong membuat beberapa rancangan visual tidak dapat dinilai dengan data nyata.

## Inventaris sumber visual

| Sumber | Tanggung jawab | Dipakai oleh | Temuan |
|---|---|---|---|
| `resources/css/app.css` | Import Tailwind v4, sumber Blade, font-sans Instrument Sans | Public dan admin melalui entry CSS | Token font global tunggal; tidak ada skala warna/spacing lengkap berbasis CSS custom properties. |
| `resources/css/public.css` | Entry stylesheet public | `layouts.public` melalui Vite | Isinya import `app.css`; komentar menyebut placeholder; mayoritas visual didefinisikan sebagai utility pada Blade. |
| `resources/css/admin.css` | Entry stylesheet admin | `layouts.admin` melalui Vite | Import `app.css`, hampir tidak memiliki sistem admin khusus. |
| `resources/js/public.js` | Entry public | Public layout | Menginisialisasi mobile nav, gallery filter, lightbox, product configurator, calculator, cart, file upload. |
| `resources/js/admin.js` | Entry admin | Admin layout | Import app dan submit guard; modul sidebar, order-items, pricing-matrix, expense-items, report-filter belum di-import pada entry. |
| `resources/js/app.js` | Entry umum/bootstrap | Public/admin | Boilerplate app entry; lihat import dalam dua entry domain. |
| `resources/js/shared/*.js` | Lightbox, modal, confirm dialog, submit guard | Digunakan secara selektif di public/admin | Keberadaan modul tidak membuktikan setiap view menghubungkan interaksi tersebut. |
| `resources/js/public/*.js` | Mobile navigation, gallery, catalog, cart, upload | Public views | Fitur katalog/order memiliki handler khusus; galeri tidak punya item karena controller mengirim koleksi kosong. |
| `resources/js/admin/*.js` | Sidebar, product options, pricing matrix, order/expense item, report filter | Admin view tertentu | Ada risiko skrip tidak berjalan karena `admin.js` tidak mengimpor modul tersebut. Periksa apakah view memuatnya sendiri sebelum perubahan. |
| `vite.config.js` | Entry build dan Bunny font config | Vite | Meminta Instrument Sans 400/500/600 dari plugin fonts; runtime jaringan/build font fallback perlu diuji. |
| `resources/views/layouts/public.blade.php` | Public header, footer, content, Vite | Semua public pages | Header sticky, max-width 7xl dan footer global; navigasi desktop `lg`, mobile details/menu. |
| `resources/views/layouts/admin.blade.php` | Admin header/sidebar/flash/main | Semua admin pages | Kerangka HTML ada; sidebar kosong, flash partial kosong, body wrapper tidak memiliki layout grid/spacing yang terlihat di layout. |
| `resources/views/layouts/admin-auth.blade.php` | Login layout | Admin login | Layout khusus login, perlu browser check form/viewport. |

### File stylesheet, script, font dan asset

**Stylesheet:** `resources/css/app.css`, `resources/css/public.css`, `resources/css/admin.css`. Tidak ada SASS/SCSS, Bootstrap, React, Vue, Alpine, atau icon package yang tampak dalam package manifest. Utility CSS diletakkan inline pada Blade; karena itu perubahan visual dapat berdampak di banyak template tanpa perubahan entry CSS.

**JavaScript aplikasi:** `resources/js/app.js`, `public.js`, `admin.js`; `resources/js/public/{cart,file-upload,gallery-filter,mobile-nav,price-calculator,product-configurator}.js`; `resources/js/admin/{expense-items,order-items,pricing-matrix,product-options,report-filter,sidebar}.js`; `resources/js/shared/{confirm-dialog,lightbox,modal,submit-guard}.js`.

**Asset publik yang terinventarisasi:** `public/favicon.ico`, `public/images/brand/yoloo-logo-full.png`, `yoloo-mascot.png`, `yoloo-symbol.png`, `robots.txt`, `index.php`. Folder font/icon publik tidak memiliki aset nyata pada daftar tersebut; `public/images/icons/.gitkeep` hanya placeholder direktori. Gambar demo katalog yang dibuat seeder berada di `storage/app/public/demo-public-content` (lokal, bukan aset `public/` yang dilacak repo) dan bukan konten bisnis.

### Token dan pola visual yang terlihat di source

| Aspek | Nilai/pola source | Konsistensi/risiko |
|---|---|---|
| Font | `Instrument Sans`, system sans fallback (`app.css`, Vite Bunny plugin) | Konsisten di deklarasi global; font didapat melalui pipeline build/runtime, fallback aktual belum diperiksa. |
| Warna public | Ink `#181818`, teal `#14747b` / `#124f53`, cyan `#58C0C8`, putih dan gray/zinc | Banyak literal hex di Blade, bukan token formal; rentan drift saat redesign. |
| Warna admin | Tailwind `gray`, `slate`, `zinc`, dengan beberapa warna domain | Berbeda dari pola public; beberapa halaman tampak memiliki keputusan style sendiri. |
| Lebar | Banyak section public memakai `max-w-7xl`; form/detail memakai max-width lebih kecil | Pola umum tampak, perlu cek konsistensi aktual seluruh page. |
| Spacing | Utility Tailwind, umum `px-4 sm:px-6 lg:px-8`, gap/padding responsif | Tidak ada spacing token domain yang terdefinisi; spacing visual perlu inspeksi screenshot. |
| Bentuk | `rounded-full` untuk tombol/pill, `rounded-xl`/`2xl`/`3xl` untuk card/panel | Variasi radius cukup banyak. |
| Focus/hover | Banyak public link memakai `focus-visible:outline`; hover backgrounds/transitions | Admin dan form keseluruhan perlu audit keyboard dan contrast. |
| Breakpoint | Tailwind responsive prefix seperti `sm:`, `md:`, `lg:` | Tidak ada bukti runtime 360/390/768/1024/1440; overflow belum bisa dinyatakan. |
| Motion | `transition`, lightbox/dialog/menu JS | Pengurangan gerakan (`prefers-reduced-motion`) belum ditelusuri/terbukti global. |
| Icons | Glyph/teks dan logo raster | Tidak ditemukan sistem ikon terpusat; ukuran/semantik harus diuji. |

## Peta layout dan komponen bersama

| Komponen | Path | Kegunaan / reuse | Audit source |
|---|---|---|---|
| Public shell | `resources/views/layouts/public.blade.php` | Navbar, content slot, footer, scripts; semua page public | Reusable; merupakan titik pengaruh visual global terbesar. |
| Admin shell | `resources/views/layouts/admin.blade.php` | Sidebar, topbar, flash, content, scripts | Placeholder sidebar/flash; perubahan berdampak seluruh halaman admin. |
| Login shell | `resources/views/layouts/admin-auth.blade.php` | Login Owner/Admin | Shell terpisah, perlu cek konsistensi input/button dengan komponen umum. |
| Nav public | `resources/views/partials/public/navbar.blade.php` | Desktop/mobile menu, logo, cart badge | Implementasi menu mobile melalui `<details>` dan module nav. |
| Sidebar admin | `resources/views/partials/admin/sidebar.blade.php` | Navigasi dashboard | Komentar saja; tidak ada menu yang dirender. |
| Topbar admin | `resources/views/partials/admin/topbar.blade.php` | Nama/role pengguna, tombol logout | Ada; style minimal. |
| Admin flash | `resources/views/partials/admin/flash-messages.blade.php` | Feedback action | Komentar placeholder; pesan sukses/error tidak dirender lewat partial ini. |
| Catalog card/price | `components/catalog/{product-card,price-display,estimate-note,photo-placeholder}` | Home, listing, detail | Reuse katalog ada; asset path/fallback dan label price perlu visual test. |
| Ordering | `components/ordering/{cart-badge,order-summary,pickup-info}` | Header, cart/checkout | Reusable; konsistensi ringkasan dan pickup perlu diperiksa lintas flow. |
| Form | `components/form/{checkbox,file-upload,input,money-input,select,textarea}` | Admin dan order forms | Sistem komponen ada; variasi error/focus/disabled per page belum diverifikasi. |
| Table | `components/table/{data-table,filter-bar}` | Daftar data | Komponen ada; responsif tabel pada layar kecil belum dapat dipastikan. |
| UI | `components/ui/{alert,badge,breadcrumb,button,card,confirm-dialog,empty-state,error-state,lightbox,modal,status-badge}` | Berbagai page | Banyak building block; penggunaan konsisten dan keyboard behavior perlu audit live. |
| Admin data | `components/admin/{page-header,stat-card}` | Halaman/admin summary | Komponen statistik ada tetapi dashboard summary tidak memakainya. |

## Daftar halaman dan pemeriksaan visual source

Jumlah halaman spesifikasi PRD: **33** (5 CP, 5 CAT, 7 ORD, 6 ADM, 10 FIN). Page pada `/admin` selain login/dashboard belum tentu dapat diakses: route list aktual tidak mendaftarkan kebanyakan route CMS/CRUD/finance.

### Public: CP (5 halaman)

| ID / halaman | Route | Source utama | Catatan visual dan status tampilan |
|---|---|---|---|
| PAGE-CP-001 Beranda | `/` | `public/home/index`, `home/sections/*` | Section modular 11 bagian; produk/galeri/ulasan bergantung data. Uji keterbacaan, order section, dan panjang konten diperlukan. |
| PAGE-CP-002 Tentang Kami | `/tentang-kami` | `public/about/*` | Data business profile belum diverifikasi; empty/missing settings dapat membuat konten tipis. |
| PAGE-CP-003 Ulasan & Kolaborasi | `/ulasan-kolaborasi` | `public/reviews/*` | View ada, controller mengirim collection kosong; grid/kartu dan empty state konten tidak dapat divalidasi. |
| PAGE-CP-004 Galeri | `/galeri` | `public/gallery/*` | Filter/grid/lightbox markup/JS tersedia, tapi controller selalu memberi collections kosong; tidak ada tampilan karya yang dapat diperiksa. |
| PAGE-CP-005 Kontak | `/kontak` | `public/contact/*` | Layout dan tautan data-driven; kontak aktual perlu pemilik konfirmasi. |

### Public: CAT (5 halaman)

| ID / halaman | Route | Source utama | Catatan visual dan status tampilan |
|---|---|---|---|
| PAGE-CAT-001 Katalog | `/produk` | `public/catalog/index`, sections kategori/filter/grid | Search/filter, pagination dan cards. Uji state 0, 1, 12+ item dan filter gabungan. |
| PAGE-CAT-002 Kategori | `/produk/kategori/{slug}` | `public/catalog/category` | Header/filter shared dengan catalog; teks kategori/slug dan breadcrumb perlu cek. |
| PAGE-CAT-003 Detail produk | `/produk/{slug}` | `public/catalog/product`, sections | Foto, konfigurator, harga, opsi/order actions. Content density dan gallery mobile belum dicek live. |
| PAGE-CAT-004 Kalkulator | panel pada detail produk | `sections/configurator`, `calculator-panel`; JS calculator | Menampilkan estimasi. Audit dinamis: load/error, currency, breakdown, perubahan input belum dilakukan di browser. |
| PAGE-CAT-005 Not found | route detail tidak valid | `public/catalog/not-found` | Ada view; perlu pastikan HTTP 404, saran produk, dan layout sama. |

### Public: ORD (7 halaman)

| ID / halaman | Route | Source utama | Catatan visual dan status tampilan |
|---|---|---|---|
| PAGE-ORD-001 Keranjang | `/keranjang` | `public/cart/*` | Tabel/list responsive, empty state, opsi dan subtotal; viewport sempit belum diverifikasi. |
| PAGE-ORD-002 Checkout data/pickup | `/checkout` | `public/checkout/*` | Form guest; validasi, error, focus, file per-item harus diuji. |
| PAGE-ORD-003 Ringkasan | `/checkout/ringkasan` | `public/checkout/*` | Persetujuan dan estimasi; pastikan tidak memuat QRIS/rekening. |
| PAGE-ORD-004 Order sukses | `/pesanan/berhasil/{kode}` | `public/orders/success` | Bukti penerimaan; test session owner/non-owner diperlukan. |
| PAGE-ORD-005 Custom request | `/custom-order` | `public/custom-orders/*` | Form panjang/upload; content density dan progress mobile perlu diperiksa. |
| PAGE-ORD-006 Request sukses | `/custom-order/berhasil/{kode}` | `public/custom-orders/success` | Ringkasan request, file, feedback; uji data panjang dan session. |
| PAGE-ORD-007 Cart badge/toast | Header/komponen | `components/ordering/cart-badge`, JS cart | Badge reusable; notifikasi add-to-cart dan screen reader belum diverifikasi. |

### Admin: ADM (6 halaman)

| ID / halaman | Route spesifikasi | Source utama | Catatan visual dan keterjangkauan |
|---|---|---|---|
| PAGE-ADM-001 Login | `/admin/login` | `admin/auth/login`, auth layout | Route terdaftar; form tersedia. Browser auth/session belum diuji dalam audit visual. |
| PAGE-ADM-002 Dashboard | `/admin/dashboard` | dashboard/index + sections | Route terdaftar; sections dan sidebar placeholder, sehingga konten utama kosong. Topbar minimal. |
| PAGE-ADM-003 Content | `/admin/content` | `admin/content/*` | Files ada; route CMS tidak terdaftar aktual, sehingga page tidak terjangkau lewat route. |
| PAGE-ADM-004 Product/pricing | `/admin/products`, `/admin/pricing` | admin products/categories/pricing | Views/controllers ada; route tidak terdaftar. Visual tidak bisa diuji lewat app route. |
| PAGE-ADM-005 Media | `/admin/media` | `admin/media/index` | View ada; route tidak terdaftar dan `media` schema stub. |
| PAGE-ADM-006 User | `/admin/users` | `admin/users` controllers/views | Route tidak terdaftar; layout/menu tidak memberi navigasi. |

### Admin: FIN (10 halaman)

| ID / halaman | Route spesifikasi | Source utama | Catatan visual dan keterjangkauan |
|---|---|---|---|
| PAGE-FIN-001 Daftar order/request | `/admin/orders` | `admin/orders/index`, filters | Route list ada. Tabel/filter state perlu uji pada viewport mobile dan dataset panjang. |
| PAGE-FIN-002 Detail | `/admin/orders/{id}` | `admin/orders/*`, sections | Detail tabs/sections ada; route show order/request tersedia; payment status/state belum live-tested. |
| PAGE-FIN-003 Transaksi manual | `/admin/orders/create`, `/{id}/edit` | `admin/orders/form`, order-items JS | Form ada, routes create/edit/store/update tidak terdaftar. |
| PAGE-FIN-004 Pelanggan | `/admin/customers` | `admin/customers/*` | Routes index/create/store/show/edit/update terbatas tersedia; visual CRUD needs live check. |
| PAGE-FIN-005 Payment panel | bagian detail order | `orders/sections/payments`, modals/payment-form | Markup ada; payment endpoint tidak terdaftar. |
| PAGE-FIN-006 Daftar expense | `/admin/expenses` | `admin/expenses/index` | View ada; expense routes tidak terdaftar. |
| PAGE-FIN-007 Form expense | `/admin/expenses/create`, edit | `admin/expenses/form`, expense-items JS | View/script ada; route tidak terdaftar dan script admin entry tidak memuat module secara umum. |
| PAGE-FIN-008 Invoice | `/admin/invoices` | invoice views | View/PDF ada; routes invoice tidak terdaftar. |
| PAGE-FIN-009 Laporan | `/admin/reports` | `admin/reports/*`, report-filter JS | View ada; route report tidak terdaftar. |
| PAGE-FIN-010 Payment settings | `/admin/payment-settings` | `admin/payment-settings/*` | View/controller ada; route tidak terdaftar; media schema stub. |

## Konsistensi, interaksi, accessibility, responsive

**Fakta source:** banyak link public menyediakan `focus-visible`; tombol memakai area minimum/rounded utilities; header public sticky dengan breakpoint desktop `lg` dan menu mobile. Template Blade memuat `aria-label`, `aria-current`, `aria-live`, dan heading landmarks pada sejumlah interaksi. Shared component menyediakan alert, empty/error state, modal, lightbox, badge, dan tabel.

**Gap/tindakan verifikasi:** tidak ada bukti screenshot/DOM pada viewport. Uji 360, 390, 768, 1024, 1280, 1440 px untuk navbar, cart, product cards, configurator, gallery, long forms, admin tables/modal. Uji keyboard-only (Tab/Shift+Tab/Escape/focus return), screen reader announcement, color contrast, 200% zoom, reduce motion, touch target, image crop/alt text, long strings, validation errors. Periksa JS console dan network/font missing. Jangan menyimpulkan responsive/accessibility lulus hanya karena prefix utility/ARIA ada.

**Konsistensi yang perlu ditinjau:** literal color tokens tersebar dalam Blade; public uses teal/ink while admin mixes gray/zinc/slate; radius 2xl/3xl dan shadow berbeda; loading/error states tidak seragam; admin shell/sidebar/feedback belum diimplementasi; variasi form/table antarfitur belum dibandingkan melalui screenshot.

## Konflik visual dan area berisiko perubahan global

1. `layouts/public`, `layouts/admin`, shared form/ui components dan `app.css` berpengaruh lintas banyak halaman; perubahan di sini membutuhkan regression scan seluruh 33 halaman.
2. Vite entry CSS/JS adalah shared build contract. Perubahan import `resources/js/admin.js` dapat mengaktifkan/mengubah modul admin yang kini mungkin tidak ter-load.
3. Navbar dan footer dipakai semua halaman public; perubahan dapat memengaruhi navigasi/CTA domain CP, CAT, ORD.
4. Admin component/table/form/modal dipakai lintas ADM dan FIN; menu ownership/role harus disepakati.
5. Data gambar dan path bergantung disk public/symlink; media migration belum menyimpan metadata sehingga desain CMS belum bisa dinilai end-to-end.

## Rekomendasi redesign (tanpa implementasi)

- Sepakati token warna, type scale, spacing, radius, elevation, state focus/error/disabled, dan breakpoint bersama sebelum redesign.
- Selesaikan prioritas struktur admin (sidebar, topbar, page header, summary cards, responsive nav) lalu audit semua CRUD table/forms sebagai satu sistem.
- Kembangkan visual prototype berdasarkan data produk dan kontak terverifikasi; dummy demo tetap diberi penanda.
- Setelah route/schema/data aktif, buat screenshot baseline seluruh 33 halaman pada ukuran yang ditetapkan; bandingkan empty, loading, error, populated, role Admin/Owner.
- Periksa komponen semantik dengan keyboard dan screen reader serta uji alt/caption/konten gambar.
