# Dokumentasi API Teras Admin

Dokumen ini merupakan dokumentasi implementasi API aktual dalam project backend ini. Sumbernya adalah `routes/api.php`, middleware, controller, serializer, model, dan konfigurasi yang tersedia. [BACKEND_LARAVEL_API.md](BACKEND_LARAVEL_API.md) adalah dokumen analisis historis, bukan kontrak integrasi saat ini.

## Status bukti dan batas pemeriksaan

| Penanda | Arti |
| --- | --- |
| Terverifikasi dari kode | Dapat ditelusuri ke implementasi pada working tree backend, termasuk perubahan yang belum di-commit. Tidak membuktikan server menjalankan salinan project yang sama. |
| Informasi frontend dari pengguna | Hasil pemeriksaan frontend yang disampaikan pengguna. File frontend belum diakses atau diubah dalam pekerjaan ini. |
| Belum diuji runtime | Belum dibuktikan dengan request pada server berjalan dalam pekerjaan dokumentasi ini. |
| Keputusan pengelola | Semantik bisnis atau konfigurasi infrastruktur yang belum dapat ditetapkan dari kode. |

**Seluruh contoh request, response, ID, timestamp, dan berkas pada dokumen ini adalah contoh statis dari pembacaan kode, bukan rekaman pengujian runtime.** Token dan kredensial memakai placeholder. Screenshot login HTTP 200 yang disampaikan pengguna merupakan bukti pengujian pengguna pada servernya, bukan pengujian ulang oleh penulis dokumentasi atau verifikasi seluruh endpoint.

Daftar method/path pada `routes/api.php` cocok secara statis dengan tabel endpoint dokumen ini: 65 kombinasi jika PUT dan PATCH dihitung terpisah, tidak menghitung HEAD. Route GET juga melayani HEAD melalui Laravel, dengan respons tanpa body. Pemeriksaan ini tidak menjalankan aplikasi, migration, seeder, atau test dan tidak mengakses database.

Frontend memiliki `openapi.yaml` dan sebagian kode merujuk kepadanya. Perbandingan file tersebut **belum dilakukan** karena berada di luar ruang lingkup akses. Perlu tindak lanjut penyelarasan method/path, header autentikasi, schema, enum, format tanggal, hasil import, dan status error sebelum kontrak frontend dinyatakan sinkron.

## Pemakaian

Semua path endpoint pada tabel modul memakai awalan `/api`. `API_BASE_URL` frontend dan `BASE_URL` Postman berisi **origin server tanpa suffix `/api` dan tanpa trailing slash**, misalnya `http://127.0.0.1:8000` sebagai alamat contoh. Repository frontend sudah memakai path `/api/...`. URL akhir harus seperti `http://127.0.0.1:8000/api/students`, bukan `/api/api/students`. Nilai ID pada contoh harus diganti dengan ID yang tersedia.

