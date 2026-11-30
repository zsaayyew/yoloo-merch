# Kebutuhan Data Asli YOLOO Merch

## Cara menggunakan

Formulir ini untuk pemilik usaha dan tim. Nilai yang tidak tersedia ditandai **PERLU DIKONFIRMASI**. Auditor tidak membuat data bisnis. Harga/nama demo bukan data valid untuk publikasi. `Required` berarti perlu agar halaman/alur terkait dapat dipakai; keputusan legal/publikasi memerlukan persetujuan owner.

Temuan source: `SiteSettingSeeder::run()` kosong; migrations `media`, `testimonials`, `collaborations`, `gallery_categories`, `gallery_items` hanya memiliki ID/timestamps; tidak ada data galeri/ulasan nyata pada seeders. Dump `database/dumps/yoloo_merch.sql` berisi insert migrations, roles, users (termasuk record akun/hash yang tidak disalin di sini); tidak berisi data produk/konten usaha.

## A. Identitas usaha, kontak, operasional

| ID | Data field | Format | Required? | Usage/page | Current value/source | Status | Notes |
|---|---|---|---|---|---|---|---|
| BIZ-001 | Nama usaha resmi | Teks | Ya | Navbar/footer/About/invoice | Logo menyebut YOLOO Merch; SiteSettingSeeder kosong | Perlu konfirmasi | Ejaan brand dan nama legal bila berbeda. |
| BIZ-002 | Logo utama | PNG/SVG | Ya | Navbar/footer/invoice | `public/images/brand/yoloo-logo-full.png` | Perlu persetujuan | Pastikan versi dan hak penggunaan final. |
| BIZ-003 | Logo simbol | PNG/SVG | Opsional | Favicon/social | `public/images/brand/yoloo-symbol.png` | Perlu persetujuan | Konfirmasi versi final. |
| BIZ-004 | Maskot | PNG/SVG | Opsional | Hero/promosi | `public/images/brand/yoloo-mascot.png` | Perlu persetujuan | Konfirmasi asset final. |
| BIZ-005 | Deskripsi usaha | 1–3 kalimat | Ya | Home, About, SEO | Belum ada copy terverifikasi | Perlu dikumpulkan | Hindari klaim tanpa bukti. |
| BIZ-006 | Sejarah/profil | Teks | Ya | About | Sumber resmi belum ada | Perlu dikumpulkan | Cantumkan fakta yang owner setujui. |
| BIZ-007 | Visi dan misi | Teks/list | Jika dipublikasi | About | Tidak tersedia | Perlu dikumpulkan | Jangan dikarang. |
| BIZ-008 | Nilai/keunggulan | Teks/list + bukti klaim | Jika dipublikasi | About/home | Copy umum pada view | Perlu validasi | Konfirmasi klaim yang benar. |
| BIZ-009 | WhatsApp usaha | Nomor internasional | Ya untuk CTA | Kontak/follow-up | SiteSetting `whatsapp_number`, nilai belum disediakan | Perlu dikumpulkan | Verifikasi nomor resmi/link wa.me. |
| BIZ-010 | Instagram handle/URL | `@handle`, HTTPS | Jika ditampilkan | Kontak/footer | SiteSetting `instagram_handle`, `instagram_url` | Perlu dikumpulkan | Pastikan akun resmi. |
| BIZ-011 | Email bisnis | Email | Jika ditampilkan | Kontak/notifikasi | SiteSetting `email` | Perlu dikumpulkan | SMTP/deliverability terpisah. |
| BIZ-012 | Alamat/lokasi peta | Teks/link peta | Jika disediakan | Kontak/About | SiteSetting `address` | Perlu dikumpulkan | Tentukan kelayakan publik. |
| BIZ-013 | Jam operasional | Hari/jam/zona | Jika disediakan | Kontak | SiteSetting `operating_hours` | Perlu dikumpulkan | Konfirmasi zona dan hari libur. |
| BIZ-014 | Lokasi/jam pickup | Teks/jadwal | Ya untuk pickup | Checkout/order | `pickup_location`, `pickup_hours` | Perlu dikumpulkan | Tidak menambah opsi pengiriman. |
| BIZ-015 | Logo invoice | Asset path | Ya untuk invoice | PDF | SiteSetting `business_logo` | Perlu konfirmasi | Resolusi/format. |
| BIZ-016 | Identitas legal usaha | Teks/nomor | Jika diwajibkan | Invoice/legal | Tidak tersedia | Perlu keputusan legal | Batasi data yang dipublikasi. |

## B. Konten beranda dan brand

