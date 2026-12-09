# Changelog

Semua perubahan pada spesifikasi dan implementasi proyek file-sharing akan dicatat di dokumen ini.

## [v1.5.26] - 2026-12-09
### Ditambahkan (Validasi Kuota Batch Pra-Upload & Proteksi Rate-Limit Login)
- **Validasi Total Ukuran Antrean Pra-Upload ([index.php](file:///c:/xampp/htdocs/file-sharing/src/Views/drive/index.php), [drive.js](file:///c:/xampp/htdocs/file-sharing/assets/js/drive.js))**:
  - Menyertakan `data-storage-used` dan `data-storage-quota` pada `#driveApp`.
  - Sebelum mengunggah satu atau banyak berkas/folder, `handleFiles()` memvalidasi total ukuran antrean terhadap sisa kuota pengguna agar langsung menolak jika melebihi kapasitas sebelum mengirim data.
- **Rate-Limit Login Anti Brute-Force di VPS Nginx (`103.155.224.238`)**:
  - Menambahkan `limit_req_zone` berbasis `map` khusus untuk `POST /?action=do_login` (`10 req/menit`, `burst=10`, status `HTTP 429`) pada `/etc/nginx/conf.d/00-security.conf` dan `cloud.frambudi.my.id.conf` tanpa memengaruhi request upload atau GET.

## [v1.5.25] - 2026-12-09
### Ditambahkan & Dioptimalkan (S3 Multipart Upload, Parallel Chunks 3x, Auto-Cleanup)
- **S3 Multipart Upload Otomatis ([S3Client.php](file:///c:/xampp/htdocs/file-sharing/src/Services/S3Client.php))**:
  - Berkas `> 32 MB` kini diunggah ke Cloudra S3 menggunakan **S3 Multipart Upload** per part `16 MB` (dengan retry 3x per part serta `AbortMultipartUpload` otomatis jika gagal).
  - Mengatasi kegagalan atau macet 99% saat mengirim file ratusan MB hingga bergiga-giga dalam 1 request `PUT` tunggal.
- **Upload Chunk Paralel 3x ([drive.js](file:///c:/xampp/htdocs/file-sharing/assets/js/drive.js))**:
  - Mengunggah hingga **3 potongan 4 MB secara bersamaan** untuk memaksimalkan throughput koneksi, disertai pelacakan `activeUploadXhrs` agar tombol *Batal* langsung menghentikan seluruh request aktif.
- **Kunci Atomik Metadata & Auto-Cleanup ([DriveController.php](file:///c:/xampp/htdocs/file-sharing/src/Controllers/DriveController.php))**:
  - Menggunakan `flock(LOCK_EX)` pada pembaruan `.meta.json` agar aman dari race condition saat chunk paralel tiba bersamaan.
  - Menambahkan pembersihan otomatis (`StorageService::cleanOldChunks(259200)`) untuk menghapus sisa chunk nganggur > 3 hari.

## [v1.5.24] - 2026-12-09
### Diperbaiki (Perbaikan Macet 99% Saat Upload File Besar ke S3 / Merge)
- **Timeout Dinamis S3 Upload ([S3Client.php](file:///c:/xampp/htdocs/file-sharing/src/Services/S3Client.php))**:
  - Menghapus batas `CURLOPT_TIMEOUT = 60` detik yang menyebabkan transfer file ratusan MB/GB ke Cloudra S3 terputus saat tahap finalisasi 99%.
  - Kini timeout dihitung dinamis berdasarkan ukuran file (`min(1800, max(300, ceil(size / 256KB)))`, 5–30 menit) dengan `CURLOPT_CONNECTTIMEOUT = 15`.
- **Proteksi File Sementara Saat Gagal Upload S3 ([StorageService.php](file:///c:/xampp/htdocs/file-sharing/src/Services/StorageService.php))**:
  - Memindahkan `@unlink($tempFilePath)` ke setelah pengecekan `$uploadResult['success']` agar file gabungan `.part` tidak terhapus jika transfer ke S3 gagal.
- **Timeout & Error Handling Final Chunk ([drive.js](file:///c:/xampp/htdocs/file-sharing/assets/js/drive.js))**:
  - Memberikan timeout 10 menit (`600000 ms`) khusus untuk potongan terakhir yang memicu proses penggabungan / transfer S3, serta mencegah retry berulang jika server mengembalikan `completed: true` dengan `success: false`.

## [v1.5.23] - 2026-12-09
### Dioptimalkan (Kapasitas Worker PHP-FPM & Grafik k6 Stress Test)
- **Scaling Worker PHP-FPM (`docker/php/zz-pool.conf`)**:
  - Menaikkan `pm.max_children` dari default `5` → **`25`** (`start_servers = 5`, `min_spare_servers = 3`, `max_spare_servers = 10`, `max_requests = 500`).
  - Mengatasi antrean proses PHP saat beban konkuren tinggi (60 Virtual Users pada pengujian Grafana k6).
- **Grafana k6 Load Test Suite ([tests/load_test.js](file:///c:/xampp/htdocs/file-sharing/tests/load_test.js))**:
  - Menambahkan skrip k6 *ramping-vus* (5 → 15 → 35 → 60 VUs) untuk mengukur batas kapasitas RPS, p95 latency, serta memverifikasi 0 error 403/5xx pada upload chunk biner.

## [v1.5.22] - 2026-12-09
### Diperbaiki & Ditambahkan (Perbaikan Error 403 Upload Batch, Unit Test & Load Test)
- **Perbaikan Akar Masalah Error 403 Acak Saat Upload Chunk**:
  - Menambahkan aturan pengecualian ModSecurity (`/etc/nginx/modsec-cloudsharing.conf`) di VPS reverse proxy `103.155.224.238` untuk endpoint `upload`, `upload_chunk`, dan `upload_avatar` (`requestBodyAccess=Off` di `phase:1`).
  - Sebelumnya, byte acak di dalam chunk biner memicu *false-positive* OWASP CRS Rule `921110` (*HTTP Request Smuggling Attack*) sehingga batch tertentu ditolak dengan `HTTP 403 Forbidden`.
- **Hardening Keamanan & Integritas Chunk**:
  - Menambahkan ekstensi `htaccess` ke daftar blokir `StorageService::isDangerousExtension()`.
  - Menambahkan `LOCK_EX` pada penulisan metadata `.meta.json` di `DriveController::uploadChunk()`.
- **Unit Test & Load Test Suite**:
  - Menambahkan [tests/unit_test.php](file:///c:/xampp/htdocs/file-sharing/tests/unit_test.php) (pengujian logika inti, keamanan ekstensi, CSRF, S3/path, dan integritas merge chunk out-of-order; mendukung `--with-db`).
  - Menambahkan [tests/load_test.php](file:///c:/xampp/htdocs/file-sharing/tests/load_test.php) (load test konkuren berbasis `curl_multi` termasuk simulasi chunk biner anti-403).

## [v1.5.21] - 2026-12-02
### Dioptimalkan (Ketahanan Upload pada Koneksi Lambat/VPN & Buffer Nginx)
- **Optimasi Ukuran Chunk & Batas Upload Langsung (`drive.js`)**:
  - Menurunkan `DIRECT_UPLOAD_LIMIT` dari `50 MB` ke `4 MB` dan `CHUNK_SIZE` dari `20 MB` ke `4 MB` agar berkas berukuran menengah (seperti 10–50 MB) langsung menggunakan **Resumable Chunked Upload** dan tidak mengulang dari 0% bila koneksi terputus.
  - Menyertakan `CHUNK_SIZE` dalam fingerprint `uploadId` agar tidak terjadi bentrok metadata antar versi ukuran chunk.
  - Menambahkan `timeout` 120 detik per potongan dengan mekanisme auto-retry saat koneksi macet.
- **Optimasi Memory Buffer Nginx (`docker/nginx/default.conf`)**:
  - Menambahkan `client_body_buffer_size 5M` agar potongan upload 4 MB diproses langsung di memori tanpa menulis file sementara berulang kali di `/var/cache/nginx/client_temp`.

## [v1.5.20] - 2026-12-02
### Ditambahkan (Switch Driver Penyimpanan Dinamis: Local Disk ↔ Cloudra S3)
- **Pengaturan Driver Penyimpanan di Panel Admin (`?action=server`)**:
  - Menambahkan pilihan **Driver Penyimpanan Utama** (*Local Disk Storage* vs *Cloudra S3 Object Storage*) pada kartu Pengaturan Global Aplikasi.
  - Admin dapat menonaktifkan penyimpanan ke Cloudra S3 dan beralih ke disk lokal kapan saja secara instan tanpa perlu mengubah file `.env` atau me-restart container.
- **Resolusi Driver Dinamis (`StorageService::getActiveDriver()`)**:
  - Memprioritaskan nilai `storage_driver` dari tabel `system_settings` dengan fallback otomatis ke `STORAGE_DRIVER` di `.env`.
  - Berkas lama yang sudah tersimpan di S3 maupun Local Disk tetap dapat diakses, diunduh, dan dihapus secara normal karena lokasi fisik diperiksa per-berkas.

## [v1.5.19] - 2026-12-02
### Diperbaiki (Sinkronisasi Aset Produksi & Perbaikan Pengunggahan Folder Penuh)
- **Sinkronisasi Total `public/assets/js/drive.js`**:
  - Menyelaraskan berkas `public/assets/js/drive.js` yang digunakan oleh Docker Nginx produksi dengan `assets/js/drive.js`. Sebelumnya pada server Nginx termuat berkas lama sehingga fitur unggah folder tidak terpicu.
- **Dukungan Penuh Pengunggahan Folder Bertingkat**:
  - Mengikat event listener input picker folder `folderUploadInput.onchange` dan fungsi pemanggil `triggerFolderUpload()`.
  - Mengirim parameter `relative_path` pada pengunggahan berkas reguler maupun potongan (*chunked upload*).
  - Mendukung rekursi drag-and-drop folder via `webkitGetAsEntry()` dengan pemindaian seluruh subfolder secara otomatis.
- **Redirect Cerdas Antar-Tab**:
  - Mendukung parameter URL `trigger_folder_upload=1` saat pengguna memicu unggah folder dari tab lain (seperti Berbintang atau Tempat Sampah).

## [v1.5.18] - 2026-11-28
### Diperbaiki & Disempurnakan (Perbaikan Theme Toggle & Ambient Login Stage)
- **Perbaikan Theme Toggle Memanjang di Dark Mode**:
  - Mengisolasi tombol toggle tema ke posisi `fixed top-4 right-4 sm:top-6 sm:right-6 z-20` sebagai *compact rounded button* independen.
  - Menghapus tag `<header>` pada view login yang sebelumnya memicu aturan global `html.dark header { background-color: ... }` sehingga tidak ada lagi kotak bar horizontal gelap yang memanjang.
- **Pembersihan Latar Belakang (Ambient Depth)**:
  - Mengganti motif tiling berulang yang tampak seperti noise/kisi-kisi layar (*screen-door effect*) dengan gradasi ambient halus (*soft radial depth*).
  - Mode gelap menghadirkan latar slate pekat yang teduh dan modern (`#080c14` dengan atmospheric radial indigo 18%).
  - Mode terang menggunakan kanvas bersih netral dengan kedalaman halus tanpa distraksi visual.
- **Penyempurnaan Proporsi Kartu Login**:
  - Mengoptimalkan lebar kontainer (`max-w-[400px]`), bayangan bertingkat (*multi-layer elevation shadow*), dan tombol aksi berkontras tinggi yang nyaman disentuh dan dilihat.

## [v1.5.17] - 2026-11-28
### Ditambahkan (Latar Belakang Motif Batik Kawung Elegan & Halus)
- **Motif Batik Kawung Geometris Nusantara**:
  - Menerapkan background pattern geometris Batik Kawung asli Indonesia secara halus (*subtle texture* 4-5% opacity) pada halaman login.
  - Vektor SVG seamless tanpa request jaringan tambahan (*zero HTTP latency* via data URI), mendukung kontras otomatis pada mode terang dan mode gelap.
  - Kartu login menggunakan efek *frosted glass* halus (`backdrop-blur-md bg-white/95 dark:bg-slate-900/95`) sehingga tetap jernih dan nyaman dibaca.

## [v1.5.16] - 2026-11-28
### Dirombak (Desain Login Anti-AI Slop: Clean, Minimalist & Focused)
- **Pembersihan Total Elemen AI-Slop**:
  - Menghapus seluruh panel samping dekorasi palsu (kartu mockup transfer palsu, orbs blur neon, latar belakang blueprint grid, dan badge buzzwords yang tidak otentik).
- **Tata Letak Centered Minimalis (Gaya Linear / Vercel / GitHub)**:
  - Form login tunggal terpusat (*centered container*) dengan kontras tinggi, tipografi jernih, dan struktur elemen yang grounded.
  - Logo dan ikon Cloud Sharing tajam berlatar kontras dengan tag versi resmi.
  - Input field solid dengan focus ring netral presisi tanpa glow berlebihan.
  - Tombol masuk solid berkontras tinggi (*solid dark button on light / solid white on dark*).
  - Tetap mempertahankan fitur utilitas penting: toggle sandi (mata), deteksi Caps Lock real-time, getar halus (*shake*) saat salah kata sandi, dan opsi persistensi sesi 30 hari (*Remember Me*).

## [v1.5.15] - 2026-11-28
### Diperbaiki & Disempurnakan (Integrasi Menu Upload Folder & Feedback Validasi)
- **Aksesibilitas Menu "Upload Folder" di Segala Tampilan**:
  - Menambahkan aksi *"Upload Folder"* ke dalam dropdown utama **"+ Baru"** di sidebar desktop dan menu **Mobile FAB**.
  - Memindahkan input native `folderUploadInput` ke level global DOM agar selalu dapat dipicu (`triggerFolderUpload()`) dari navigasi mana pun.
- **Validasi & Umpan Balik Folder Kosong**:
  - Memberikan notifikasi toast informatif (*"⚠️ Folder kosong atau tidak ada berkas di dalamnya"*) jika pengguna memilih atau mendrag folder kosong, mencegah proses menggantung tanpa umpan balik.

## [v1.5.14] - 2026-11-28
### Ditambahkan (Folder Drag & Drop Upload & Floating Mini Audio Player)
- **Unggah Seluruh Folder Sekaligus (Folder Drag & Drop Upload + Folder Input Picker)**:
  - Tombol dan dialog unggah folder (`webkitdirectory directory multiple`) di toolbar atas serta area kosong (empty state).
  - Algoritma pemindaian rekursif `scanDataTransferItems` berbasis `webkitGetAsEntry()` & `createReader()` untuk menangani drag-and-drop folder berstruktur dalam.
  - Resolusi path bertingkat otomatis di sisi server (`DriveController::resolveFolderPath`) yang secara instan membuat rantai struktur folder dan subfolder di database MySQL dan menautkan berkas ke folder terdalam yang tepat.
  - Tampilan jalur relatif folder (`relative_path`) di dock unggahan real-time.
- **Floating Mini Audio Player (Background Media Streaming)**:
  - Pemutar audio mini mengambang di pojok kiri bawah (`floatingAudioPlayer`) dengan panel kaca gelap (*backdrop-blur*).
  - Tombol aksi *"Putar di Latar Belakang (Mini Player)"* pada jendela pratinjau berkas audio (MP3, WAV, OGG, AAC, dll.).
  - Indikator Equalizer animasi bar visualizer yang berdenyut saat memutar musik.
  - Kontrol scrubber/seek bar real-time, waktu berjalan (*current time & duration*), tombol play/pause cepat, dan tombol tutup.
  - Bertahan dan tetap berputar di latar belakang (*seamless playback*) saat pengguna berpindah tab, membuka folder lain, maupun mencari berkas berkat arsitektur persisten di luar container SPA.

## [v1.5.13] - 2026-11-28
### Diperbaiki (Fix S3 Stream Download TypeError)
- **Perbaikan Streaming Unduh S3 (`DownloadService::streamS3`)**:
  - Memperbaiki ketidaksesuaian tipe parameter pemanggilan `S3Client::streamObject()` yang sebelumnya menyebabkan `PHP Fatal error: Uncaught TypeError: Argument #3 ($responseHeadersCallback) must be of type ?callable, string given` (HTTP Error 500 saat mengunduh berkas S3 seperti ID 25).
  - Mengintegrasikan pembersihan buffer output (`ob_end_clean`), penanganan header HTTP Range (mendukung resume unduhan & scrubbing media), serta penerusan header status dan metadata dari Cloudra S3 ke browser pengguna.

## [v1.5.12] - 2026-11-28
### Dirombak & Ditingkatkan (Desain Halaman Login Split-Screen SaaS & Fitur Taktil)
- **Tampilan Split-Screen Modern (Desktop Showcase + Focused Form)**:
  - Panel kiri menampilkan *Hero Showcase* berlatar gradient mendalam dengan kartu transfer *MicroSIP 9.1MB* di Cloudra S3, matriks kapabilitas (*Direct Stream 50MB, QuickLook, Enkripsi, Redis*), dan status server live.
  - Panel kanan menyajikan form login yang bersih, luas, dan berfokus pada pengalaman pengguna yang nyaman.
  - Responsif otomatis di perangkat mobile/tablet portrait dengan menyederhanakan panel kiri agar tetap cepat dan fokus.
- **Deteksi Tombol Caps Lock**:
  - Notifikasi peringatan instan (*amber alert*) saat pengguna mengetik sandi dengan tombol Caps Lock aktif untuk meminimalkan kegagalan login.
- **Efek Getar Taktil (*macOS Shake Animation*)**:
  - Kartu login otomatis bergoyang halus saat kombinasi nama pengguna atau kata sandi tidak cocok.
- **Opsi "Ingat Saya" (*Remember Me 30 Hari*)**:
  - Checkbox persistensi sesi yang memperpanjang cookie login hingga 30 hari secara aman.

## [v1.5.11] - 2026-11-28
### Ditambahkan & Ditingkatkan (Micro-Interactions, Fluid Animations & Mac-Style QuickLook)
- **Tactile Button Press Physics**:
  - Seluruh tombol interaktif (`+ Baru`, filter pill, tombol aksi modal, dan tautan aksi) kini memiliki sensasi tekan pegas fisik (`active:scale-[0.96]`) dengan durasi transisi 80ms untuk *haptic-like feedback*.
- **Fluid Floating Depth pada Kartu Berkas & Folder**:
  - Hover pada kartu berkas maupun folder kini terangkat lembut `-3px` dengan bayangan *ambient depth* bertingkat (`shadow-2xl`), dan mikro-zoom pada ikon tipe berkas (`scale(1.08)`).
- **Interactive List Row Slide**:
  - Pada tampilan tabel/list, baris yang diarahkan kursor bergeser halus `translateX(3px)` disertai aksen *left indicator border* warna brand indigo.
- **Action Icons Micro-Scale**:
  - Ikon aksi cepat (*Unduh, Bagikan, Ganti Nama, Hapus*) membesar halus `scale(1.15)` saat disentuh kursor dan menyusut `scale(0.90)` saat diklik.
- **Mac-Style QuickLook Preview (Shortcut Spasi)**:
  - Pengguna dapat memilih berkas apa saja lalu menekan tombol **Spasi** di keyboard untuk membuka atau menutup pratinjau berkas secara instan (*QuickLook*) tanpa harus melakukan *double-click*.
- **Spring Modals & Smooth Dropdown Glide**:
  - Seluruh dialog modal (`newFolderModal`, `fileDetailModal`, `shareModal`, `confirmActionModal`, dll.) kini bertransisi masuk dengan kurva pegas *cubic-bezier(0.16, 1, 0.3, 1)* dan keluar secara memudar halus.
  - Context menu dan dropdown profil meluncur dari atas (*transform-origin: top right*) dengan animasi mulus.
- **Breathing Gentle Empty States & Light Beam Progress**:
  - Ikon status kosong diberikan animasi melayang lembut (*gentle breathe*).
  - Progress bar upload dock diperkaya efek kilau berkas cahaya (*shimmer light beam*).

## [v1.5.10] - 2026-11-28
### Dioptimalkan & Ditingkatkan (Optimasi Kecepatan & UI Unggah Berkas)
- **Peningkatan Batas Unggah Langsung (Direct Stream Upload)**:
  - Batas unggah langsung satu arah tanpa pemotongan chunk dinaikkan dari **8 MB ke 50 MB** (`DIRECT_UPLOAD_LIMIT = 50MB`).
  - Berkas kecil dan menengah (seperti aplikasi/installer `MicroSIP 9.1MB`, video pendek, dokumen PDF, arsip ZIP <= 50MB) kini diunggah dalam **satu request HTTP tunggal secara instan** tanpa latensi pemecahan chunk, tanpa request pre-flight `check_upload_chunks`, dan tanpa overhead penyimpanan potongan `.part`.
- **Optimalisasi Chunked Upload untuk Berkas Besar (> 50 MB)**:
  - Ukuran potongan (chunk size) dinaikkan dari 8 MB ke **20 MB per potongan** (tetap jauh di bawah batas Cloudflare Tunnel 100 MB).
  - Mengurangi jumlah request HTTP hingga 60% pada berkas besar, meminimalkan round-trip TCP handshake.
  - Penambahan parameter dinamis `chunk_size` pada `uploadChunk()` di backend untuk sinkronisasi adaptif antara client dan server.
- **Pembaruan Antarmuka Upload Dock (Real-Time Speed & Transferred Bytes)**:
  - Menampilkan ukuran byte yang telah terkirim secara akurat (`e.g. 4.2 MB / 9.1 MB`).
  - Menampilkan indikator kecepatan unggah real-time (`Speed: 1.5 MB/s`).
  - Status pemrosesan akhir yang informatif (`Menyimpan ke Storage...`) saat data telah 100% terunggah ke server dan sedang disinkronkan ke Object Storage S3.
  - Menghilangkan tampilan potongan `(1/2)` yang membingungkan pada berkas <= 50MB.

## [v1.5.9] - 2026-11-28
### Ditambahkan & Ditingkatkan (Halaman Analisis Kapasitas Penyimpanan Server Khusus Admin)
- **Halaman Khusus Analisis Kapasitas Server (`?action=server_storage`)**:
  - Dibuat halaman manajemen kapasitas komprehensif khusus untuk *Role Admin* (`AuthService::requireAdmin()`).
  - **4 Kartu Metrik Utama (KPIs)**:
    - *Partisi Disk Server Fisik*: Ruang terpakai, sisa bebas, dan persentase gauge.
    - *Cloudra S3 Object Storage*: Status driver, nama bucket (`overheat`), kuota 100 GB, jumlah objek, dan ukuran terpakai.
    - *Total Berkas Server*: Akumulasi jumlah berkas aktif dan total ukuran berkas di seluruh server.
    - *Alokasi Kuota Pengguna*: Jumlah akun pengguna, akumulasi pemakaian kuota user, dan total kuota yang dialokasikan.
  - **Rincian Segmented Bar & Kategori Berkas Seluruh Server**:
    - Bilah horizontal segmented multi-warna proporsional terhadap total kapasitas server.
    - 6 Kartu statistik kategori berkas (Gambar, Dokumen & PDF, Video, Arsip & ZIP, Audio, dan Lainnya) yang menghitung seluruh berkas dari semua pengguna.
  - **Distribusi Driver Penyimpanan**:
    - Pembanding visual antara berkas yang tersimpan di *Local Disk Storage* vs *Cloudra S3 Object Storage*.
  - **Peringkat 10 Pengguna Pemakai Kuota Terbesar (Top Storage Consumers)**:
    - Tabel ranking pemakaian kuota per akun pengguna beserta persentase pemakaian kuota masing-masing.
  - **Tabel 50 Berkas Terbesar di Seluruh Server**:
    - Menampilkan 50 berkas terbesar dari seluruh pengguna dengan ranking, nama berkas, pemilik berkas (avatar, nama, username), lokasi driver (S3 vs Lokal), ukuran berkas & proporsi terhadap total server, tanggal unggah, serta tombol aksi cepat (Unduh & Hapus Permanen oleh Admin).
  - **Pencarian Cepat Berkas Terbesar**:
    - Input pencarian untuk memfilter berkas terbesar berdasarkan nama berkas atau nama pemilik.
  - **Aksi Hapus Berkas oleh Admin (`?action=admin_delete_file`)**:
    - Admin dapat menghapus berkas raksasa/abusive langsung dari halaman analisis dengan konfirmasi modal dan pengembalian kuota user secara atomik.
  - **Integrasi Navigasi Admin**:
    - Tombol pintasan "Kapasitas Server" di sidebar kiri (khusus Admin), dropdown menu profil, serta bilah navigasi atas halaman Kelola Pengguna dan Pengaturan Server.

## [v1.5.8] - 2026-11-28
### Ditambahkan & Ditingkatkan (Integrasi S3-Compatible Object Storage)
- **Klien S3 Mandiri Ringan (Zero-Dependency S3 Client)**:
  - Dibuat kelas native `App\Services\S3Client` berbasis cURL dan PHP HMAC SHA-256 tanpa memerlukan library eksternal (Composer / AWS SDK).
  - Mengimplementasikan spesifikasi otentikasi resmi AWS Signature Version 4 (AWS4-HMAC-SHA256).
  - Mendukung operasi: `putObject()`, `getObject()`, `getObjectToTempFile()`, `deleteObject()`, `headObject()`, `streamObject()`, serta `testConnection()`.
- **Dukungan Dual-Driver Storage (`local` & `s3`)**:
  - `StorageService`: Unggah berkas reguler maupun *chunk resumable* secara langsung ke bucket S3 (Cloudra `overheat`) dengan format path `s3://overheat/uploads/YYYY/MM/`.
  - Berkas lama di disk lokal tetap dapat diunduh dan dipratinjau secara normal tanpa memerlukan migrasi paksa (*100% backward compatible*).
  - Menangani penghapusan tunggal dan massal (*bulk delete*) berkas dari Object Storage secara otomatis saat pengguna mengosongkan sampah.
- **Streaming Berkas & HTTP Range RFC 7233**:
  - `DownloadService` mendukung *chunked direct streaming* dari S3 Object Storage ke browser.
  - Mendukung *header* `Range: bytes=start-end` untuk *seeking* video/audio dan *resumable download* tanpa membebani RAM server PHP.
- **Dukungan Kompresi ZIP Folder & Massal**:
  - `DriveController`: Pengunduhan folder atau berkas massal sebagai arsip ZIP mendukung pengunduhan objek S3 sementara dan otomatis dibersihkan setelah proses zip selesai.
- **Panel Monitoring & Alat Uji Koneksi S3 di Admin Server**:
  - Menambahkan kartu metrik "Object Storage" pada dasbor Pengaturan Server (`src/Views/admin/server.php`) yang menampilkan status driver, bucket, dan konfigurasi S3.
  - Menambahkan fitur alat pemeliharaan "Uji Koneksi S3" (`?action=test_s3`) untuk memverifikasi handshake, kredensial, dan latensi jaringan ke server Cloudra S3 secara *real-time*.

## [v1.5.7] - 2026-11-03
### Diperbaiki & Ditingkatkan (Top Navigation Bar Mobile Polish)
- **Restrukturisasi Navbar Atas pada Layar Smartphone**:
  - Judul brand `Cloud Sharing` diatur menjadi satu baris rapat (`whitespace-nowrap`) sehingga tidak lagi membungkus (*wrap*) menjadi 2 baris canggung di mobile.
  - Subtitle backend (`PHP 8.5 • Redis Powered`) dan badge versi `v1.5.7` disembunyikan di layar smartphone (`hidden sm:block` / `hidden sm:inline-flex`), merampingkan tinggi navbar menjadi `h-14` (56px) yang ringkas. Versi aplikasi tetap tersedia di dalam menu profil akun dan halaman About.
  - Tombol pintasan Command Palette `Ctrl+K` (ikon search di navbar) disembunyikan di mobile (`hidden sm:inline-flex`) untuk menghilangkan redundansi dengan kolom pencarian berkas utama di toolbar bawah.
  - Menghilangkan tumpang tindih elemen antara judul aplikasi, tombol search, toggle tema, dan tombol profil akun, sehingga bilah atas mobile kini tampil bersih, elegan, dan lega.

## [v1.5.6] - 2026-11-03
### Ditambahkan & Ditingkatkan (Penyempurnaan Tampilan Mobile Terpadu)
- **Reposisi Mobile FAB (Floating Action Button)**:
  - Mengubah posisi FAB ke `bottom-20 right-4` (80px dari bawah) sehingga mengambang bebas di atas bottom navigation bar dan **tidak lagi menabrak/menutupi tombol "Sampah"**.
  - Menggunakan fungsi terpadu `triggerFileUpload()` untuk aksi unggah berkas dari FAB.
- **Pembersihan Ruang Vertikal Header & Sidebar pada Layar HP**:
  - Menyembunyikan kartu penyimpanan sidebar yang besar dan bar shortcut keyboard desktop (`/ Cari, U Unggah, N Folder`) di mobile (`hidden lg:block` / `hidden lg:flex`), sehingga saat membuka di smartphone layar langsung fokus ke konten drive.
  - Menyembunyikan tombol header actions bertumpuk (`Catatan Baru`, `Folder Baru`, `Upload Berkas`) di mobile (`hidden sm:flex`) karena seluruh aksi cepat sudah dipusatkan pada Mobile FAB ungu di kanan bawah.
  - Menyembunyikan strip dropzone komputer di smartphone (`hidden sm:flex`).
- **Penyelarasan Toolbar Kontrol & Filter Mobile**:
  - Merapikan penataan input pencarian, kategori chip dengan horizontal swipe scroll (`no-scrollbar`), serta menyelaraskan dropdown pengurutan (*Sort*) dan pengalih tampilan (*Grid/List*) dalam baris simetris `justify-between` di smartphone.
- **Tata Letak Grid Berkas 2-Kolom yang Proporsional**:
  - Mengubah tampilan kartu berkas mobile dari 1 kolom jangkung (`grid-cols-1`) menjadi **2 kolom simetris (`grid-cols-2`)** modern standar aplikasi mobile (Google Drive/Apple Files).
  - Menyesuaikan proporsi thumbnail menjadi `h-20 sm:h-28` dan padding kartu `p-2.5 sm:p-3.5` agar nyaman dipandang.
- **Pencegahan Konten Terpotong Navigasi Bawah**:
  - Menyesuaikan padding bawah kontainer utama menjadi `pb-28 lg:pb-8` sehingga berkas di urutan paling bawah tidak terpotong oleh bilah navigasi bawah (*bottom bar*).

## [v1.5.5] - 2026-11-03
### Ditambahkan & Ditingkatkan
- **Google Drive-Style '+ Baru' Primary Action Button di Sidebar**:
  - Menambahkan tombol aksi utama `+ Baru` yang mencolok dengan efek gradien dan dropdown menu di bagian atas sidebar kiri (`<aside>`), terlihat di seluruh tab halaman (Drive Saya, Analisis Kuota, Log Aktivitas, Sampah, Tautan Publik, dll).
  - Pilihan menu cepat:
    - 📁 **Folder Baru**: Membuka modal pembuatan folder baru secara instan.
    - 📤 **Upload Berkas**: Memicu dialog unggah berkas (otomatis mengarahkan ke tab Drive Saya jika sedang berada di tab lain).
    - 📝 **Catatan / Teks Baru**: Membuka editor catatan/kode baru secara langsung.
  - Mendukung fungsi penutup otomatis (*click outside / backdrop dismiss*).

### Diperbaiki
- **Akses Pembuatan Folder dari Seluruh Tab & Modal Enhancements**:
  - Mendefinisikan fungsi global `window.openNewFolderModal()` dan `window.triggerFileUpload()` agar pemanggilan dari Mobile FAB, header, dan sidebar berjalan lancar tanpa `ReferenceError`.
  - Mengarahkan pengguna secara otomatis ke tab *Drive Saya* setelah membuat folder dari tab sekunder (seperti *Analisis Kuota* atau *Log Aktivitas*) agar folder yang baru dibuat langsung terlihat.
  - Menambahkan dukungan tema gelap (*Dark Mode*) pada modal pembuatan folder baru (`newFolderModal`).
- **Service Worker Exception Handling (`sw.js`)**:
  - Memperbaiki `TypeError: Failed to convert value to 'Response'` di console DevTools dengan menambahkan pengecekan skema protocol `http/https`, mengabaikan streaming/range request, serta menjamin seluruh alur `respondWith()` selalu mengembalikan objek `Response` valid bahkan ketika jaringan gagal atau berkas tidak ditemukan di cache.
### Diperbaiki
- **Auto-Dismiss Upload Dock Widget**:
  - Memperbaiki bug di mana notifikasi/dock progres pengunggahan kecil di sudut kanan bawah tetap bertahan di layar pada status 100% setelah berkas selesai diunggah.
  - Menambahkan animasi transisi penyelesaian (`✓ Selesai 100%` dengan indikator warna hijau *emerald*) dan auto-dismiss otomatis setelah 1.8 detik.
  - Memperbaiki dukungan tema gelap (*dark mode*) pada komponen `uploadDock`.

### Ditambahkan & Ditingkatkan (UI/UX Polish)
- **Modal Quick-Look Preview & Kontrol Gambar**:
  - Penambahan kontrol perbesar (+), perkecil (-), dan putar 90° (*rotate*) pada pratinjau gambar di dalam modal rincian berkas.
  - Shortcut keyboard `Space` untuk membuka/menutup pratinjau (*Quick-Look*) pada berkas yang sedang dipilih.
  - Dukungan penuh *Dark Mode* pada jendela modal pratinjau berkas (`fileDetailModal`).
- **Penyempurnaan Ikonografi & Badge Format Berkas**:
  - Penambahan identifikasi visual kontras tinggi untuk format installer/aplikasi (`.exe, .msi, .apk`), image disk (`.iso, .img, .dmg`), database (`.sql, .db, .sqlite`), audio (`.flac, .m4a, .wav`), dan arsip (`.rar, .7z, .tar, .gz`).
- **Interaksi Log Aktivitas & Audit Trail Cepat**:
  - Tombol **Quick Copy IP**: 1-klik untuk menyalin alamat IP pengguna ke clipboard langsung dari tabel riwayat.
  - Sakelar **Auto-Refresh (10 detik)** pada Log Aktivitas Pengguna dan Audit Trail Global Administrator untuk pemantauan data baru tanpa reload manual.
- **Mobile Floating Action Button (FAB)**:
  - Tombol aksi mengambang `+` di pojok kanan bawah khusus tampilan smartphone untuk akses instan ke: *Unggah Berkas*, *Folder Baru*, dan *Catatan Teks Baru*.
- **Breadcrumbs Folder sebagai Drop Target**:
  - Jalur navigasi folder di bagian atas kini mendukung drag-and-drop berkas langsung untuk memindahkan berkas ke folder induk dengan efek highlight hover.

## [v1.5.3] - 2026-11-03
### Ditambahkan & Ditingkatkan
- **Sistem Pagination Interaktif pada Seluruh Log Aktivitas (Audit Trail)**:
  - **Log Aktivitas Pengguna (`Drive -> Log Aktivitas`)**:
    - Penambahan navigasi halaman bernomor cerdas (pills 1, 2, 3 ... N dengan ellipsis), tombol *Prev* dan *Next* aktif/nonaktif.
    - Penampil ringkasan data (*range indicator*): `Menampilkan X - Y dari Z aktivitas`.
    - Pilihan jumlah baris per halaman dinamis (`25`, `50`, `100` entri per halaman via `log_limit`).
    - Mempertahankan filter kategori tindakan (`action_type`) dan kata kunci pencarian (`search`) di setiap navigasi halaman.
  - **Audit Trail Global Seluruh Pengguna (`Pengaturan Server -> Section 6`)**:
    - Penambahan dropdown filter tindakan instan (*Semua, Unggah, Unduh Langsung, Unduh Publik, Berbagi, Hapus, Pulihkan, Login*).
    - Penambahan pagination dinamis AJAX tanpa reload halaman lengkap dengan tombol halaman, tombol Prev/Next, dan pilihan baris (`10`, `20`, `50`).
    - Penyesuaian endpoint `get_global_logs` dengan dukungan parameter `page`, `limit`, dan `action_type`.
  - **Audit Pagination Menyeluruh Sistem**:
    - Evaluasi seluruh modul tabel: Tab Drive Saya, Keranjang Sampah, dan Tautan Publik tetap menggunakan live client-side filtering untuk menjaga kelancaran seleksi massal (*bulk action*) dan operasi *drag-and-drop*.

## [v1.5.2] - 2026-11-03
### Diperbaiki
- **Perbaikan Kosongkan Sampah (*Empty Trash*)**:
  - Memperbaiki kueri `deleteFile()` pada `StorageService` yang tidak memuat kolom `original_name`, menyebabkan *uncaught exception* saat mencatat log aktivitas permanen.
  - Memperbaiki penanganan `emptyTrash()` di `DriveController` dengan mengisolasi penghapusan folder di bawah `SET FOREIGN_KEY_CHECKS = 0` guna mencegah kegagalan *foreign key self-reference* pada subfolder di dalam sampah.
  - Memperbaiki Service Worker (`sw.js`) agar selalu mengembalikan objek `Response` valid dan tidak melemparkan `TypeError: Failed to convert value to 'Response'` saat offline fallback.

## [v1.5.1] - 2026-11-03
### Ditambahkan & Ditingkatkan
- **Direct-Offset Chunk Streaming (Zero-Merge Overhead)**:
  - Mengubah metode penggabungan potongan berkas besar: tiap potongan 8 MB langsung ditulis ke byte offset target pada berkas sementara menggunakan `fseek()`.
  - Mengeliminasi proses *reassembly / merge loop* 115 detik menjadi 0 detik, menuntaskan masalah HTTP 504 Gateway Timeout pada reverse proxy VPS.
  - Bypass kalkulasi hash SHA-256 sinkron untuk file > 50 MB guna mencegah blocking CPU/IO.
- **Proteksi Anti-Refresh Tidak Sengaja (*beforeunload Guard*)**:
  - Penambahan pendeteksi navigasi browser `beforeunload` saat proses pengunggahan aktif.
- **Auto-Detection Pintar Layar Setup Database**:
  - Deteksi otomatis lingkungan Docker vs XAMPP pada `src/Views/system/db_setup.php`.
  - Peringatan cerdas untuk penanganan password volume MariaDB yang terlanjur terinisialisasi.
- **Anti-Brute Force Password Share Publik**:
  - Penerapan rate limiting berbasis IP (maksimal 5 kali percobaan salah per 15 menit) pada pembukaan berkas yang diproteksi password.

## [v1.5.0] - 2026-11-03
### Ditambahkan & Ditingkatkan
- **Upgrade Runtime ke PHP 8.5**:
  - Peningkatan basis Docker image ke `php:8.5-fpm-alpine` dengan Zend OPcache built-in dan JIT Compiler (`tracing`, 64MB).
  - Pembersihan fungsi deprecated `curl_close()` pada `WebhookService` untuk kompatibilitas penuh PHP 8.5+.
  - Konfigurasi `display_errors = Off` dan `log_errors = On` di produksi.
  - Tampilan versi PHP dinamis di badge header dashboard.
- **Full Persistent Resumable Upload (TUS-Style Deterministic Chunks)**:
  - Penambahan endpoint `?action=check_upload_chunks` untuk memeriksa potongan berkas yang sudah ada di server sebelum pengunggahan dimulai.
  - Implementasi *deterministic file fingerprinting* di browser (`name`, `size`, `lastModified`, `folderId`) sehingga `upload_id` tetap konsisten meski tab di-refresh atau koneksi VPN/WiFi terputus.
  - Sistem otomatis melanjutkan (*resume*) pengunggahan dari chunk terakhir yang tersimpan di disk server tanpa perlu mengulang dari 0%.

## [Unreleased] - 2026-10-31
### Ditambahkan & Ditingkatkan
- **Alat Pemeliharaan & Optimasi Server (System Maintenance Tools)**:
  - Tombol **Bersihkan Chunk Unggahan** (`?action=clean_chunks`): Membersihkan seluruh sisa potongan file sementara (`storage/chunks`) dan membebaskan ruang disk fisik.
  - Tombol **Bersihkan Cache Redis & Sesi** (`?action=purge_cache`): Menghapus seluruh namespace cache `fileshare:*` dan mensinkronkan ulang data in-memory.
  - Tombol **Optimasi & Defrag Basis Data** (`?action=optimize_db`): Menjalankan `OPTIMIZE TABLE` pada 8 tabel inti MariaDB secara atomik.
  - Tombol **Uji Kecepatan Disk Storage** (`?action=benchmark_disk`): Melakukan uji tulis & baca acak 10 MB ke storage dan menghitung kecepatan nyata (MB/s).
- **Pengaturan Global Aplikasi (System Global Settings)**:
  - Panel konfigurasi baru untuk kuota default pengguna baru (GB) dan masa berlaku default tautan berbagi publik.
  - Sakelar **Mode Pemeliharaan (Maintenance Mode)**: Mengunci akses pengguna biasa saat server sedang dalam perbaikan rutin dengan pesan pengumuman kustom dan layar pemeliharaan modern (`src/Views/system/maintenance.php`).
- **Log Viewer & Riwayat Webhook (Webhook Delivery Logs)**:
  - Tabel riwayat pengiriman notifikasi webhook terakhir lengkap dengan status HTTP response, latensi milidetik, masking URL aman, dan indikator status.
- **Audit Trail Global Administrator**:
  - Tabel kronologi aktivitas seluruh pengguna sistem lintas akun dengan fitur pencarian instan nama berkas/IP/user dan filter jenis tindakan.
- **Pemantauan Beban CPU, RAM, & Uptime Server Real-Time**:
  - Kartu pemantauan beban CPU (*Load Average 1m, 5m, 15m*), penggunaan RAM fisik server, dan uptime host di halaman [Pengaturan Server](file:///c:/xampp/htdocs/file-sharing/src/Views/admin/server.php).

## [2026-10-29]
### Ditambahkan & Ditingkatkan
- **Log Aktivitas & Riwayat Unduhan Lengkap (Activity & Audit Trail) (`?action=drive&tab=activity_logs`)**:
  - Tabel dan skema baru `activity_logs` dengan migrasi *self-healing* otomatis di `Database::ensureSchema()` dan `Database::repairSchema()`.
  - Service `ActivityLogService` untuk pencatatan otomatis seluruh peristiwa: unggah berkas (langsung & resumable chunk), unduh langsung, unduh tautan publik tamu (lengkap dengan IP dan User-Agent), buat catatan/kode teks kilat, edit teks, buat/hapus folder, duplikat berkas, ganti nama berkas/folder, pemindahan berkas (drag-and-drop), berbagi ke teman, pencabutan tautan, pembuangan ke sampah, dan pemulihan berkas.
  - Tampilan dashboard audit trail terpadu di Drive (`?action=drive&tab=activity_logs`) dengan 4 kartu statistik KPI (*Total Aktivitas*, *Unduhan Hari Ini*, *Unggahan Hari Ini*, *Berkas Terpopuler*), filter chip interaktif per jenis aksi, pencarian berkas/IP, badge warna visual, deteksi perangkat/browser otomatis, format waktu lampau humanis, dan paginasi.
  - Pintasan cepat di sidebar navigasi Drive, dropdown profil pengguna, dan Command Palette (`Ctrl + K`).

## [2026-10-28]
### Ditambahkan & Ditingkatkan
- **Halaman Tentang Aplikasi & Pengembang (`?action=about`) + Kartu Info Developer di Pengaturan Server**:
  - Halaman informasi aplikasi lengkap (`src/Views/system/about.php`) berisi spesifikasi arsitektur, daftar 8 modul fitur utama, pintasan keyboard, serta profil pengembang **Habib Frambudi** (`@frambudi75` — `https://github.com/frambudi75` & `https://github.com/frambudi75/Cloud-Sharing`).
  - Kartu informasi aplikasi & pengembang juga ditambahkan langsung di halaman **Pengaturan Server** (`?action=server`), sidebar Drive, menu dropdown profil, Command Palette (`Ctrl + K`), serta footer halaman Login dan Unduh Tamu.
- **Buat & Edit Berkas Teks / Catatan / Kode Langsung di Drive (`?action=create_text_file` & `?action=save_text_file`)**:
  - Tombol **Catatan / Teks Baru** di Drive untuk membuat berkas `.txt`, `.md`, `.json`, `.csv` langsung di folder saat ini, serta tombol **✏️ Edit Teks** di dalam modal pratinjau untuk mengubah dan menyimpan berkas teks secara langsung tanpa unduh/unggah ulang.
- **Fitur Duplikat Berkas Cepat (`?action=duplicate_file`)**:
  - Opsi **Duplikat Berkas** pada menu kartu dan klik kanan untuk membuat salinan cadangan berkas (`Nama (Salinan).ext`) dalam 1 klik dengan perhitungan kuota otomatis.
- **Embedded Live Preview & Unduh PNG QR di Halaman Tamu (`?action=share`)**:
  - Menampilkan pratinjau langsung (Gambar, Video player, Audio player, dan cuplikan Teks/Kode) tepat di dalam kartu halaman unduh tamu serta tombol **Unduh Gambar QR (PNG)** baik di halaman tamu maupun di modal berbagi Drive.
- **Dark Mode Penuh & 4 Kartu Ringkasan KPI di Halaman Admin (`?action=users` & `?action=server`)**:
  - Dukungan mode gelap menyeluruh pada tabel, kartu, dan modal manajemen pengguna & server, dilengkapi 4 kartu KPI (*Total Akun*, *Status Pengguna*, *Total Alokasi Kuota*, *Total Pemakaian*) serta modal konfirmasi kustom saat menghapus pengguna.
- **Analisis Penyimpanan & 25 Berkas Terbesar (`?action=drive&tab=storage_analyzer`)**:
  - Dashboard rincian penggunaan kuota per kategori berkas, peringatan ruang sampah yang bisa dibebaskan, serta tabel 25 berkas terbesar lintas folder untuk pembersihan cepat.
- **Visual Kartu Berkas & Folder Lebih Hidup**:
  - Kartu folder menampilkan jumlah berkas & subfolder di dalamnya (`X berkas • Y folder`) dengan badge angka.
  - Kartu berkas menampilkan ilustrasi ikon berwarna sesuai tipe berkas (Video, Audio, Arsip, PDF, Code, Dokumen), efek *skeleton shimmer* saat memuat thumbnail gambar, serta pil indikator **`🔗 Publik`** / **`🔒 Publik`** / **`👥 X`** langsung di kartu.
- **Modal Konfirmasi Modern Custom (`#confirmActionModal`)**:
  - Menggantikan kotak dialog `window.confirm()` bawaan browser dengan modal konfirmasi kustom yang serasi dengan mode terang dan gelap.
- **Navigasi Galeri Pratinjau (`←` / `→`)**:
  - Tombol Sebelumnya & Berikutnya serta dukungan tombol panah keyboard kiri/kanan pada modal pratinjau berkas (`#fileDetailModal`).
- **Penyempurnaan Scrollbar Dark Mode**:
  - Penyesuaian warna *scrollbar track* dan *thumb* otomatis saat mode gelap aktif di `src/Views/layouts/header.php`.
- **Menu Pusat Kendali Tautan Publik (`?action=drive&tab=my_shares`)**:
  - Menampilkan seluruh tautan publik aktif milik pengguna beserta status proteksi kata sandi, kuota unduhan (`X / Y`), masa berlaku, tombol QR Code, Salin Link, dan pencabutan akses (`?action=revoke_public_share`).
- **Slide-Over File Inspector Drawer**:
  - Panel inspektur di sisi kanan layar untuk melihat thumbnail, metadata lengkap berkas, status berbagi, QR Code, dan aksi cepat tanpa meninggalkan halaman utama.
- **Command Palette Cepat (`Ctrl + K`)**:
  - Modal pencarian cepat lintas berkas dan pintasan aksi (*Unggah Berkas*, *Buat Folder*, *Tautan Publik*, *Ganti Mode Gelap/Terang*, *Profil*).
- **QR Code Instan pada Modal Berbagi & Halaman Unduh Tamu**:
  - Pembuatan QR Code otomatis untuk memudahkan transfer dan pengunduhan berkas dari PC ke ponsel.
- **Dropdown Menu Avatar & Mobile Bottom Navigation Bar**:
  - Penyederhanaan header atas dengan menu akun terpadu serta bilah navigasi bawah khusus perangkat mobile (`< lg`).
- **Perbaikan Ganti Kata Sandi Profil**:
  - Menjamin respons JSON murni tanpa redirect HTML `302`, trimming input otomatis, dan penyeragaman CSRF pada `ProfileController::updatePassword()`.

## [2026-10-27]
### Ditambahkan
- **Fitur User Management Lengkap & Kuota Storage per User** di [UserController.php](file:///c:/xampp/htdocs/file-sharing/src/Controllers/UserController.php) dan [users.php](file:///c:/xampp/htdocs/file-sharing/src/Views/admin/users.php):
  - Tambah pengguna baru dengan role (`admin` atau `user`) dan penetapan kuota storage (dalam GB).
  - Edit pengguna (email, role, status aktif/suspended, dan kuota penyimpanan).
  - Reset kata sandi pengguna langsung oleh Administrator.
  - Hapus pengguna dengan penghapusan otomatis berkas fisik di disk storage.
  - Bar visual penggunaan kuota masing-masing user (`X MB / Y GB`).
- **File Manager Drive Core**:
  - Drag-and-drop multi-file uploader dengan progress bar persentase real-time.
  - Pembuatan folder dan navigasi breadcrumb bertingkat.
  - In-browser file previewer (Gambar, Dokumen PDF, Video, Audio, Teks/Code).
  - Sharing engine dengan opsi kata sandi, tanggal kedaluwarsa, dan batas unduhan.
- **Portal Tamu (Guest Download)** dengan validasi kata sandi dan streaming berkas efisien.
- **Product Requirement Document (PRD)** di [prd.md](file:///c:/xampp/htdocs/file-sharing/docs/prd.md) dengan spesifikasi Model Hybrid.
- **Arsitektur Sistem** di [architecture.md](file:///c:/xampp/htdocs/file-sharing/docs/architecture.md) dengan Nginx, PHP-FPM, MariaDB di Docker serta akselerasi download via `X-Accel-Redirect`.
- **Skema Database Relasional** di [schema.md](file:///c:/xampp/htdocs/file-sharing/docs/schema.md) untuk MariaDB/MySQL.