Untuk JSON, gunakan:

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token hasil login>
```

Login tidak memerlukan token. Kirim `Accept: application/json` untuk konsistensi respons API. Header `Content-Type: application/json` berlaku ketika mengirim body JSON; GET dan DELETE yang tidak mempunyai body tidak memerlukan Content-Type. Upload Excel memakai `multipart/form-data` dengan field `file`; biarkan HTTP client menentukan boundary. Jangan memakai Content-Type JSON pada upload. Unduhan template mengembalikan berkas XLSX saat berhasil, tetapi penolakan akses tetap berupa JSON.

Path parameter seperti `{student}`, `{section}`, `{daily_note}`, dan `{student_section}` adalah ID record, bukan nama atau NIS. `{student_section}` menunjuk ID baris keanggotaan, berbeda dari `{student}`. Pengambilan record yang tidak ditemukan menghasilkan 404; query daftar dengan filter yang tidak cocok dapat menghasilkan 200 dan array kosong. Parameter query diletakkan pada URL, bukan body GET.

Pada body, tanda wajib create tidak otomatis berarti wajib saat update. Lihat aturan masing-masing modul. Secara umum field update yang tidak dikirim dipertahankan dan field nullable yang dikirim null dikosongkan; pengecualian draft promosi serta masalah `employee_id` catatan dijelaskan khusus. Middleware bawaan merapikan string dan mengubah string kosong menjadi null, sehingga string berisi spasi saja dapat gagal aturan required. Field yang tidak memiliki aturan validasi tidak boleh dianggap mempunyai fungsi API.

## Hak akses

| Kode dalam tabel endpoint | Role yang diizinkan |
| --- | --- |
| Publik | Tanpa login |
| Login | Pengguna terautentikasi |
| Baca | `admin`, `kepala_sekolah`, `guru`, `staff` |
| Kelola | `admin`, `kepala_sekolah`, `staff` |
| Pimpinan | `admin`, `kepala_sekolah` |

CRUD catatan harian dapat dilakukan oleh seluruh role Baca. Route saat ini tidak membatasi pengubahan catatan berdasarkan kepemilikan penulis.

## Format response

Pembuatan resource memakai HTTP 201. Pembacaan, pembaruan, penghapusan, aktivasi, preview, undo, dan test bel memakai HTTP 200 jika berhasil. Login, logout, dan import juga memakai 200; POST tidak selalu berarti 201. Detail status dan schema dicantumkan per operasi pada tabel endpoint.

Contoh response berhasil untuk penghapusan siswa:

```json
{
  "message": "data siswa berhasil dihapus",
  "data": null
}
```

Endpoint daftar yang memakai pagination mengembalikan `message`, `data` berupa array, dan `meta`:

```json
{
  "message": "Data siswa berhasil diambil",
  "data": [],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 0
  }
}
```

Pagination tersedia pada siswa, tahun ajaran, rombel, keanggotaan siswa-rombel, kedua daftar relasi rombel, guru, dan catatan harian. Gunakan `page` dan `per_page`; default ukuran halaman 15, maksimum 100. Daftar siswa menolak ukuran di luar 1–100 dengan 422; endpoint paginasi lainnya membatasi nilainya ke 1–100.

Daftar bel, guru tersedia untuk wali kelas, dan riwayat kenaikan mengembalikan array tanpa `meta`. `/api/user` mengembalikan objek pengguna langsung. Penghapusan rombel hanya mengembalikan `message`. Template mengembalikan berkas, bukan JSON.

### Kesalahan

| Status | Kondisi |
| --- | --- |
| 401 | Belum login, token tidak valid, atau kredensial login salah |
| 403 | Role tidak diizinkan |
| 404 | Resource/path tidak ditemukan, termasuk resource yang sudah soft delete |
| 405 | Method tidak tersedia pada path yang diminta |
| 422 | Input tidak valid atau aturan proses tidak terpenuhi |

Contoh 401 untuk endpoint terlindungi: `{"message":"Unauthenticated."}`. Kredensial salah: `{"message":"Email atau password salah."}`. Penolakan role memakai `{"message":"Forbidden. You do not have permission to access this resource."}`. Handler authorization lain memakai pesan exception; jangan menganggap seluruh 403 memiliki teks yang sama.

Validasi melalui Laravel memakai format berikut. Teks di `errors` bergantung pada field:

```json
{
  "message": "Validation failed",
  "errors": {
    "nama_lengkap": ["Nama lengkap wajib diisi."]
  }
}
```

404 umumnya `{"message":"Resource not found."}`. CRUD rombel manual memakai `{"message":"Rombel tidak ditemukan"}`; CRUD/test bel memakai `{"message":"Bel sekolah tidak ditemukan.","data":null}`. Route relasi rombel yang memakai implicit binding mengikuti 404 umum. Duplikasi rombel mengembalikan 422 dengan `message` saja; test bel nonaktif mengembalikan 422 dengan `message` dan `data: null`.

Schema kegagalan yang dipakai pada kolom hasil gagal setiap operasi:

| Kode schema | Status dan struktur |
| --- | --- |
| `AUTH` | 401, objek dengan `message: string`; `data` dan `errors` tidak wajib ada. |
| `ROLE` | 403, objek dengan `message: string`. Berlaku pada operasi dengan kelompok role, bukan pada login atau hanya-membutuhkan-login. |
| `NOT_FOUND` | 404, objek dengan `message: string`. Pengecualian rombel/bel di atas tetap berlaku. |
| `VALIDATION` | 422, `message: "Validation failed"`, `errors: object<string, string[]>`. Key dapat berupa field bertingkat seperti `items.0.action`. |
| `SECTION_DUPLICATE` | 422, hanya `message: "Rombel pada tahun ajaran dan tingkat kelas tersebut sudah ada."`. |
| `BELL_INACTIVE` | 422, `message: "Bel sekolah sedang nonaktif."`, `data: null`. |
| `INFRA` | Bentuk 405, 413, error internal 5xx, atau respons dari proxy tidak dijamin mengikuti schema validation. Format Laravel dapat dipengaruhi APP_DEBUG. Error jaringan/CORS/TLS mungkin tidak menyediakan respons HTTP yang dapat dibaca frontend. |

Semua operasi juga dapat mengalami `INFRA`. Kegagalan ukuran file pada validasi aplikasi adalah 422 `errors.file`; batas PHP/web server/proxy dapat menolak lebih dahulu dengan respons berbeda. Frontend perlu memeriksa status HTTP dan keberadaan key sebelum membaca `errors`, serta tidak bergantung pada kecocokan teks `message`.

## Schema respons dan format tanggal

Notasi pada tabel endpoint berikut adalah schema dokumentasi, bukan nama class Resource baru. Project tidak memiliki Form Request/Resource khusus untuk modul ini; validasi ada di controller/importer dan serialisasi memakai helper respons, formatter, atau model Eloquent langsung.

| Notasi | Struktur sukses |
| --- | --- |
| `One<T>` | Objek dengan key wajib `message: string`, `data: T`. |
| `Many<T>` | Objek dengan key wajib `message: string`, `data: T[]`; tanpa meta. |
| `Page<T>` | Objek dengan key wajib `message: string`, `data: T[]`, `meta: PageMeta`. |
| `Empty` | Objek dengan key wajib `message: string`, `data: null`. |
| `Message` | Objek dengan key wajib `message: string`; tidak mempunyai key data. |
| `UserRaw` | Objek pengguna langsung; tanpa envelope message/data. |
| `XlsxFile` | Bytes berkas XLSX; bukan JSON. |

`PageMeta` memiliki empat key integer: `current_page`, `last_page`, `per_page`, `total`. Tidak ada key links/next_page_url pada helper pagination ini. `data` dapat berupa array kosong. Data yang gagal filter tidak otomatis menghasilkan 404. Pada daftar siswa, query page wajib integer minimal 1 jika dikirim; daftar lainnya memakai resolver halaman Laravel tanpa validasi page khusus dan dapat kembali ke halaman 1.

Untuk tabel schema: `ID` berarti ID numerik. Kirim integer JSON untuk foreign key dan grade. Atribut foreign key/grade pada model yang tidak mempunyai cast integer dapat mempertahankan string numerik dari input pada respons create/update sebelum dibaca ulang. Parser untuk model langsung perlu menerima integer atau string numerik pada atribut tersebut. Primary key model id menggunakan integer.

`Stamp` berarti string ISO 8601 UTC dengan akhiran Z, misalnya `2026-12-09T03:00:00.000000Z`. Timestamp database yang nullable dapat bernilai null. `Date` berarti string kalender `YYYY-MM-DD`, bukan timestamp. Field opsional pada respons dapat tidak hadir; itu berbeda dari key yang hadir dengan nilai null.

Zona waktu aplikasi ditetapkan sebagai `Asia/Jakarta` di `config/app.php`. Ini adalah konfigurasi kode, bukan hasil pembacaan konfigurasi server berjalan. Tidak ada field timezone per jadwal bel.

| Field | Format input | Format output |
| --- | --- | --- |
| Tahun ajaran date_start/date_end | Tanggal valid; gunakan YYYY-MM-DD | Date atau null melalui cast date:Y-m-d |
| Tanggal lahir siswa/ayah/ibu/wali | CRUD: YYYY-MM-DD; import: tanggal valid atau serial Excel | Stamp atau null melalui cast date Eloquent |
| Pegawai tanggal_lahir pada endpoint employees | Tanggal valid; gunakan YYYY-MM-DD | Date atau null melalui formatter pegawai |
| Pegawai tmt_jabatan | YYYY-MM-DD | String tanggal atribut database atau null; tidak diformat menjadi ISO oleh formatter |
| Catatan date | YYYY-MM-DD | Stamp melalui cast date Eloquent |
| Bel time | HH:mm, misalnya 07:00 | HH:mm; jam lokal tanpa offset |
| Bel exception_date | Tanggal valid; gunakan YYYY-MM-DD | Date atau null |
| created_at/updated_at/deleted_at, processed_at/undone_at, played_at | Dikelola backend | Stamp atau null ketika dimuat/diserialisasi |

Contoh statis berdasarkan timezone dan serializer: tanggal catatan `2026-12-09` pada tengah malam Jakarta dapat tampil sebagai `2026-12-08T17:00:00.000000Z`. Jangan mengambil sepuluh karakter pertama timestamp tersebut untuk mendapatkan tanggal kalender Jakarta. Flutter perlu membedakan tanggal kalender, jam lokal, dan suatu waktu absolut. Tanggal lahir pegawai yang tertanam sebagai model mentah dalam relasi catatan/rombel/promosi memakai cast Eloquent, sehingga dapat berupa Stamp, berbeda dari Date pada endpoint employees.

Schema objek per modul beserta relasi yang dimuat dicantumkan di bawah. Pada model langsung, create siswa/rombel/catatan dan create promosi tidak selalu memuat seluruh kolom default database karena tidak semuanya menjalankan refresh sebelum respons. Kolom nullable yang tidak dikirim dapat belum muncul, termasuk deleted_at/undone_at. Respons detail yang membaca record lengkap dapat memuat key tambahan tersebut. Jangan menganggap semua field respons create selalu tersedia hanya karena field tersebut ada pada tabel database.

## Autentikasi — task-02

Sumber: `app/Http/Controllers/AuthController.php`, `app/Http/Middleware/EnsureUserHasRole.php`, `bootstrap/app.php`.

| Method | Path | Akses | Input / fungsi | Sukses / schema | Hasil gagal aplikasi |
| --- | --- | --- | --- | --- | --- |
| POST | `/api/login` | Publik | email/password wajib; device_name opsional | `200 · One<LoginResult>` | 401 AUTH; 422 VALIDATION |
| POST | `/api/logout` | Login | Tanpa body; cabut token saat ini | `200 · Empty` | 401 AUTH |
| GET | `/api/me` | Login | Tanpa body/query; profil | `200 · One<Profile>` | 401 AUTH |
| GET | `/api/user` | Login | Tanpa body/query; atribut pengguna | `200 · UserRaw` | 401 AUTH |

Body login: `email` wajib berupa email, `password` wajib string, `device_name` opsional/null, maksimum 255 karakter.

```json
{"email":"akun@example.com","password":"password-akun","device_name":"postman"}
```

Bentuk response login:

```json
{
  "message": "Login berhasil",
  "data": {
    "token": "<token>",
    "token_type": "Bearer",
    "user": {"id": 1, "name": "Nama pengguna", "email": "akun@example.com", "role": "admin"}
  }
}
```

`GET /api/me` berisi `id`, `name`, `email`, `role` dan pesan `Data pengguna berhasil diambil`. Logout tidak memerlukan body, response `{"message":"Logout berhasil","data":null}`. Tidak ada endpoint registrasi pada `routes/api.php`.

Schema `Profile`: `id: integer`, `name: string`, `email: string`, dan `role: admin | kepala_sekolah | guru | staff`; seluruh key hadir. `LoginResult` mempunyai `token: string`, `token_type: "Bearer"`, `user: Profile`. `UserRaw` pada `/api/user` mengekspos atribut model pengguna yang tidak hidden: id, name, email, role, email_verified_at, created_at, updated_at. Tiga field waktu dapat nullable; password dan remember_token disembunyikan. `/me` lebih sesuai jika frontend hanya membutuhkan empat field profil tersebut.

### APP_KEY, API_KEY, dan API_TOKEN

| Nama | Penggunaan yang terverifikasi |
| --- | --- |
| APP_KEY | Dibaca oleh config/app.php sebagai kunci enkripsi Laravel. Bukan nilai untuk header autentikasi API. |
| API_TOKEN frontend | Nilai data.token dari login, dipakai utuh pada Authorization: Bearer. Backend tidak membaca variabel environment API_TOKEN untuk memvalidasi semua pengguna. |
| API_KEY / X-API-Key | Tidak ditemukan sebagai persyaratan autentikasi route/middleware aplikasi, konfigurasi project, public/.htaccess, compose.yaml, atau Dockerfile yang tersedia. Ini tidak membuktikan gateway/proxy di luar project tidak memerlukannya. |
| POSTMARK_API_KEY / RESEND_API_KEY | Dibaca config/services.php untuk layanan email; bukan kredensial akses endpoint administrasi sekolah. |

Pertanyaan kepada pengelola: **API_KEY yang disebut sebelumnya berarti token Sanctum atau key terpisah pada gateway/proxy?** Jika terpisah, sebutkan nama header, endpoint yang tercakup, dan apakah digunakan bersama Bearer. Kontrak dapat dijelaskan tanpa membagikan nilai kuncinya. Jangan mengirim header API key buatan sendiri untuk menggantikan Bearer.

### Memperoleh token pengembangan

1. Minta akun pengembangan yang sudah tersedia dan role-nya kepada pengelola. Seeder memakai email acak dari factory; tidak ada satu email login tetap yang dapat dijanjikan oleh dokumentasi.
2. Login dengan kredensial akun tersebut, bukan nilai APP_KEY atau kata sandi contoh dokumen.
3. Ambil data.token utuh, termasuk bagian sebelum karakter pemisah bila ada, lalu gunakan sebagai Bearer pada client bersama maupun upload multipart.
4. Gunakan `/api/me` untuk memeriksa identitas dan role. Import siswa serta pengelolaan bel memerlukan admin, kepala_sekolah, atau staff. Guru boleh membaca bel tetapi tidak melakukan operasi tulis tersebut.

Konfigurasi sumber Sanctum menetapkan `expiration => null`; AuthController tidak memasukkan expires_at pada createToken. Token yang diterbitkan alur login ini tidak mempunyai kedaluwarsa otomatis berdasarkan konfigurasi tersebut. Token tetap dapat tidak berlaku setelah dicabut/dihapus atau setelah kebijakan server berubah. Logout mencabut token yang dipakai, bukan seluruh token akun. API tidak menyediakan endpoint refresh token. Expire pada konfigurasi password reset bukan TTL token API. Konfigurasi efektif server/proxy belum diuji.

Login membuat record token. Sanctum juga dapat memperbarui last_used_at saat request bertoken, termasuk GET. Dokumentasi tidak menyamakan HTTP GET dengan jaminan tidak ada penulisan metadata autentikasi.

## Tahun ajaran — task-03

Sumber: `app/Http/Controllers/AcademicYearController.php`.

| Method | Path | Akses | Input / fungsi | Sukses / schema | Hasil gagal aplikasi |
| --- | --- | --- | --- | --- | --- |
| GET | `/api/academic-years` | Baca | Query daftar pada bagian modul; pagination | `200 · Page<AcademicYear>` | 401 AUTH; 403 ROLE |
| POST | `/api/academic-years` | Kelola | Body create pada bagian modul | `201 · One<AcademicYear>` | 401 AUTH; 403 ROLE; 422 VALIDATION |
| GET | `/api/academic-years/{academic_year}` | Baca | Tanpa body; detail ID terpilih | `200 · One<AcademicYear>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| PUT, PATCH | `/api/academic-years/{academic_year}` | Kelola | Body update pada bagian modul; field opsional | `200 · One<AcademicYear>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |
| DELETE | `/api/academic-years/{academic_year}` | Kelola | Tanpa body; soft delete | `200 · Empty` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| POST | `/api/academic-years/{academic_year}/activate` | Kelola | Tanpa body; aktifkan tahun terpilih | `200 · One<AcademicYear>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |

| Field body | Aturan |
| --- | --- |
| `name` | Wajib saat create; string maksimum 255; unik di antara tahun ajaran yang belum dihapus |
| `date_start`, `date_end` | Opsional/null; tanggal valid; bila keduanya terisi, akhir tidak boleh sebelum awal |
| `is_active` | Opsional boolean; default false |

PUT/PATCH menerima perubahan sebagian. Pengiriman null dapat mengosongkan tanggal. Mengaktifkan tahun ajaran melalui create, update, atau activate menonaktifkan tahun ajaran aktif lainnya. DELETE melakukan soft delete. Activate tidak memerlukan body.