| ID | Data field | Format | Required? | Usage/page | Current value/source | Status | Notes |
|---|---|---|---|---|---|---|---|
| HOME-001 | Headline/deskripsi hero | Teks pendek | Ya | Beranda | Copy ada, owner belum validasi | Perlu persetujuan | Finalkan wording dan klaim. |
| HOME-002 | Visual hero | Image + alt + izin | Ya | Beranda | Logo/maskot tersedia | Perlu persetujuan | Pilih aset yang disetujui. |
| HOME-003 | Label/tujuan CTA | Teks + route/URL | Ya | Home/about | Route katalog/order/WhatsApp | Perlu pemeriksaan | Tujuan sesuai label. |
| HOME-004 | Produk unggulan/urutan | Daftar slug | Opsional | Beranda | Query produk aktif; pilihan unggulan belum tampak | Perlu keputusan tim | Owner memilih. |
| HOME-005 | Layanan dan proses | Nama/deskripsi | Ya | Home/about | Deskripsi generik | Perlu validasi | Daftar layanan aktual. |
| HOME-006 | Footer/copyright | Teks/link/tahun | Ya | Public pages | Footer shared ada | Perlu pemeriksaan | Kontak harus resmi. |

## C. Template pengumpulan per produk

Migration CAT menyimpan kategori, produk, gambar, opsi dan pricing. Seeder demo repository berisi produk/harga simulasi lokal, bukan katalog aktual.

| ID | Data field | Format | Required? | Usage/page | Current value/source | Status | Notes |
|---|---|---|---|---|---|---|---|
| PROD-001 | Nama/slug/kategori | Teks | Ya | Katalog/detail | Nama DEMO saja teridentifikasi | Belum terverifikasi | Samakan CAT dan kategori galeri. |
| PROD-002 | Deskripsi publik | Teks | Ya | Card/detail | Copy demo bukan bisnis | Perlu dikumpulkan | Bahasa yang disetujui. |
| PROD-003 | Gambar/alt text/izin | Image + teks | Ya untuk katalog | Card/detail/gallery | Asset brand dan placeholder demo | Perlu disediakan | Izin foto customer. |
| PROD-004 | Status publikasi | Enum produk | Ya | Katalog | Enum tersedia | Per produk | Aktif hanya bila siap. |
| PROD-005 | Model harga | fixed/starting_from/calculator/quotation | Ya | Detail/cart | Enum tersedia | Per produk | Quotation tidak direct purchase. |
| PROD-006 | Tarif/unit | Rupiah integer + pcs/lembar/set | Ya kecuali quotation | Detail/estimate | Nilai demo saja | Owner konfirmasi | Label estimasi/final. |
| PROD-007 | Minimum/maksimum order | Integer/rentang | Ya untuk direct | Configurator/cart | Minimum demo ada | Perlu validasi | Maksimum bila berlaku. |
| PROD-008 | Spesifikasi | Bahan/ukuran/ketebalan/finishing | Sesuai produk | Detail/snapshot | Contoh demo saja | Perlu dikumpulkan | Satuan/toleransi. |
| PROD-009 | Opsi produk | Grup/nilai/required/order | Jika berlaku | Detail/configurator | Schema tersedia | Per produk | Tulis semua pilihan. |
| PROD-010 | Pricing rules | Surcharge/matrix/tier/fee | Jika calculator | Estimator | Schema config tersedia | Tarif nyata belum ada | Kombinasi tidak tersedia. |
| PROD-011 | Lead time/kapasitas | Hari kerja/rentang | Jika dipublikasi | Detail/FAQ | Tidak tersedia | Perlu keputusan | Jangan janjikan tanpa persetujuan. |
| PROD-012 | Direct purchase | Boolean | Ya | Detail/cart | Schema tersedia | Per produk | Quotation harus false. |
| PROD-013 | Instruksi quotation | Teks/syarat | Untuk quotation | Form penawaran | Flow quote ada | Perlu owner | Masa berlaku/syarat. |

### Form satu produk (duplikasi per produk)

- Nama produk:
- Kategori:
- Deskripsi publik:
- Model harga:
- Harga dasar + unit (jika berlaku):
- Minimum / maksimum order:
- Spesifikasi dan satuan:
- Grup opsi wajib/opsional + nilai:
- Tarif surcharge/tier/matrix:
- Direct purchase (ya/tidak):
- Lead time (jika boleh dipublikasi):
- Gambar utama/tambahan + alt + izin:
- Status publikasi:
- Disetujui oleh/tanggal:
- Hal yang perlu dikonfirmasi:

## D. Template galeri dan kolaborasi