Contoh POST:

```json
{"name":"2027/2028","date_start":"2027-07-01","date_end":"2028-06-30","is_active":true}
```

Daftar mendukung `search` pada nama, `is_active`, `sort`, `direction`. Sort: `id`, `name`, `date_start`, `date_end`, `is_active`, `created_at`; default `name` descending. Arah `asc` memilih ascending, selain itu descending.

Response detail/create/update/activate berisi objek tahun ajaran dalam `data`; daftar berisi array dan `meta`; penghapusan mengembalikan `data: null`.

Schema `AcademicYear`: id integer; name string; date_start/date_end Date atau null; is_active boolean; created_at/updated_at Stamp atau null; deleted_at Stamp atau null pada record yang dimuat lengkap. Respons create/update/activate membaca ulang record sehingga kolom default ikut dimuat. Penghapusan tidak mencari atau mengaktifkan tahun pengganti dan tidak melakukan cascade pada relasi.

Query search berupa teks pencarian sebagian. Query is_active diparsing sebagai boolean, bukan divalidasi sebagai enum: gunakan 1/0; nilai tidak dikenal dapat diperlakukan sebagai false. Sort tidak dikenal kembali ke name. Direction dibandingkan tanpa membedakan huruf besar/kecil. Tidak ada filter rentang tanggal pada index. Update sebagian tanggal dibandingkan dengan tanggal lain yang tersimpan; null eksplisit mengosongkan tanggal terkait.

## Data siswa — task-04

Sumber: `app/Http/Controllers/StudentsController.php`, `app/Models/Student.php`.

| Method | Path | Akses | Input / fungsi | Sukses / schema | Hasil gagal aplikasi |
| --- | --- | --- | --- | --- | --- |
| GET | `/api/students` | Baca | Query daftar pada bagian modul; pagination | `200 · Page<Student>` | 401 AUTH; 403 ROLE; 422 VALIDATION |
| POST | `/api/students` | Kelola | Body create pada bagian modul | `201 · One<Student>` | 401 AUTH; 403 ROLE; 422 VALIDATION |
| GET | `/api/students/{student}` | Baca | Tanpa body; detail ID terpilih | `200 · One<Student>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| PUT, PATCH | `/api/students/{student}` | Kelola | Body update pada bagian modul; field opsional | `200 · One<Student>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |
| DELETE | `/api/students/{student}` | Pimpinan | Tanpa body; soft delete | `200 · Empty` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |

`nama_lengkap` wajib saat create dan tidak boleh kosong jika dikirim saat update. Seluruh field teks maksimum 255 karakter. Field selain nama boleh null. `nis` dan `nisn` harus unik, termasuk terhadap siswa yang sudah soft delete; update boleh mempertahankan nomor milik siswa tersebut.

Field yang diterima:

| Kelompok | Field |
| --- | --- |
| Identitas | `nama_lengkap`, `nis`, `asal_sekolah`, `nisn`, `nik`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `kk`, `alamat`, `telepon` |
| Ayah | `ayah_nama`, `ayah_nik`, `ayah_pendidikan`, `ayah_pekerjaan`, `ayah_tempat_lahir`, `ayah_tanggal_lahir`, `ayah_penghasilan`, `ayah_telepon` |
| Ibu | `ibu_nama`, `ibu_nik`, `ibu_pendidikan`, `ibu_pekerjaan`, `ibu_tempat_lahir`, `ibu_tanggal_lahir`, `ibu_penghasilan`, `ibu_telepon` |
| Wali | `wali_nama`, `wali_nik`, `wali_pendidikan`, `wali_pekerjaan`, `wali_tempat_lahir`, `wali_tanggal_lahir`, `wali_penghasilan`, `wali_telepon` |

Empat field tanggal memakai `YYYY-MM-DD`. Nilai `jenis_kelamin`: `Laki-laki`, `Perempuan`, `Transgender`. Kirim nomor identitas sebagai string agar nol di depan tetap utuh.

Contoh POST:

```json
{"nama_lengkap":"Siswa Uji","nis":"UJI-0001","nisn":"0000000001","jenis_kelamin":"Laki-laki","tanggal_lahir":"2019-05-12","asal_sekolah":"PAUD","alamat":"Alamat siswa"}
```

Contoh PATCH `/api/students/{student}`:

```json
{"alamat":"Alamat baru"}
```

Detail/create/update mengembalikan objek siswa dalam `data`; daftar berisi array siswa dan `meta`. DELETE melakukan soft delete. Tanggal model diserialisasi oleh Eloquent; tampilan JSON dapat berupa timestamp ISO 8601 dengan zona UTC.

| Query daftar | Fungsi |
| --- | --- |
| `search` | Pencarian sebagian nama, NIS, atau NISN |
| `jenis_kelamin`, `asal_sekolah` | Filter nilai yang sama |
| `section_id`, `status` | Filter keanggotaan; bila keduanya diisi, harus cocok pada baris keanggotaan yang sama |
| `sort` | `id`, `nama_lengkap`, `nis`, `nisn`, `jenis_kelamin`, `asal_sekolah`, `tanggal_lahir`, `created_at` |
| `direction` | `asc` atau `desc` |

Default sort `nama_lengkap` ascending, dengan ID sebagai urutan tambahan. Contoh: `/api/students?search=UJI&per_page=2&sort=id&direction=desc`.

Schema `Student` mencakup 35 field pada tabel kelompok di atas: nama_lengkap string; empat tanggal lahir Stamp atau null; field identitas/keluarga lain string atau null. Nilai penghasilan dan nomor identitas/telepon adalah teks, bukan angka yang dihitung. Tambahan id integer; created_at/updated_at Stamp atau null; deleted_at Stamp atau null bila kolom dimuat. Respons CRUD tidak memuat status atau section_id sebagai atribut siswa: status berada pada keanggotaan. Field nullable yang tidak dikirim pada create dapat tidak muncul sampai record dibaca ulang. Tidak ada default gender atau asal sekolah yang ditetapkan oleh controller.

Search dan filter teks maksimal 255 karakter. Section_id query integer minimal 1; status query berupa string maksimal 255, bukan enum yang divalidasi pada index. Sort/direction yang tidak termasuk daftar menghasilkan 422. Penghapusan siswa tidak otomatis menghapus baris keanggotaan/catatan/riwayat promosi; relasi student dapat menjadi null pada pembacaan berikutnya. Tidak ada endpoint restore atau pencarian siswa terhapus pada API ini.

## Import Excel siswa — task-05

Sumber: `StudentsController::import()`, `app/Imports/StudentsImport.php`, `app/Imports/StudentSheetImport.php`.

| Method | Path | Akses | Input / fungsi | Sukses / schema | Hasil gagal aplikasi |
| --- | --- | --- | --- | --- | --- |
| POST | `/api/students/import` | Kelola | Multipart file wajib; ringkasan per baris | `200 · One<ImportSummary>` | 401 AUTH; 403 ROLE; 422 VALIDATION |

Kirim field `file` berupa XLSX dengan batas validasi aplikasi **10.240 KiB = 10 MiB = 10.485.760 byte**. Pemeriksaan meliputi file, MIME yang sesuai XLSX, dan ekstensi xlsx; CSV/XLS tidak diterima hanya dengan mengganti label Content-Type. Batas upload PHP, ukuran POST, web server, dan proxy dapat lebih kecil dan belum diverifikasi pada server berjalan.

Harus ada tepat satu tahun ajaran aktif yang belum soft delete. Setiap nama sheet harus termasuk daftar pada bagian template dan harus cocok dengan ejaan/spasi yang dikenal. Workbook boleh berisi sebagian sheet tersebut; tidak wajib 23 sheet. Satu sheet asing menyebabkan penolakan file sebelum penulisan siswa. Nama sheet menentukan grade dan nama rombel di tahun ajaran aktif; rombel dibuat bila belum tersedia.

Baris pertama berisi heading sesuai field siswa. Baris berikutnya berisi data. Nama siswa wajib. Sheet yang hanya berisi header dan baris kosong dilewati. Nilai teks dirapikan; `L`/`P` dinormalisasi menjadi `Laki-laki`/`Perempuan`; `Transgender` juga diterima. Tanggal serial Excel diubah menjadi tanggal. NIS/NISN yang sudah ada, termasuk soft delete, dilewati. Baris tidak valid dicatat dan tidak dimasukkan.

Ke-35 nama heading yang diterima tercantum pada tabel field siswa dan dihasilkan oleh template. Gunakan key snake_case tersebut; konfigurasi heading formatter memakai slug. Hanya nama_lengkap yang wajib pada setiap baris data. Field teks maksimum 255 karakter, selain tanggal yang memakai rule date dan gender yang memakai enum. Tidak ada validasi khusus yang menjanjikan header asing/duplikat akan ditolak dengan pesan schema: gunakan template. Kolom identitas harus disimpan sebagai teks agar nol di depan tidak hilang sebelum file diterima server. Normalisasi tidak dapat mengembalikan nol yang sudah hilang dalam file.

Tanggal lahir siswa/ayah/ibu/wali boleh kosong. Tanggal numerik Excel dalam rentang yang ditangani importer dikonversi menjadi YYYY-MM-DD; teks diperiksa dengan rule date, tidak dibatasi persis date_format:Y-m-d seperti CRUD siswa. Gunakan YYYY-MM-DD pada template untuk menghindari ambiguitas tanggal teks. Baris divalidasi sebelum pemeriksaan duplikasi; baris duplikat yang juga invalid dapat dihitung sebagai failed.

NIS atau NISN yang sama pada salah satu siswa lama menyebabkan satu baris dilewati; tidak ada upsert/update siswa lama. Duplikasi di dalam upload juga diperiksa terhadap baris yang telah berhasil ditulis sebelumnya. Urutan pemrosesan sheet mengikuti daftar importer; jangan memakai urutan tab untuk menentukan data duplikat mana yang akan diprioritaskan.

Contoh bentuk hasil:

```json
{
  "message": "Import siswa selesai.",
  "data": {
    "imported": 2,
    "skipped": 0,
    "failed": 1,
    "errors": [{"sheet":"1 Al Fajr","row":4,"reason":"Kolom nama_lengkap wajib diisi."}]
  }
}
```

Schema `ImportSummary` mempunyai key wajib imported/skipped/failed integer minimal 0 dan errors array. Tiap elemen errors mempunyai sheet string, row integer nomor baris Excel mulai dari baris data 2, dan reason string. Imported menghitung siswa baru yang ditulis beserta keanggotaannya, skipped menghitung baris duplikat yang valid, dan failed menghitung baris gagal validasi, bukan jumlah pesan kesalahan. Beberapa kegagalan pada satu baris digabungkan ke reason. Baris kosong dan sheet header-only tidak menambah skipped; penghitung bukan jumlah seluruh baris fisik file.

**Import dapat berhasil sebagian.** Kegagalan validasi baris ditangani melalui SkipsOnFailure: baris valid tetap disimpan, duplikat dilewati, dan baris invalid dilaporkan. HTTP 200 berarti proses selesai, bukan semua baris berhasil. Errors dapat berisi alasan duplikat meskipun failed bernilai 0. Frontend harus membaca ketiga penghitung dan errors.

Transaksi database tetap membungkus proses import seluruh sheet dengan handler db pada config/excel.php. Exception penulisan yang tidak ditangani membatalkan penulisan domain dalam transaksi tersebut; ini berbeda dari kegagalan validasi baris yang sengaja dilewati. Tidak ada job/progress endpoint, mode dry run, atau ID proses import. Jangan menganggap request yang gagal jaringan pasti belum menyimpan data; hasil penulisan tidak dapat dipastikan hanya dari kegagalan koneksi client.

Kegagalan file/ukuran pada validasi aplikasi memakai 422 errors.file; tidak adanya tepat satu tahun aktif memakai errors.academic_year. File dengan sheet asing juga memakai errors.file. Kegagalan pembaca yang ditangkap controller memakai pesan file tidak dapat dibaca; exception lain tidak dijamin menjadi 422.

Contoh statis hasil campuran untuk empat baris data: dua berhasil, satu duplikat pada baris 3, dan satu invalid pada baris 4:

```json
{
  "message": "Import siswa selesai.",
  "data": {
    "imported": 2,
    "skipped": 1,
    "failed": 1,
    "errors": [
      {"sheet":"1 Al Fajr","row":3,"reason":"Duplikat berdasarkan kolom nis; baris dilewati."},
      {"sheet":"1 Al Fajr","row":4,"reason":"Kolom nama_lengkap wajib diisi."}
    ]
  }
}
```

Contoh statis request: POST /api/students/import, header Accept: application/json dan Authorization: Bearer <TOKEN_CONTOH>, body multipart dengan field file berisi bytes siswa.xlsx. HTTP client harus membuat boundary dan mempertahankan nama file berekstensi xlsx.

**Informasi frontend dari pengguna:** dialog sudah membuat StudentImportRepository secara langsung; repository membuat Dio sendiri tanpa Authorization dan tanpa interceptor autentikasi pada alur tersebut. Alur ini belum mengirim Bearer token, sedangkan route mewajibkannya. Tindak lanjut frontend adalah menambahkan autentikasi pada client upload, bukan melonggarkan backend. Pemilihan XLSX, pengiriman bytes multipart field file, pembacaan penghitung/errors, dan tampilan ringkasan/error per baris sudah tersedia; tidak perlu diasumsikan belum dibuat atau dibangun ulang. Keberhasilannya terhadap server berjalan belum diuji dalam pekerjaan dokumentasi ini.

## Template import — task-06

Sumber: `app/Http/Controllers/StudentsImportTemplateController.php`.

| Method | Path | Akses | Input / fungsi | Sukses / schema | Hasil gagal aplikasi |
| --- | --- | --- | --- | --- | --- |
| GET | `/api/students/import/template` | Baca | Tanpa body/query; download template | `200 · XlsxFile` | 401 AUTH; 403 ROLE |

Response HTTP 200 dengan tipe `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet` dan nama `template-import-siswa.xlsx`. Berkas berisi 35 heading sesuai field siswa, tanpa data siswa. Kolom berformat teks, header tebal, baris header dibekukan.

Nama 23 sheet:

```text
1 Al Fajr
1 Al Qomar
1 Ad Dhuha
2 Al Bayyinah
2 An Nur
2 Al Kautsar
2 Al Lail
3 An Naml
3 An Nahl
3 Al Ashr
3 Al Fill
3 Al Ankabut
4 Al Qolam
4 Al Buruj
4 Al Anfal
4 Al Mulk
5 Al Hijr
5 As Syams
5 Al Ahqaf
5 At Thur
6 Ar Rahman
6 Al Insan
6 As Saff
```

Di Postman simpan response sebagai file. Isi sheet yang dibutuhkan lalu unggah melalui endpoint import.

Schema `XlsxFile`: bytes XLSX, Content-Type application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, Content-Disposition attachment dengan nama template-import-siswa.xlsx. Request tidak memerlukan body/query. Jangan menjalankan parser JSON pada hasil sukses. Access error tetap memakai schema JSON AUTH/ROLE. Pada Flutter Web, Content-Disposition tidak termasuk exposed headers pada konfigurasi CORS sumber saat ini; client dapat memakai nama file fallback tersebut jika header tidak dapat dibaca JavaScript.

## Rombel — task-07

Sumber: `app/Http/Controllers/SectionController.php`.

| Method | Path | Akses | Input / fungsi | Sukses / schema | Hasil gagal aplikasi |
| --- | --- | --- | --- | --- | --- |
| GET | `/api/sections` | Baca | Query daftar pada bagian modul; pagination | `200 · Page<Section>` | 401 AUTH; 403 ROLE |
| POST | `/api/sections` | Kelola | Body create pada bagian modul | `201 · One<Section>` | 401 AUTH; 403 ROLE; 422 VALIDATION, SECTION_DUPLICATE |
| GET | `/api/sections/{section}` | Baca | Tanpa body; detail ID terpilih | `200 · One<Section>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| PUT, PATCH | `/api/sections/{section}` | Kelola | Body update pada bagian modul; field opsional | `200 · One<Section>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION, SECTION_DUPLICATE |
| DELETE | `/api/sections/{section}` | Kelola | Tanpa body; hapus permanen | `200 · Message` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |

Body create memerlukan `academic_year_id`, `grade` berupa integer 1–6, dan `name` string maksimum 255. `wali_kelas_id` opsional/null, harus menunjuk pegawai yang belum dihapus. Tahun ajaran juga harus tersedia dan belum dihapus. Kombinasi tahun ajaran, grade, dan nama rombel harus unik. Update menerima sebagian field yang sama.

```json
{"academic_year_id":1,"grade":1,"name":"Al Fajr","wali_kelas_id":2}
```

Daftar mendukung `academic_year_id`, `grade`, `search` pada nama; urut grade lalu nama. Objek rombel memuat `academic_year` dan `wali_kelas`. DELETE menghapus baris rombel, bukan soft delete, dan mengembalikan `message` saja. Tidak ada cascade penghapusan keanggotaan dalam controller ini.

Schema `SectionRaw`: id integer; academic_year_id ID; grade integer atau string numerik; name string; wali_kelas_id ID atau null; created_at/updated_at Stamp atau null. Key wali_kelas_id dapat tidak muncul pada create bila tidak dikirim. `Section` pada CRUD/list menambahkan academic_year AcademicYear atau null dan wali_kelas EmployeeRaw atau null. EmployeeRaw adalah model pegawai langsung, bukan formatter Employee pada endpoint employees; rincian perbedaannya ada pada bagian pegawai.

Query academic_year_id/grade dipakai sebagai filter kesamaan tanpa validasi exists/range khusus pada index; nilai yang tidak cocok dapat menghasilkan array kosong. Search merupakan pencarian sebagian nama. Tidak ada query sort/direction khusus pada controller; urutan tetap grade dan name. Pemilihan wali kelas saat create/update hanya diperiksa sebagai pegawai tersedia, tidak diwajibkan kategori guru/aktif atau unik antar-rombel oleh validasi ini. Endpoint daftar calon wali kelas membantu pilihan frontend, tetapi bukan jaminan pembatasan write tersebut.

## Keanggotaan siswa dan rombel — task-08

Sumber: `StudentSectionController.php`, method relasi pada `StudentsController.php`/`SectionController.php`, dan `app/Models/StudentSection.php`.