| ID | Data field | Format | Required? | Usage/page | Current value/source | Status | Notes |
|---|---|---|---|---|---|---|---|
| GAL-001 | Foto karya + alt | File image + teks | Ya | Grid/lightbox | Tidak ada media galeri di dump | Perlu dikumpulkan | Izin publikasi tersedia. |
| GAL-002 | Caption/judul | Teks | Ya | Galeri | Tidak ada | Perlu dikumpulkan | Hindari klaim tak terverifikasi. |
| GAL-003 | Kategori | Taxonomy | Ya untuk filter | Galeri | Usulan PRD: Sticker, Pin, Acrylic/Keychain, Printing, Merchandise Lainnya | Perlu disepakati | Selaraskan CAT/ADM. |
| GAL-004 | Produk/tanggal/konteks | Teks/tanggal | Opsional | Portfolio | Tidak ada | Perlu dikumpulkan | Lindungi data klien. |
| GAL-005 | Nama/logo event/kolaborator | Teks/file logo | Jika berlaku | Portfolio | Tidak ada | Perlu izin pihak | Hak penggunaan. |
| GAL-006 | Status/urutan publikasi | Enum/integer | Ya | Public query | Gallery schema stub | Belum didukung | ADM tentukan lifecycle. |

Form galeri: **judul/caption; foto final dan alt; kategori/produk; tanggal/konteks; nama klien/event (opsional); izin foto/logo/nama beserta tanggal dan bukti internal; status dan urutan; catatan privasi.**

## E. Template testimonial/ulasan

| ID | Data field | Format | Required? | Usage/page | Current value/source | Status | Notes |
|---|---|---|---|---|---|---|---|
| REV-001 | Nama tampilan | Nama/inisial berizin | Ya | Review card | Tidak ada ulasan nyata | Perlu dikumpulkan | Jangan gunakan tanpa izin. |
| REV-002 | Produk/pesanan | Teks/slug | Ya menurut CP | Ulasan | Tidak ada | Perlu dikumpulkan | Jangan expose detail order. |
| REV-003 | Teks asli ulasan | Teks pelanggan | Ya | Reviews/home | Tidak ada | Perlu dikumpulkan | Jangan menulis atas nama customer. |
| REV-004 | Rating | Integer 1–5 | Opsional | Review card | Tidak ada | Perlu konfirmasi | Hanya nilai dari customer. |
| REV-005 | Foto + consent | File/izin | Opsional | Review card | Tidak ada | Perlu izin | Minimalkan data pribadi. |
| REV-006 | Status publikasi | draft/published/archived | Ya | Public query | Testimonial schema stub | Belum didukung | Hanya published tampil. |
| REV-007 | Bukti persetujuan | Referensi internal/tanggal | Ya internal | ADM/retention | Belum ada field schema | Perlu keputusan | Tidak ditampilkan publik. |

Form ulasan: **nama tampilan; produk; teks asli; rating yang diberikan customer; foto dan izin; tanggal diterima; bukti izin publikasi internal; status kurasi/publikasi.**

## F. FAQ, kebijakan, order dan pembayaran

PRD menetapkan pickup-only, tanpa tracking pelanggan dan tanpa payment gateway. Rincian komersial wajib berasal dari owner.

| ID | Data/keputusan | Format | Required? | Usage | Current value/source | Status/notes |
|---|---|---|---|---|---|---|
| POL-001 | FAQ umum/produk/order | Q&A | Opsional | FAQ/detail | Tidak ada sumber resmi | Owner sediakan jawaban. |
| POL-002 | Revisi desain | Batas/jumlah/syarat | Jika berlaku | FAQ/quote | Tidak tersedia | Jangan dikarang. |
| POL-003 | Pembatalan/komplain | Tahap/syarat/waktu | Operasional | Order/FAQ | Aturan kode ada, kebijakan usaha tidak | Konfirmasi owner/FIN. |
| POL-004 | Pembayaran/DP/pelunasan | Metode/syarat/jatuh tempo | Transaksi | Quote/order | QRIS manual dirancang | Owner konfirmasi; tidak muncul sebelum harga final. |
| POL-005 | Produksi/lead time | Rentang hari kerja | Jika dijanjikan | Detail/quote | Tidak tersedia | Per SKU/custom. |
| POL-006 | Pickup | Lokasi/jadwal/instruksi | Ya | Checkout/success | SiteSetting kosong | Owner konfirmasi. |
| POL-007 | Quote validity/custom terms | Masa berlaku/syarat | Quotation | Quote | Tidak tersedia | Owner tetapkan. |
| POL-008 | Shipping | Out of scope | Tidak versi awal | Checkout | PRD menetapkan pickup | Jangan meminta alamat/ongkir. |

## G. Data alur pelanggan, transaksi, keuangan