| Method | Path | Akses | Input / fungsi | Sukses / schema | Hasil gagal aplikasi |
| --- | --- | --- | --- | --- | --- |
| GET | `/api/student-sections` | Baca | Query daftar pada bagian modul; pagination | `200 · Page<Enrollment>` | 401 AUTH; 403 ROLE |
| POST | `/api/student-sections` | Kelola | Body create pada bagian modul | `201 · One<Enrollment>` | 401 AUTH; 403 ROLE; 422 VALIDATION |
| GET | `/api/student-sections/{student_section}` | Baca | Tanpa body; detail ID terpilih | `200 · One<Enrollment>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| PUT, PATCH | `/api/student-sections/{student_section}` | Kelola | Body update pada bagian modul; field opsional | `200 · One<Enrollment>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |
| DELETE | `/api/student-sections/{student_section}` | Kelola | Tanpa body; hapus permanen | `200 · Empty` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| PATCH | `/api/student-sections/{student_section}/status` | Kelola | Body status wajib; enum keanggotaan | `200 · One<Enrollment>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |
| GET | `/api/students/{student}/sections` | Baca | Query page/per_page; riwayat penempatan | `200 · Page<Enrollment>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| POST | `/api/students/{student}/sections` | Kelola | Body section_id wajib; status opsional | `201 · One<Enrollment>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |
| GET | `/api/sections/{section}/students` | Baca | Query status/page/per_page; siswa dengan pivot | `200 · Page<StudentWithPivot>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| POST | `/api/sections/{section}/students` | Kelola | Body student_ids wajib; status opsional | `201 · Many<Enrollment>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |
| DELETE | `/api/sections/{section}/students/{student}` | Kelola | Tanpa body; hapus keanggotaan pasangan terpilih | `200 · Empty` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |

Status yang diterima: `aktif`, `lulus`, `tinggal kelas`, `mutasi keluar`, `mutasi masuk`, `drop out`, `naik kelas`. Default create/attach adalah `aktif`. Siswa dan tahun ajaran rombel harus tersedia. Pasangan siswa-rombel tidak boleh duplikat. Satu siswa hanya boleh memiliki satu rombel aktif dalam tahun ajaran yang sama; tahun berbeda boleh memiliki baris terpisah.

Contoh POST `/api/student-sections`:

```json
{"student_id":1,"section_id":2,"status":"aktif"}
```

Contoh POST `/api/sections/2/students`:

```json
{"student_ids":[1,3],"status":"aktif"}
```

Attach massal memakai satu transaksi: jika satu siswa gagal, seluruh attachment pada permintaan tersebut dibatalkan. Create/attach mengembalikan baris keanggotaan dalam `data`; attach massal mengembalikan array baris. Detail dan write memuat relasi `student`, `section.academic_year`. Filter daftar umum: `student_id`, `section_id`, `academic_year_id`, `status`.

DELETE benar-benar menghapus baris keanggotaan yang dipilih dan mengembalikan `data: null`; baris riwayat lain tidak dihapus.

Schema `Enrollment`: id integer; student_id ID; section_id ID atau null pada data historis; status string atau null pada data historis; created_at/updated_at Stamp atau null. Create/update API mewajibkan student dan section yang valid, status yang dikirim tidak boleh kosong, dan default create aktif. Nilai status dalam input mengikuti enum di atas. Status nullable pada data lama bukan izin mengirim null untuk write baru.

Relasi yang dimuat bergantung pada endpoint:

| Respons | Relasi tambahan |
| --- | --- |
| List/detail/create/update/status pada student-sections | student Student atau null; section SectionRaw atau null dengan academic_year AcademicYear atau null |
| POST students/{student}/sections dan POST sections/{section}/students | Sama seperti Enrollment lengkap di atas; attachment massal mengembalikan array |
| GET students/{student}/sections | Enrollment dengan section.academic_year; tidak memuat student |
| GET sections/{section}/students | Student dengan pivot; bukan Enrollment |

Schema `StudentWithPivot` menambahkan pivot berisi student_id ID, section_id ID, status string atau null, created_at/updated_at Stamp atau null. Pivot tidak menjanjikan id baris student_sections; jika membutuhkan ID keanggotaan, gunakan endpoint student-sections. Relasi student/section/academic_year dapat null ketika parent dihapus atau tidak tersedia.

List umum diurutkan menurut ID keanggotaan ascending. Daftar relasi siswa diurutkan ID keanggotaan ascending; daftar siswa dalam rombel menurut students.id ascending. Tidak ada search/sort/direction tambahan pada ketiga operasi ini. Filter status pada daftar merupakan kesamaan nilai; filter daftar tidak menjalankan validasi enum seperti write. Tahun ajaran filter umum dibaca dari section, bukan field langsung pada keanggotaan.

Untuk DELETE relasi rombel, siswa yang tidak memiliki baris pada rombel yang dipilih menghasilkan 404; keanggotaan pada rombel lain tidak dijadikan pengganti. Attach pada pasangan yang sudah ada ditolak, termasuk bila status baris lama tidak aktif. Riwayat yang dipertahankan berarti baris pada pasangan/rombel lain tetap ada, bukan membuat salinan baris yang baru dihapus.

## Data guru/pegawai — task-09

Sumber: `app/Http/Controllers/EmployeeController.php`.

| Method | Path | Akses | Input / fungsi | Sukses / schema | Hasil gagal aplikasi |
| --- | --- | --- | --- | --- | --- |
| GET | `/api/employees` | Baca | Query daftar pada bagian modul; pagination | `200 · Page<Employee>` | 401 AUTH; 403 ROLE |
| POST | `/api/employees` | Kelola | Body create pada bagian modul | `201 · One<Employee>` | 401 AUTH; 403 ROLE; 422 VALIDATION |
| GET | `/api/employees/{employee}` | Baca | Tanpa body; detail ID terpilih | `200 · One<Employee>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| PUT, PATCH | `/api/employees/{employee}` | Kelola | Body update pada bagian modul; field opsional | `200 · One<Employee>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |
| DELETE | `/api/employees/{employee}` | Kelola | Tanpa body; soft delete | `200 · Empty` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| GET | `/api/employees/available-for-homeroom` | Baca | Query tahun/exclude_section/search; calon wali kelas | `200 · Many<Employee>` | 401 AUTH; 403 ROLE |

| Field body | Aturan |
| --- | --- |
| `nama_lengkap` | Wajib create; string maksimum 255 |
| `user_id` | Opsional/null; ID akun yang ada; satu akun hanya terhubung ke satu pegawai yang belum dihapus |
| `title_depan`, `title_belakang`, `nik`, `nip`, `nuptk`, `niy`, `pendidikan_terakhir` | Opsional/null; string maksimum 50 |
| `category` | Opsional/null; `guru`, `tendik`, `non-satmikal` |
| `jenis_kelamin` | Opsional/null; `Laki-laki` atau `Perempuan` |
| `tempat_lahir`, `alamat` | Opsional/null; string maksimum 255 |
| `tanggal_lahir` | Opsional/null; tanggal valid |
| `tmt_jabatan` | Opsional/null; tanggal `YYYY-MM-DD` |
| `telepon` | Opsional/null; string maksimum 30 |
| `jabatan` | Opsional/null; string maksimum 100 |
| `is_active` | Opsional boolean; default true |

Contoh POST:

```json
{"nama_lengkap":"Guru Uji","category":"guru","user_id":2,"tmt_jabatan":"2026-07-01","is_active":true}
```

Update menerima sebagian field. Detail/create/update mengembalikan objek pegawai dan relasi `user` berisi ID, nama, email. Tanggal lahir diformat `YYYY-MM-DD`. DELETE melakukan soft delete.

Daftar mendukung `search` pada nama/NIK/NIP/NUPTK/NIY/jabatan, `category`, `is_active`, `jenis_kelamin`, `has_user`. Sort: `id`, `nama_lengkap`, `category`, `nip`, `jabatan`, `is_active`, `created_at`; default nama ascending; `direction=desc` membalik urutan.

`available-for-homeroom` mengembalikan guru aktif yang belum menjadi wali kelas di tahun yang dipilih. Query: `academic_year_id` (default tahun aktif jika ada), `exclude_section_id` (abaikan penugasan pada rombel ini), dan `search`. Hasil berupa array tanpa pagination.

Schema `Employee` pada endpoint employees memakai formatter dengan key yang selalu disusun berikut:

| Field | Tipe respons |
| --- | --- |
| id | integer |
| user_id | ID atau null |
| nama_lengkap | string |
| title_depan, title_belakang, nik, nip, nuptk, niy, tempat_lahir, alamat, telepon, pendidikan_terakhir, jabatan | string atau null |
| category | guru, tendik, non-satmikal, atau null |
| jenis_kelamin | Laki-laki, Perempuan, atau null; enum pegawai tidak mempunyai Transgender seperti siswa |
| tanggal_lahir | Date atau null |
| tmt_jabatan | String tanggal atribut database atau null |
| is_active | boolean |
| created_at, updated_at | Stamp atau null |
| user | Objek dengan id integer, name string, email string, atau null; relasi ini dimuat pada operasi baca/write pegawai |

Formatter ini tidak menambahkan deleted_at ke objek Employee. `EmployeeRaw` yang tertanam pada rombel/catatan/promosi adalah atribut model Eloquent langsung: field dasar serupa, tetapi tanggal_lahir memakai Stamp, deleted_at dapat hadir, dan relasi user tidak otomatis dimuat. Jangan menerapkan persis schema Employee yang diformat pada seluruh objek relasi pegawai.

Query category/jenis_kelamin tidak divalidasi sebagai enum pada index: nilai yang tidak cocok bisa menghasilkan data kosong. Is_active dan has_user memakai parsing boolean; nilai tidak dikenal diabaikan, berbeda dari filter bel/tahun ajaran yang dapat memperlakukannya sebagai false. Gunakan 1/0 pada query. Sort tidak dikenal kembali ke nama_lengkap; direction selain desc menjadi asc, tanpa membedakan huruf besar/kecil. Search memeriksa sebagian teks pada field yang disebutkan di atas.

Jika available-for-homeroom tidak menerima academic_year_id dan tidak ada tahun aktif, pemeriksaan penugasan per tahun tidak diterapkan; guru aktif kategori guru masih dapat dikembalikan. Controller ini tidak memvalidasi exists untuk ID query tersebut atau memastikan exclude_section_id berasal dari tahun yang sama. Penghapusan pegawai tidak otomatis menghapus akun pengguna/rombel/catatan terkait; relasi pegawai dapat menjadi null.

## Kenaikan dan status siswa — task-10 dan task-11

Sumber: `app/Http/Controllers/PromotionController.php`, `Promotion.php`, `PromotionItem.php`.

| Method | Path | Akses | Input / fungsi | Sukses / schema | Hasil gagal aplikasi |
| --- | --- | --- | --- | --- | --- |
| GET | `/api/promotions` | Baca | Query daftar pada bagian modul; tanpa pagination | `200 · Many<PromotionDetail>` | 401 AUTH; 403 ROLE |
| GET | `/api/promotions/{promotion}` | Baca | Tanpa body; detail ID terpilih | `200 · One<PromotionDetail>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| POST | `/api/promotions/preview` | Pimpinan | Body tahun sumber/tujuan wajib; section sumber opsional | `200 · One<PreviewResult>` | 401 AUTH; 403 ROLE; 422 VALIDATION |
| POST | `/api/promotions` | Pimpinan | Body create pada bagian modul | `201 · One<PromotionExecution>` | 401 AUTH; 403 ROLE; 422 VALIDATION |
| PUT, PATCH | `/api/promotions/{promotion}` | Pimpinan | Body students wajib; mengganti item draft | `200 · One<PromotionDraftResult>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |
| DELETE | `/api/promotions/{promotion}` | Pimpinan | Tanpa body; hapus draft | `200 · Empty` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |
| POST | `/api/promotions/{promotion}/undo` | Pimpinan | Tanpa body; batalkan processed jika tidak konflik | `200 · One<PromotionUndoResult>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |

### Preview

Body wajib `source_academic_year_id` dan `target_academic_year_id` yang berbeda dan belum dihapus. `source_section_id` opsional/null, harus berasal dari tahun sumber.

```json
{"source_academic_year_id":1,"target_academic_year_id":2,"source_section_id":3}
```

Response `message: Success`, dengan `data.source_academic_year`, `data.target_academic_year`, `data.students`, dan `data.total_students`. Tiap siswa berisi `student_id`, `nama_lengkap`, `nis`, `source_student_section_id`, `source_section` (`id`, `grade`, `name`), `action: null`, `target_section_id: null`, `status: pending`. Hanya keanggotaan aktif dari tahun/rombel sumber yang ditampilkan.

### Eksekusi

Body wajib kedua tahun berbeda dan `source_section_id`. `target_section_id` opsional/null dan digunakan sebagai tujuan default. `notes` opsional/null maksimum 1000 karakter. `items` opsional/null; jika diisi harus array minimal satu item, dengan `student_id` berbeda dan `action` wajib.

| Action | Perubahan sumber | Tujuan |
| --- | --- | --- |
| `naik` | `naik kelas` | Grade sumber + 1 pada tahun tujuan; hanya kelas 1–5 |
| `tinggal kelas` | `tinggal kelas` | Grade yang sama pada tahun tujuan |
| `lulus` | `lulus` | Tidak membuat keanggotaan baru; hanya kelas 6 |
| `mutasi keluar` | `mutasi keluar` | Tidak membuat keanggotaan baru |

Jika `items` tidak diisi, semua siswa aktif pada rombel sumber diproses: kelas 1–5 naik, kelas 6 lulus. Tujuan per item dapat memakai `items[].target_section_id`. Tujuan default tidak dipakai untuk aksi lulus/mutasi keluar. Penulis proses diambil dari pegawai akun login jika tersedia, atau null.

Contoh POST `/api/promotions`:

```json
{
  "source_academic_year_id": 1,
  "target_academic_year_id": 2,
  "source_section_id": 3,
  "target_section_id": 4,
  "notes": "Kenaikan tahun ajaran",
  "items": [{"student_id":1,"action":"naik","target_section_id":4}]
}
```

Siswa wajib aktif di rombel sumber. Grade dan tahun tujuan harus sesuai. Pasangan keanggotaan tujuan tidak boleh sudah ada, dan siswa tidak boleh memiliki rombel aktif lain pada tahun tujuan. Kegagalan salah satu item membatalkan seluruh penulisan.

Response 201 memakai pesan `Kenaikan kelas berhasil diproses`; `data` berisi record promotion dengan status `processed`, `processed_at`, `items`, dan `summary` jumlah siswa per action, misalnya `{"naik":1}`. Item mencatat status sebelumnya, ID baris sumber, dan ID baris tujuan yang dibuat.

### Draft dan pembatalan

PUT/PATCH draft memerlukan `students` array minimal satu, dengan `student_id`, `action`, serta `source_student_section_id` untuk aksi selain mutasi masuk. `target_section_id` diperlukan untuk naik/tinggal kelas/mutasi masuk, dan tidak dipakai untuk lulus/mutasi keluar. `employee_id` dan `notes` opsional/null. Pembaruan ini mengganti seluruh item draft dan tidak memindahkan siswa.

```json
{"notes":"Revisi keputusan","students":[{"student_id":1,"source_student_section_id":5,"action":"naik","target_section_id":4}]}
```

Route update lama juga menerima aksi `mutasi masuk` untuk draft. POST `/api/promotions` saat ini hanya menerima empat aksi pada tabel eksekusi dan langsung menghasilkan status processed; tidak ada endpoint terpisah untuk membuat atau mengeksekusi draft.

Update draft memiliki perilaku khusus: students wajib dikirim setiap kali dan seluruh item lama diganti, bukan digabung. Notes dan employee_id yang tidak dikirim disimpan sebagai null, bukan dipertahankan. Notes update hanya memakai nullable|string tanpa batas max:1000 yang berlaku pada POST. Untuk lulus/mutasi keluar pada draft, target_section_id non-null ditolak; pada eksekusi POST, tujuan yang valid sebagai ID tetapi tidak dipakai aksi tersebut diabaikan oleh rencana item. Jangan menggunakan satu DTO request tanpa membedakan POST items dan update students.

Undo tidak memerlukan body. Proses harus masih `processed`. Keanggotaan sumber dan tujuan harus tetap sesuai catatan proses; tujuan yang sudah berubah/hilang atau rombel aktif lain di tahun sumber menyebabkan 422. Jika valid, baris tujuan yang dibuat proses dihapus, status sumber dikembalikan, item dan promotion menjadi `undone`, serta `undone_at` diisi. Pembatalan kedua ditolak. Response berisi pesan `Kenaikan kelas berhasil dibatalkan` dan promotion beserta itemnya.

Schema promosi dan perbedaan tiap operasi:

| Objek | Field dan tipe |
| --- | --- |
| Promotion | id integer; source_academic_year_id/target_academic_year_id ID; source_section_id/target_section_id/employee_id ID atau null; status string (alur API memakai draft/processed/undone); notes string atau null; processed_at/undone_at Stamp atau null ketika hadir; created_at/updated_at Stamp atau null |
| PromotionItem | id integer; promotion_id/student_id ID; source_student_section_id/created_student_section_id/target_section_id ID atau null; action string; status pending/processed/undone pada alur ini; previous_status string atau null; created_at/updated_at Stamp atau null |
| PromotionExecution | Promotion dengan items PromotionItem[] dan summary object dengan key nama action dan nilai jumlah integer; hanya hasil POST eksekusi yang menambahkan summary |
| PromotionDetail | Promotion dengan source_academic_year/target_academic_year AcademicYear atau null, source_section SectionRaw atau null, employee EmployeeRaw atau null, dan items PromotionItem[] yang memuat student Student atau null dan target_section SectionRaw atau null |
| PromotionDraftResult | Promotion dengan items PromotionItem[] yang memuat student dan target_section; tidak menjanjikan relasi header atau summary |
| PromotionUndoResult | Promotion dengan items PromotionItem[]; tanpa summary atau relasi student/target_section item yang dimuat khusus |
| PreviewResult | source_academic_year AcademicYear; target_academic_year AcademicYear; students PreviewStudent[]; total_students integer |
| PreviewStudent | student_id integer; nama_lengkap string; nis string atau null; source_student_section_id integer; source_section objek id integer, grade integer atau string numerik, name string; action null; target_section_id null; status pending |

GET daftar memakai array PromotionDetail, bukan pagination. Tidak ada query filter/search/sort yang diterapkan oleh index; urutan created_at descending. GET detail tidak menambahkan summary. Relasi bisa null jika parent terhapus. Pada create yang tidak refresh, undone_at dapat tidak muncul sampai pembacaan berikutnya. PromotionItem menyimpan ID baris tujuan sebagai referensi riwayat walaupun baris tujuan kemudian dihapus oleh undo.

Kegagalan bisnis memakai 422 VALIDATION, misalnya errors.source_section_id ketika sumber tidak sesuai, errors.items atau key items.N.action/target_section_id ketika rencana tidak valid, errors.status saat mengubah/menghapus bukan draft, dan errors.promotion saat undo ditolak. Key error dapat berbeda antara rencana massal default dan request items; client perlu membaca map errors secara umum. Tidak ada janji idempotency key, pagination riwayat, atau alur draft-ke-eksekusi terpisah yang belum tersedia.

## Catatan harian — task-12

Sumber: `app/Http/Controllers/DailyNoteController.php`, `app/Models/DailyNote.php`.

| Method | Path | Akses | Input / fungsi | Sukses / schema | Hasil gagal aplikasi |
| --- | --- | --- | --- | --- | --- |
| GET | `/api/daily-notes` | Baca | Query daftar pada bagian modul; pagination | `200 · Page<DailyNote>` | 401 AUTH; 403 ROLE; 422 VALIDATION |
| POST | `/api/daily-notes` | Baca | Body create pada bagian modul | `201 · One<DailyNote>` | 401 AUTH; 403 ROLE; 422 VALIDATION |
| GET | `/api/daily-notes/{daily_note}` | Baca | Tanpa body; detail ID terpilih | `200 · One<DailyNote>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| PUT, PATCH | `/api/daily-notes/{daily_note}` | Baca | Body update pada bagian modul; field opsional | `200 · One<DailyNote>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |
| DELETE | `/api/daily-notes/{daily_note}` | Baca | Tanpa body; soft delete | `200 · Empty` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |

| Field body | Aturan |
| --- | --- |
| `student_id`, `section_id` | Minimal salah satu terisi; ID tersedia; siswa belum dihapus |
| `academic_year_id` | Opsional/null; tahun tersedia dan belum dihapus |
| `date` | Wajib create; format `YYYY-MM-DD` |
| `content` | Wajib create; string tidak kosong |
| `title`, `category`, `status` | Opsional/null; string maksimum 255 |
| `employee_id` | Create menetapkan penulis dari akun login. Jangan kirim pada update; nilai terisi ditolak, tetapi null mempunyai celah implementasi yang dijelaskan di bawah. |

Akun pembuat harus terhubung ke pegawai yang belum dihapus. Jika tidak, create ditolak 422 dengan error `employee_id`. Create menetapkan penulis dari akun login. Pada update normal yang tidak mengirim employee_id, penulis dipertahankan. **Ada masalah implementasi pada pengiriman employee_id null yang dijelaskan di bawah; pelestarian penulis belum boleh dianggap terjamin untuk semua payload.**

Jika siswa dan rombel sama-sama diisi, harus ada baris keanggotaan siswa pada rombel tersebut. Tidak disyaratkan status aktif. Tahun ajaran rombel harus tersedia; tahun catatan mengikuti tahun rombel bila belum diisi dan ditolak jika berbeda. Pada update lintas tahun, sesuaikan juga `academic_year_id` atau kirim null agar mengikuti rombel baru.

Contoh POST untuk siswa:

```json
{"student_id":1,"date":"2026-12-09","title":"Perkembangan membaca","content":"Siswa menyelesaikan latihan membaca.","category":"akademik","status":"published"}
```

Untuk catatan rombel, ganti `student_id` dengan `section_id`. Update menerima sebagian field; pengosongan siswa dan rombel sekaligus ditolak. Detail/create/update berisi objek catatan dan relasi `student`, `section`, `employee`, `academic_year`. DELETE melakukan soft delete dan mengembalikan `data: null`.

Query daftar: `date` (`YYYY-MM-DD`), `student_id`, `section_id`, `employee_id`, `academic_year_id`, `page`, `per_page`. Filter dapat digabungkan. Urutan tanggal terbaru, lalu ID terbaru.

Empat ID filter opsional/null, harus integer minimal 1 jika terisi, tetapi tidak divalidasi exists pada index. Date filter opsional/null dan harus YYYY-MM-DD jika terisi. Tidak ada filter category/status, search teks, rentang tanggal, atau sort/direction tambahan yang diterapkan oleh index. Category/status body adalah string bebas maksimal 255, bukan enum draft/published yang diwajibkan. Client tidak boleh menyimpulkan enum hanya dari contoh seeder.