| ID | Field | Penginput/sumber | Format | Usage | Status/notes |
|---|---|---|---|---|---|
| TX-001 | Nama pelanggan | Customer | Teks | Checkout/request/customer | Required; validasi source tersedia. |
| TX-002 | WhatsApp pelanggan | Customer | Normalized `62…` | Follow-up | Helper ada; bukan nomor bisnis. |
| TX-003 | Email/catatan | Customer | Email/teks | Checkout/email | Email optional; SMTP belum diverifikasi. |
| TX-004 | Produk/opsi/jumlah | CAT/customer | ID + snapshot + integer | Cart/order | Harga dihitung ulang server. |
| TX-005 | Lampiran desain | Customer | JPG/PNG/PDF sesuai validator | Request/item | Private temporary storage; retensi perlu keputusan. |
| TX-006 | Kode/timestamp | Sistem | WEB-/REQ-… + datetime | Receipt/admin | Otomatis; bukan status lookup public. |
| TX-007 | Channel/type/status | Sistem/admin | Project enums | FIN/report | Status request/order/payment terpisah. |
| TX-008 | Harga final/diskon/biaya | Admin | Rupiah integer | Order/invoice | Estimasi CAT bukan harga final. |
| TX-009 | QRIS/payment record | Owner/Admin | Media/instruksi + jumlah/tanggal | FIN | Verifikasi manual; no gateway. |
| TX-010 | Refund | Owner | Nominal/tanggal/alasan/referensi | Ledger/report | Catat setelah pengembalian nyata. |
| TX-011 | Invoice | Sistem/admin | Nomor + immutable snapshot | PDF | Format/identitas belum disediakan. |
| TX-012 | Expense/pembelian bahan | Admin | Tanggal/vendor/kategori/biaya | FIN/report | Tidak ada stok real-time. |
| TX-013 | Audit event | Sistem | Actor/action/subject/reason/time | Internal | Jenis event/retensi perlu tinjauan. |

## H. Legal, privasi, integrasi

| ID | Kebutuhan | Current source | Status | Data/keputusan |
|---|---|---|---|---|
| LEG-001 | Privacy notice/retensi | Halaman privacy khusus tidak ditemukan | Perlu keputusan | Tujuan, periode simpan, kontak, proses data. |
| LEG-002 | Terms pemesanan/custom | Halaman terms khusus tidak ditemukan | Perlu owner | Teks resmi/persetujuan. |
| LEG-003 | Hak desain pelanggan | Consent field tidak jelas | Perlu keputusan | Bedakan produksi dan promosi. |
| LEG-004 | Consent foto/testimonial/logo | Schema ADM belum siap | Perlu keputusan | Bukti internal dan pencabutan izin. |
| INT-001 | Email | Mail class tersedia | Unverified runtime | SMTP non-repo, jangan kirim ke customer saat audit. |
| INT-002 | WhatsApp | Link `wa.me` manual | Nomor kosong | Konfirmasi nomor; API integration tidak teridentifikasi. |
| INT-003 | Peta | Link opsional | Tidak ada | Gunakan lokasi resmi saja. |
| INT-004 | QRIS | Manual | Konsep tersedia | Owner sediakan data internal. |
| INT-005 | File storage | Laravel disks | Config ada | Backup, retensi, cleanup, akses perlu kebijakan. |

## DATA COLLECTION CHECKLIST

1. **Pemilik usaha:** [ ] identitas; [ ] profil/visi/misi/nilai; [ ] logo/maskot final; [ ] WhatsApp/Instagram/email; [ ] alamat/jam usaha/pickup; [ ] layanan/klaim; [ ] harga/DP/pembatalan/revisi/komplain; [ ] QRIS/instruksi; [ ] invoice; [ ] privacy/terms/retensi/consent.
2. **Setiap produk:** [ ] nama/kategori/status; [ ] deskripsi; [ ] model/harga/unit/minimum; [ ] spesifikasi; [ ] opsi/tarif/matrix/tier; [ ] direct/quote; [ ] lead time yang disetujui; [ ] foto/alt/izin.
3. **Setiap galeri:** [ ] foto/caption/alt; [ ] kategori/produk; [ ] tanggal/konteks; [ ] pihak terkait; [ ] bukti izin; [ ] status/urutan.
4. **Setiap ulasan:** [ ] teks asli; [ ] nama tampilan; [ ] produk; [ ] rating dari customer; [ ] izin foto/teks; [ ] tanggal; [ ] status; [ ] bukti internal.
5. **Dihasilkan sistem:** kode order/request, timestamp, snapshot, status history, saldo payment/refund, invoice number, audit events.
6. **Konfirmasi tim:** taxonomy CAT↔gallery, pricing, status/permission, schema ADM, kontrak ORD↔FIN, retention aset.
7. **Integrasi:** SMTP, WhatsApp link, peta opsional, verifikasi QRIS manual. Tidak ada gateway otomatis versi awal.
8. **Belum diperlukan:** customer status tracking, inventory real time, shipping/ongkir, customer account, gateway, notifikasi otomatis; revisi scope hanya setelah persetujuan.