Schema `DailyNote`: id integer; student_id/section_id/employee_id/academic_year_id ID atau null ketika kolom hadir; date Stamp; content string; title/category/status string atau null; created_at/updated_at Stamp atau null; deleted_at Stamp atau null ketika kolom dimuat. Content wajib tidak kosong pada write API. Create menetapkan employee_id dari akun, namun key nullable lain yang tidak dikirim dapat tidak muncul sebelum refresh/detail. Respons read/create/update memuat student Student atau null, section SectionRaw atau null, employee EmployeeRaw atau null, academic_year AcademicYear atau null. Section pada relasi catatan tidak otomatis memuat wali_kelas/academic_year di dalamnya; tahun catatan dimuat pada relasi academic_year terpisah.

Pada update, date/content tidak wajib dikirim, tetapi tidak boleh null/kosong jika dikirim. Validasi kombinasi siswa, rombel, dan tahun menggunakan gabungan nilai baru dengan nilai yang tersimpan. Penghapusan satu target tidak boleh menyisakan student_id dan section_id sama-sama null. Route tidak membatasi update/delete pada pemilik catatan; seluruh role Baca mempunyai akses CRUD menurut middleware saat ini.

### Masalah implementasi terpisah: employee_id null pada update

Dokumentasi sebelumnya menyebut penulis selalu tetap. Pembacaan kode menunjukkan aturan employee_id memakai prohibited, yang melarang nilai terisi tetapi membolehkan nilai kosong seperti null. Hasil validasi kemudian diteruskan ke model update tanpa mengeluarkan employee_id dari data. Karena employee_id termasuk fillable dan nullable, payload update `{"employee_id":null}` dapat mengosongkan penulis. Ini merupakan temuan statis yang perlu pengujian terisolasi dan perbaikan implementasi terpisah; **belum diperbaiki atau diuji runtime dalam pekerjaan dokumentasi ini**.

Frontend harus tidak mengirim employee_id saat create/update. Ini langkah integrasi sementara, bukan pengganti perbaikan server dan bukan jaminan perlindungan penulis terhadap client lain. Usulan perbaikan terpisah adalah mencegah employee_id ikut data update dan menambahkan pengujian null; controller/test tidak diubah pada pekerjaan dokumentasi ini.

## Bel sekolah — task-13

Sumber: `app/Http/Controllers/SchoolBellController.php`.

| Method | Path | Akses | Input / fungsi | Sukses / schema | Hasil gagal aplikasi |
| --- | --- | --- | --- | --- | --- |
| GET | `/api/school-bells` | Baca | Query daftar pada bagian modul; tanpa pagination | `200 · Many<SchoolBell>` | 401 AUTH; 403 ROLE |
| POST | `/api/school-bells` | Kelola | Body create pada bagian modul | `201 · One<SchoolBell>` | 401 AUTH; 403 ROLE; 422 VALIDATION |
| GET | `/api/school-bells/{school_bell}` | Baca | Tanpa body; detail ID terpilih | `200 · One<SchoolBell>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| PUT, PATCH | `/api/school-bells/{school_bell}` | Kelola | Body update pada bagian modul; field opsional | `200 · One<SchoolBell>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 VALIDATION |
| DELETE | `/api/school-bells/{school_bell}` | Kelola | Tanpa body; soft delete | `200 · Empty` | 401 AUTH; 403 ROLE; 404 NOT_FOUND |
| POST | `/api/school-bells/{school_bell}/test` | Kelola | Tanpa body; simulasi bel aktif | `200 · One<BellTestResult>` | 401 AUTH; 403 ROLE; 404 NOT_FOUND; 422 BELL_INACTIVE |

| Field body | Aturan |
| --- | --- |
| `name` | Wajib create; string maksimum 255 |
| `time` | Wajib create; `HH:MM` |
| `day` | Opsional/null; senin, selasa, rabu, kamis, jumat, sabtu |
| `duration_seconds` | Opsional/null; integer 0–3600; null menjadi 0 |
| `schedule_type` | Opsional/null; masuk, istirahat, pulang |
| `exception_date` | Opsional/null; tanggal valid |
| `is_active` | Opsional boolean; default true |

Hari dan tipe jadwal dinormalisasi menjadi huruf kecil. Update menerima sebagian field yang sama. Response memformat jam sebagai `HH:MM`, durasi integer, tanggal pengecualian `YYYY-MM-DD`, dan status aktif boolean.

```json
{"name":"Bel masuk","day":"Senin","time":"07:00","duration_seconds":10,"schedule_type":"Masuk","exception_date":null,"is_active":true}
```

Daftar mendukung `is_active`, `day`, `schedule_type`, urut jam ascending, tanpa pagination. DELETE melakukan soft delete.

Endpoint `/test` tidak memerlukan body. Bel aktif menghasilkan `data` berisi `id`, `name`, `time`, `duration_seconds`, `schedule_type`, `played_at`. Bel nonaktif ditolak 422 dengan pesan `Bel sekolah sedang nonaktif.`. Implementasi ini merupakan simulasi response; tidak mengirim perintah ke perangkat bel dan tidak menjalankan scheduler.

Schema `SchoolBell` memakai key yang selalu disusun formatter: id integer; name string; day enum hari di atas atau null; time string HH:mm; duration_seconds integer; schedule_type enum di atas atau null; exception_date Date atau null; is_active boolean JSON; created_at/updated_at Stamp atau null. Deleted_at tidak ditambahkan pada objek formatter. `BellTestResult` memiliki id integer, name string, time HH:mm, duration_seconds integer, schedule_type string atau null, played_at Stamp. Tidak ada meta pagination pada daftar bel.

Create hanya mewajibkan name/time. Pada update, field yang tidak dikirim dipertahankan; day/schedule_type/exception_date boleh dikosongkan dengan null dan duration_seconds null menjadi 0. Is_active tidak nullable: kirim true/false sebagai boolean JSON, bukan string "true"/"false". Rule boolean juga menerima 0/1 serta string "0"/"1". Jam `07:00:00` tidak sesuai date_format:H:i. Hari Minggu dan schedule_type weekly/once tidak termasuk enum write. Enum hari/tipe dinormalisasi ke huruf kecil, bukan diterjemahkan dari nama bahasa Inggris.

Query is_active diparsing menggunakan FILTER_VALIDATE_BOOLEAN, bukan validasi body; gunakan 1/0 atau true/false pada query. Nilai query boolean tidak dikenal dapat menjadi false, bukan 422. Day/schedule_type query diubah ke huruf kecil lalu difilter sebagai kesamaan nilai; enum tidak divalidasi pada index. Query search, sort, page, dan per_page tidak diterapkan. Endpoint test hanya memeriksa record tersedia dan is_active; ia tidak memeriksa apakah hari, tanggal, atau jam saat request cocok dengan jadwal.

### Penyimpanan saat ini dan penafsiran kalender frontend

**Terverifikasi dari kode:** day dan exception_date divalidasi secara mandiri. Tidak ada required_without, aturan saling eksklusif, pemeriksaan kecocokan hari-tanggal, atau aturan prioritas di antara keduanya. Semua kombinasi berikut dapat disimpan jika field lain valid:

| day | exception_date | Kemampuan backend saat ini | Asumsi tampilan frontend dari pengguna |
| --- | --- | --- | --- |
| Terisi | null | Menyimpan hari/jam; tidak menjalankan pengulangan | Ditampilkan sebagai jadwal berulang menurut hari |
| null | Terisi | Menyimpan tanggal/jam; tidak menjalankan jadwal satu tanggal | Ditampilkan sebagai jadwal satu tanggal |
| Terisi | Terisi | Keduanya dapat disimpan; makna/prioritas tidak ditetapkan | Penafsiran pastinya perlu diselaraskan dengan keputusan pengelola |
| null | null | Diterima bila name/time valid | Tidak ditampilkan pada kalender |

Schedule_type masuk/istirahat/pulang adalah kategori bel, bukan frekuensi pengulangan. Nama exception_date sendiri belum menetapkan apakah tanggal tersebut harus dijalankan atau dikecualikan. Tidak ditemukan scheduler, pemicu perangkat, atau executor jadwal pada implementasi project yang diperiksa.

**Informasi frontend dari pengguna:** method/path CRUD, parser data, pilihan Senin–Sabtu, enum schedule_type, dan batas durasi editor cocok secara statis dengan backend. Penafsiran kalender adalah asumsi frontend, bukan bukti eksekusi backend. Tidak perlu membangun ulang kemampuan frontend yang sudah tersedia; keputusan bisnis yang berbeda nantinya mungkin memerlukan penyelarasan tampilan dan kontrak.

### Keputusan bisnis yang masih menunggu pengelola

| Pertanyaan | Opsi | Dampak bila dipilih, bukan kemampuan yang sudah diimplementasikan |
| --- | --- | --- |
| Apa arti exception_date? | Tanggal eksekusi tunggal | Asumsi frontend day null + tanggal dapat dipertahankan; backend perlu aturan kombinasi dan executor jika eksekusi diminta. |
| Apa arti exception_date? | Tanggal pengecualian | Frontend harus menampilkan tanggal sebagai pembatalan/pengecualian dari jadwal dasar, bukan kejadian tunggal; backend perlu aturan penerapan pengecualian. |
| Apa arti exception_date? | Override | Perlu definisi jadwal dasar, prioritas, dan bagian yang diganti pada frontend/backend. |
| Bagaimana jika keduanya terisi? | Ditolak, salah satu diprioritaskan, atau kombinasi bermakna | Pilihan menentukan validasi backend dan cara kalender menginterpretasikan record; saat ini tidak ada keputusan yang ditegakkan. |
| Bagaimana jika keduanya kosong? | Diterima tanpa posisi kalender, diperlakukan sebagai draft, atau ditolak | Backend saat ini menerima dan frontend menyembunyikan dari kalender; status draft bukan perilaku khusus yang telah dibuat. |
| Apa cakupan fitur bel? | Pengelolaan data saja atau juga eksekusi otomatis | Cakupan otomatis memerlukan penanggung jawab yang jelas: proses server, perangkat bel, atau integrasi eksternal. Komponen, timezone eksekusi, dan kebijakan konflik perlu disepakati sebelum implementasi. |

Dokumen ini tidak memilih opsi, mengubah validasi, atau menambahkan scheduler. Keputusan tersebut diperlukan sebelum asumsi kalender dapat disebut kontrak bisnis yang disepakati.

Contoh statis POST /api/school-bells dengan body JSON berikut menghasilkan 201 One<SchoolBell> bila valid dan diizinkan:

```json
{"name":"Bel Masuk","day":"Senin","time":"07:00","duration_seconds":10,"schedule_type":"Masuk","exception_date":null,"is_active":true}
```

Contoh statis respons daftar GET /api/school-bells?is_active=1, HTTP 200:

```json
{
  "message": "Daftar bel sekolah berhasil diambil",
  "data": [
    {
      "id": 7,
      "name": "Bel Masuk",
      "day": "senin",
      "time": "07:00",
      "duration_seconds": 10,
      "schedule_type": "masuk",
      "exception_date": null,
      "is_active": true,
      "created_at": "2026-12-09T03:00:00.000000Z",
      "updated_at": "2026-12-09T03:00:00.000000Z"
    }
  ]
}
```

Contoh statis penolakan body day Minggu, HTTP 422:

```json
{"message":"Validation failed","errors":{"day":["Hari harus senin sampai sabtu."]}}
```

Contoh statis test bel nonaktif, HTTP 422:

```json
{"message":"Bel sekolah sedang nonaktif.","data":null}
```

## Konfigurasi koneksi Flutter dan server pengembangan

Contoh berikut adalah konfigurasi **frontend**, bukan variabel baru yang dibaca backend. API_BASE_URL selalu origin tanpa /api karena repository frontend sudah menggunakan path /api/.... HTTP/HTTPS, host, dan port aktual harus diberikan pengelola. Jangan menyalin kredensial atau token nyata ke dokumentasi/repository.

```dotenv
# Contoh untuk Flutter Windows/Web pada PC yang sama dengan server development
API_BASE_URL=http://127.0.0.1:8000
API_TOKEN=<TOKEN_PENGEMBANGAN_DARI_DATA_TOKEN_LOGIN>
```

| Target | Contoh origin | Catatan |
| --- | --- | --- |
| Flutter Windows native, server pada PC yang sama | http://127.0.0.1:8000 | Client native tidak tunduk pada CORS browser; tetap memerlukan server, port, routing/firewall, dan sertifikat yang sesuai. |
| Flutter Web pada PC yang sama | http://127.0.0.1:8000 | Origin frontend, termasuk port, berbeda dari origin API jika port berbeda; periksa preflight CORS dan HTTP/HTTPS. |
| Android Emulator standar pada PC pengembangan | http://10.0.2.2:8000 | 10.0.2.2 adalah alias loopback host; localhost/127.0.0.1 dalam emulator menunjuk emulator sendiri. |
| Perangkat atau PC lain | Origin HTTP/HTTPS server yang dapat dijangkau perangkat | Bukan localhost perangkat client. Binding, DNS, firewall, dan izin jaringan perlu dikonfirmasi. |

Contoh emulator perlu mengganti API_BASE_URL menjadi origin 10.0.2.2 di atas, tanpa menambahkan /api. Nama virtual host EnvKit seperti nama-proyek.test yang dikenal Windows belum tentu dapat di-resolve emulator atau memilih situs yang sama ketika diakses lewat IP. Konfirmasi hostname, port, pemetaan virtual host, dan folder project yang benar-benar dilayani EnvKit. APP_URL mengatur URL aplikasi untuk pembentukan URL tertentu; mengubahnya tidak otomatis mengubah binding/port web server. Tailscale untuk koneksi database tidak otomatis menentukan origin HTTP API.

Android memerlukan izin INTERNET pada manifest. HTTP pengembangan dapat memerlukan kebijakan cleartext sesuai target Android; pengecualian debug dan trust sertifikat harus diperiksa pada frontend, bukan diasumsikan tersedia. Untuk deployment gunakan HTTPS dengan sertifikat yang dipercaya. Flutter Web HTTPS yang mengakses API HTTP non-loopback dapat terhalang mixed content. Dokumen ini tidak mengubah manifest, sertifikat, atau konfigurasi frontend.

### CORS yang terverifikasi pada konfigurasi sumber

Project tidak mempunyai config/cors.php khusus, tetapi framework yang terpasang menyediakan konfigurasi dasar yang digabungkan oleh Laravel: paths api/* dan sanctum/csrf-cookie, allowed_methods/origins/headers semua, supports_credentials false, exposed_headers kosong. Middleware HandleCors termasuk middleware global. Sumber: vendor/laravel/framework/config/cors.php dan Foundation/Configuration/Middleware.php. Konfigurasi efektif pada server/proxy yang berjalan belum diuji.

Request lintas origin dengan Authorization memerlukan preflight. Server/proxy harus meneruskan OPTIONS dan mengizinkan method/header yang diminta. Alur Bearer tidak memerlukan cookie credential mode; SANCTUM_STATEFUL_DOMAINS sendiri bukan pengganti token atau konfigurasi CORS. Jangan menyimpulkan bahwa CORS tidak ada hanya karena file konfigurasi aplikasi belum dipublikasikan. Exposed headers kosong berarti JavaScript tidak otomatis dapat membaca Content-Disposition unduhan template. Nama fallback template dapat digunakan tanpa perubahan kontrak.

### Yang perlu dikonfirmasi pada server berjalan

| Hal | Status |
| --- | --- |
| EnvKit dan Tailscale | Pengguna menyatakan aktif; bukan bukti bahwa frontend menunjuk folder backend dan origin yang sama dengan kode ini. |
| Login Postman | Screenshot dari pengguna menunjukkan HTTP 200 dan role admin. Kredensial/token tidak disalin; endpoint lain belum diverifikasi dari bukti ini. |
| API_KEY gateway/proxy | Belum diketahui; perlu kontrak header, cakupan endpoint, dan hubungan dengan Bearer. |
| HTTPS, DNS/virtual host, sertifikat | Belum diuji pada Web, Windows, atau emulator. |
| Batas upload PHP/web server/proxy | Belum diperiksa; tidak otomatis sama dengan batas aplikasi 10 MiB. |
| Penerusan Authorization, OPTIONS, CORS | Konfigurasi sumber tersedia; hasil deployment perlu pemeriksaan runtime terpisah. |
| Database dan migrasi server | Tidak diakses atau dijalankan pada pekerjaan dokumentasi ini. |

Rujukan platform untuk tindak lanjut: [Flutter networking](https://docs.flutter.dev/data-and-backend/networking), [alamat jaringan Android Emulator](https://developer.android.com/studio/run/emulator-networking-address), [Android network security](https://developer.android.com/privacy-and-security/security-config), [CORS](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/CORS), dan [mixed content](https://developer.mozilla.org/en-US/docs/Web/Security/Defenses/Mixed_content). Rujukan ini menjelaskan perilaku platform, bukan hasil uji server Teras Admin.

## Tindak lanjut integrasi frontend

| Bagian | Yang sudah diketahui | Tindak lanjut |
| --- | --- | --- |
| Import | XLSX, bytes multipart file, penghitung, dan tampilan error baris sudah tersedia menurut pengguna | Tambahkan Bearer pada alur StudentImportRepository yang membuat Dio sendiri; pertahankan pembatasan role backend. |
| Bel | CRUD, parser data, enum editor, dan durasi sesuai secara statis | Pisahkan asumsi kalender dari scheduler; selaraskan setelah pengelola memutuskan semantik tanggal. |
| Base URL | Repository sudah memakai path /api/... | Gunakan origin tanpa suffix /api; pilih hostname yang sesuai target platform. |
| Parser respons | Bentuk berbeda antar-operasi | Gunakan schema tabel, tangani null/key tidak hadir, ID numerik, error tanpa data/errors, serta unduhan bytes. |
| Catatan | Masalah employee_id null belum diperbaiki | Jangan kirim employee_id; perbaikan server dan pengujiannya memerlukan pekerjaan terpisah. |
| openapi.yaml frontend | File ada dan dirujuk sebagian kode menurut pengguna | Belum dibandingkan; perlu akses/izin terpisah untuk menyelaraskan dokumen, kode client, dan batasan aktual. |
| Modul lain | Sebagian mungkin baru halaman/model | Jangan menyatakan terintegrasi sebelum alur client dan hasil request diverifikasi. |

Dokumentasi tidak menganggap kemampuan upload/ringkasan frontend belum dibuat, tidak mengakses frontend, dan tidak menyamakan tersedianya halaman/model dengan integrasi endpoint yang telah diuji.

## Database dan pengujian — task-01 dan task-14

Migrasi domain menyediakan tabel siswa, tahun ajaran, pegawai, rombel, keanggotaan, catatan, bel, promotion, dan promotion item. Kolom ID relasi domain tidak menggunakan foreign key database. Validasi aplikasi dan transaksi menjaga aturan pada endpoint yang bersangkutan; penghapusan parent tidak melakukan cascade otomatis.

Feature test berada di `tests/Feature`. Jalankan dari root backend:

```powershell
php vendor/bin/pest --compact
```

`phpunit.xml` memaksa `APP_ENV=testing`, SQLite `:memory:`, cache/session array, dan queue sync. `tests/TestCase.php` menolak konfigurasi database di luar SQLite memory sebelum trait refresh database berjalan. Test tidak memakai database bersama. Ekstensi `pdo_sqlite` diperlukan.

File test yang tersedia mencakup migrasi dari kosong, autentikasi/role, CRUD, validasi, XLSX, relasi, transaksi kenaikan dan undo. Perintah pengujian di atas adalah referensi untuk pekerjaan terpisah; **tidak dijalankan dalam perapian dokumentasi ini** dan bukan bukti runtime terbaru. Penguncian transaksi MariaDB di bawah permintaan paralel tidak dibuktikan oleh suite SQLite tersebut.

Route pendukung di luar prefix API bisnis adalah GET / untuk halaman welcome dan GET /up untuk health dari konfigurasi aplikasi. Paket Sanctum juga mendaftarkan GET /sanctum/csrf-cookie dengan respons 204 pada konfigurasi sumber; endpoint ini bukan login dan tidak diperlukan untuk mendapatkan token personal melalui POST /api/login. Jangan menambahkan prefix /api pada route pendukung tersebut atau menganggapnya sebagai fitur bisnis baru.
