# Backend Administrasi Sekolah

Backend ini adalah aplikasi Laravel untuk menyediakan API administrasi sekolah. API mencakup pengelolaan siswa, tahun ajaran, rombongan belajar (rombel), relasi dan status siswa, data guru/pegawai, kenaikan kelas, catatan harian, dan bel sekolah. Fitur pendukungnya meliputi impor data siswa dari Excel dan template impor.

Endpoint API berada di prefix `/api` dan didefinisikan di `routes/api.php`. Autentikasi endpoint pengguna menggunakan Laravel Sanctum.

## Persyaratan

- PHP 8.3 atau lebih baru beserta ekstensi PHP yang dibutuhkan Laravel.
- Composer.
- Node.js 24.12 atau lebih baru dan npm.
- Git.

Konfigurasi bawaan memakai SQLite. MySQL atau MariaDB juga dapat digunakan dengan mengubah konfigurasi database di `.env`.

## Instalasi dan Menjalankan Aplikasi

Jalankan perintah berikut dari direktori proyek di PowerShell:

```powershell
composer run setup
```

Script `setup` akan memasang dependency PHP dan JavaScript, membuat `.env` dari `.env.example` jika belum ada, membuat `APP_KEY`, menjalankan migrasi database, dan membangun aset frontend. Dengan konfigurasi bawaan, database SQLite berada di `database/database.sqlite`.

Setelah setup selesai, jalankan server Laravel:

```powershell
php artisan serve
```

Buka `http://127.0.0.1:8000`. Endpoint API tersedia pada alamat yang sama dengan prefix `/api`, misalnya `http://127.0.0.1:8000/api/students`.

Untuk pengembangan aset frontend dengan hot reload, jalankan perintah berikut di terminal terpisah:

```powershell
npm run dev
```

Jika menggunakan MySQL atau MariaDB, buat database terlebih dahulu, atur `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`, lalu jalankan:

```powershell
php artisan migrate
```

Jangan membagikan atau meng-commit `.env` maupun credential database.

## Menjalankan Pengujian

```powershell
php artisan test
```

## Daftar Task dan Kontributor

Checklist di bawah mengikuti urutan task. Kotak yang belum dicentang menunjukkan status penyelesaian belum dicatat di README.

- [ ] **task-01-foundation-database** — Perbaikan Foundation Database — M Ferdli
- [ ] **task-02-auth-response** — Autentikasi, Response, dan Middleware — Muhammad Alyan
- [ ] **task-03-academic-year** — CRUD Tahun Ajaran — Muh Tegar R
- [ ] **task-04-student-crud** — CRUD Data Siswa — Ahmad Farrel
- [ ] **task-05-student-excel-import** — Import Excel Siswa — Muhammad Ilham R
- [ ] **task-06-excel-template** — Template Import Excel — Azzahra Nabila
- [ ] **task-07-section-crud** — CRUD Rombel — Mutiara Mawar
- [ ] **task-08-student-section** — Hubungan Siswa dan Rombel — Vidya Sulton
- [ ] **task-09-employee-crud** — CRUD Data Guru — Haydar Yahya
- [ ] **task-10-promotion-status** — Kenaikan dan Status Siswa — Ardia Rahma
- [ ] **task-11-promotion-execution** — Eksekusi dan Pembatalan Kenaikan Kelas — Annisa Salsa
- [ ] **task-12-daily-notes** — Catatan Harian — Ardika Ikbar
- [ ] **task-13-school-bell** — Bel Sekolah — Faidlur Rizqi
- [ ] **task-14-testing-integration** — Pengujian dan Integrasi API — Hafidz Ubaidillah


---

## API Documentation for Frontend - Wann

This section documents the API implemented in this backend. The original README content above is retained. Field names, enum values, and actual response messages remain unchanged.

Sources: [routes](routes/api.php), [controllers](app/Http/Controllers), [models](app/Models), [response helpers](app/Http/Concerns/ApiResponse.php), [bootstrap](bootstrap/app.php), and [configuration](config). The existing [API_DOCUMENTATION.md](API_DOCUMENTATION.md) remains available in Indonesian. [BACKEND_LARAVEL_API.md](BACKEND_LARAVEL_API.md) contains historical analysis.

**Verification scope:** contracts and examples are derived from source code. Example IDs and credentials are fictitious. This documentation update did not run API requests, tests, migrations, or seeders. Deployment settings and complete frontend integration require separate runtime verification.

### Contents

- [Connection and requests](#connection-and-requests)
- [Authentication and permissions](#authentication-and-permissions)
- [Responses and errors](#responses-and-errors)
- [Dates and serialization](#dates-and-serialization)
- [Academic years](#academic-years)
- [Students](#students)
- [Student Excel import](#student-excel-import)
- [Excel import template](#excel-import-template)
- [Class groups](#class-groups)
- [Student memberships](#student-memberships)
- [Employees](#employees)
- [Student progression](#student-progression)
- [Daily notes](#daily-notes)
- [School bells](#school-bells)
- [Flutter integration](#flutter-integration)
- [Limitations and verification](#limitations-and-verification)

### Connection and requests

Every business endpoint below includes the full `/api` prefix. When the frontend uses `/api/...` paths, set `API_BASE_URL` to the server **origin without an /api suffix or a trailing slash**.

For example, origin `http://127.0.0.1:8000` plus path `/api/students` produces `http://127.0.0.1:8000/api/students`. This address is a local-development example, not a verified deployment URL.

Protected JSON requests use:

~~~http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <TOKEN_FROM_LOGIN>
~~~

Login does not require a token. Bodyless GET and DELETE requests do not require Content-Type. Always send Accept to request JSON errors consistently. Excel uploads use multipart/form-data with a `file` field; let the HTTP client generate its boundary. Successful template downloads are XLSX bytes; access failures remain JSON.

Put list filters in the query string, not a GET body. Path parameters are record IDs, not names or NIS values. In particular, `{student_section}` identifies a membership row, not a student. Replace example IDs with available records.

PUT/PATCH accept partial changes on ordinary CRUD endpoints. Omitted fields generally retain their values; explicit null clears nullable fields. Progression draft replacement and the daily-note author issue are exceptions documented below. Laravel trims strings and converts empty strings to null. Do not assume unrecognized fields or query parameters have any effect.

### Authentication and permissions

Sources: [AuthController.php](app/Http/Controllers/AuthController.php), [EnsureUserHasRole.php](app/Http/Middleware/EnsureUserHasRole.php), and [sanctum.php](config/sanctum.php).

#### Access groups

| Label | Allowed users |
| --- | --- |
| Public | No login |
| Authenticated | Any Sanctum-authenticated user |
| Read | `admin`, `kepala_sekolah`, `guru`, `staff` |
| Manage | `admin`, `kepala_sekolah`, `staff` |
| Leadership | `admin`, `kepala_sekolah` |

These labels describe route middleware, not token scopes. All daily-note operations use Read access, including writes.

| Method | Full path | Access | Request | Success |
| --- | --- | --- | --- | --- |
| POST | `/api/login` | Public | Login body | 200, One&lt;LoginResult&gt; |
| POST | `/api/logout` | Authenticated | No body | 200, Empty |
| GET | `/api/me` | Authenticated | No body/query | 200, One&lt;Profile&gt; |
| GET | `/api/user` | Authenticated | No body/query | 200, UserRaw |

Login requires `email` (valid email string) and `password` (string). Optional `device_name` is a nullable string, maximum 255 characters; the token name defaults to `api-token`.

Example request:

~~~json
{
  "email": "developer@example.com",
  "password": "<DEVELOPMENT_ACCOUNT_PASSWORD>",
  "device_name": "flutter-development"
}
~~~

Example response, HTTP 200:

~~~json
{
  "message": "Login berhasil",
  "data": {
    "token": "<TOKEN_FROM_LOGIN>",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "Example Developer",
      "email": "developer@example.com",
      "role": "admin"
    }
  }
}
~~~

`Profile` contains id integer, name/email strings, and one of the four role values above. `LoginResult` contains token string, token_type "Bearer", and user Profile.

`/api/me` returns Profile under data, with message `Data pengguna berhasil diambil`. `/api/user` returns user attributes directly: id, name, email, role, email_verified_at, created_at, updated_at. Time fields may be null. Password and remember_token are hidden.

Logout revokes the current token, not every token for the account:

~~~json
{"message":"Logout berhasil","data":null}
~~~

There are no registration or refresh-token endpoints in the business routes.

#### Credentials and lifetime

| Name | Meaning |
| --- | --- |
| `APP_KEY` | Laravel encryption key; not an API credential |
| Frontend `API_TOKEN` | Complete data.token from login, used in Authorization: Bearer |
| `API_KEY` / `X-API-Key` | Not required by the application routes/middleware; external gateway requirements remain unconfirmed |
| `POSTMARK_API_KEY`, `RESEND_API_KEY` | Email-service settings, not school API credentials |

Request an existing development account and its role from the maintainer. Seeder factories generate emails, so there is no guaranteed fixed login email/password. Log in, copy the entire token, and check identity using `/api/me`. Do not substitute APP_KEY or an invented API-key header for Bearer authentication.

Sanctum source configuration has `expiration => null`, and login does not set expires_at. Tokens issued by this flow have no configured automatic expiry. Revocation, deletion, or server policy changes can invalidate them. Password-reset expiry is not token lifetime. Effective gateway/server policies still need runtime confirmation.

Login creates a token record. Authenticated requests, including GET requests, can update token last_used_at metadata.

### Responses and errors

Source: [ApiResponse.php](app/Http/Concerns/ApiResponse.php) and [bootstrap/app.php](bootstrap/app.php).

#### Success shapes

The following are documentation labels, not additional Resource classes.

| Label | Required structure |
| --- | --- |
| One&lt;T&gt; | message string, data object/value T |
| Many&lt;T&gt; | message string, data array of T; no meta |
| Page&lt;T&gt; | message string, data array of T, meta PageMeta |
| Empty | message string, data null |
| Message | message string only; no data key |
| UserRaw | User attributes directly |
| XlsxFile | Binary XLSX, not JSON |

PageMeta contains four integer keys: current_page, last_page, per_page, total. There are no links/next_page_url keys.

Example paginated student list with no matches, HTTP 200:

~~~json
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
~~~

Pagination applies to academic years, students, class groups, memberships, both student/group relation lists, employees, and daily notes. Use page/per_page; default size 15, maximum 100. Students explicitly validate page as an integer >= 1 and per_page as an integer from 1 to 100, returning 422 otherwise. Other paginated controllers clamp size to 1–100 and use Laravel's page resolver.

Bells, available homeroom teachers, and progression history return arrays without meta. Class-group deletion returns message only. Templates return bytes.

Creation generally returns 201; reads, updates, deletion, activation, preview, undo, and bell simulation return 200. Login, logout, and import also return 200.

#### Failure shapes

| Status | Meaning | Body |
| --- | --- | --- |
| 401 | Missing/invalid token, or wrong login credentials | message string |
| 403 | Role denied | message string |
| 404 | Missing record/path, including soft-deleted records | Usually message only; bell lookup adds data null |
| 405 | Unsupported HTTP method | Framework/infrastructure response |
| 422 | Invalid input or rejected business operation | Usually message and errors; exceptions below |
| 413 / 5xx | Upload/infrastructure/internal error | Not guaranteed to use the validation shape |

Examples:

~~~json
{"message":"Unauthenticated."}
~~~

~~~json
{"message":"Email atau password salah."}
~~~

~~~json
{"message":"Forbidden. You do not have permission to access this resource."}
~~~

Validation response, HTTP 422:

~~~json
{
  "message": "Validation failed",
  "errors": {
    "nama_lengkap": ["Nama lengkap wajib diisi."]
  }
}
~~~

Errors is a map of field names to string arrays. Keys may be nested, such as items.0.action. Messages vary by rule; use status and keys rather than message-text matching.

Special cases:

| Condition | Response |
| --- | --- |
| General missing resource | `{"message":"Resource not found."}` |
| Manual class-group CRUD lookup | `{"message":"Rombel tidak ditemukan"}` |
| Missing bell | `{"message":"Bel sekolah tidak ditemukan.","data":null}` |
| Duplicate class group, 422 | `{"message":"Rombel pada tahun ajaran dan tingkat kelas tersebut sudah ada."}` |
| Inactive bell test, 422 | `{"message":"Bel sekolah sedang nonaktif.","data":null}` |

Implicitly bound class-group relation routes use the general 404. All protected endpoints can return 401; role-group endpoints can return 403. Individual-record operations can return 404. Writes and business rules can return 422; student/daily-note list query validation can also return 422.

Every operation can encounter infrastructure errors. PHP/proxy upload limits may reject requests before Laravel validates them. Debug exception output can differ. Network/CORS/TLS failures may provide no readable response. Check for the existence of data/errors before accessing them.

### Dates and serialization

| Term | Meaning |
| --- | --- |
| ID | Numeric record identifier; send foreign keys and grade as JSON integers |
| Date | Calendar string YYYY-MM-DD |
| Stamp | UTC ISO 8601 timestamp ending in Z, e.g. 2026-12-09T03:00:00.000000Z |

Primary model IDs are integers. Foreign keys/grade without integer casts can remain numeric strings in immediate write responses; raw-model parsers should accommodate that variation.

Application source timezone is Asia/Jakarta. The running server's effective configuration has not been checked here. Bells have no per-record timezone.

| Field | Input | Output |
| --- | --- | --- |
| Academic-year date_start/date_end | Valid date; prefer YYYY-MM-DD | Date or null |
| Student/parent/guardian birth dates | CRUD YYYY-MM-DD; import valid dates or supported Excel serial dates | Stamp or null |
| Employee tanggal_lahir at employee endpoints | Valid date; prefer YYYY-MM-DD | Date or null |
| Employee tmt_jabatan | YYYY-MM-DD | Database date string or null |
| Daily-note date | YYYY-MM-DD | Stamp |
| Bell time | HH:mm, e.g. 07:00 | HH:mm, local time without offset |
| Bell exception_date | Valid date; prefer YYYY-MM-DD | Date or null |
| created_at/updated_at/deleted_at, processed_at/undone_at, played_at | Backend-managed | Stamp or null when included |

A Jakarta date of 2026-12-09 at midnight can serialize as 2026-12-08T17:00:00.000000Z. Taking the first ten characters loses the intended local date. Distinguish calendar dates, local clock times, and absolute timestamps in Flutter.

Raw employee relations in notes/groups/progression can serialize birth dates as Stamp, unlike Date at employee endpoints.

Create responses from models without refresh may omit unsupplied nullable/default columns. Later detail reads can include those keys. Missing keys and explicit null are different. Soft deletion hides records without removing their rows; dependent relations may subsequently become null.

### Academic years

Source: [AcademicYearController.php](app/Http/Controllers/AcademicYearController.php).

| Method | Full path | Access | Behavior | Success |
| --- | --- | --- | --- | --- |
| GET | `/api/academic-years` | Read | Paginated list | 200 Page&lt;AcademicYear&gt; |
| POST | `/api/academic-years` | Manage | Create | 201 One&lt;AcademicYear&gt; |
| GET | `/api/academic-years/{academic_year}` | Read | Detail | 200 One&lt;AcademicYear&gt; |
| PUT, PATCH | `/api/academic-years/{academic_year}` | Manage | Partial update | 200 One&lt;AcademicYear&gt; |
| DELETE | `/api/academic-years/{academic_year}` | Manage | Soft delete | 200 Empty |
| POST | `/api/academic-years/{academic_year}/activate` | Manage | Activate; no body | 200 One&lt;AcademicYear&gt; |

| Body field | Rules |
| --- | --- |
| name | Required on create; non-empty string when updated; maximum 255; unique among non-deleted years |
| date_start, date_end | Optional/nullable valid dates; end must not precede start when both exist |
| is_active | Optional boolean; default false |

PUT/PATCH are partial. Date checks combine incoming and retained values; explicit null clears a date. Activating via create/update/activate deactivates other years. Deletion neither activates a replacement nor cascades to related rows.

Example create body:

~~~json
{"name":"2027/2028","date_start":"2027-07-01","date_end":"2028-06-30","is_active":true}
~~~

List queries: search (partial name), is_active (boolean; use 1/0), sort, direction, page, per_page. Sort fields: id, name, date_start, date_end, is_active, created_at. Unknown sort falls back to name. Default order is name descending. Case-insensitive asc selects ascending; other direction values select descending. Unrecognized boolean query values can become false. There is no date-range filter.

AcademicYear schema: id integer; name string; date_start/date_end Date or null; is_active boolean; created_at/updated_at Stamp or null; deleted_at Stamp or null on full records. Write/activation responses refresh the model.

### Students

Sources: [StudentsController.php](app/Http/Controllers/StudentsController.php), [Student.php](app/Models/Student.php).

| Method | Full path | Access | Behavior | Success |
| --- | --- | --- | --- | --- |
| GET | `/api/students` | Read | Paginated list | 200 Page&lt;Student&gt; |
| POST | `/api/students` | Manage | Create | 201 One&lt;Student&gt; |
| GET | `/api/students/{student}` | Read | Detail | 200 One&lt;Student&gt; |
| PUT, PATCH | `/api/students/{student}` | Manage | Partial update | 200 One&lt;Student&gt; |
| DELETE | `/api/students/{student}` | Leadership | Soft delete | 200 Empty |

#### Student fields

Only nama_lengkap is required on create and cannot be empty when updated. All other fields are optional/nullable. Text fields have a maximum of 255 characters.

| Group | Accepted fields |
| --- | --- |
| Identity | nama_lengkap, nis, asal_sekolah, nisn, nik, jenis_kelamin, tempat_lahir, tanggal_lahir, kk, alamat, telepon |
| Father | ayah_nama, ayah_nik, ayah_pendidikan, ayah_pekerjaan, ayah_tempat_lahir, ayah_tanggal_lahir, ayah_penghasilan, ayah_telepon |
| Mother | ibu_nama, ibu_nik, ibu_pendidikan, ibu_pekerjaan, ibu_tempat_lahir, ibu_tanggal_lahir, ibu_penghasilan, ibu_telepon |
| Guardian | wali_nama, wali_nik, wali_pendidikan, wali_pekerjaan, wali_tempat_lahir, wali_tanggal_lahir, wali_penghasilan, wali_telepon |

Identity terms: full name, school student number (NIS), previous school, national student number (NISN), identity number (NIK), gender, birthplace, birth date, family-card number (KK), address, phone. Family suffixes mean name, identity number, education, occupation, birthplace, birth date, income, and phone.

- Four birth-date fields accept YYYY-MM-DD.
- Gender enum: `Laki-laki`, `Perempuan`, `Transgender`; case-sensitive.
- NIS/NISN must each be unique, including against soft-deleted students. Updates may retain their own number.
- Identity numbers, phone numbers, and income are strings. Preserve leading zeros.
- The controller assigns no default gender or previous school.

Example POST body:

~~~json
{
  "nama_lengkap": "Example Student",
  "nis": "EXAMPLE-0001",
  "nisn": "0000000001",
  "jenis_kelamin": "Laki-laki",
  "tanggal_lahir": "2019-05-12",
  "asal_sekolah": "PAUD",
  "alamat": "Example address"
}
~~~

Example PATCH body:

~~~json
{"alamat":"Updated example address"}
~~~

Example successful deletion:

~~~json
{"message":"data siswa berhasil dihapus","data":null}
~~~

#### Student list queries

| Query | Type/rules and effect |
| --- | --- |
| search | Nullable string, max 255; partial name/NIS/NISN match |
| jenis_kelamin | Nullable string; same enum as writes |
| asal_sekolah | Nullable string, max 255; equality |
| section_id | Nullable integer >= 1; membership filter |
| status | Nullable string, max 255; membership equality, not enum-validated here |
| sort | id, nama_lengkap, nis, nisn, jenis_kelamin, asal_sekolah, tanggal_lahir, created_at |
| direction | asc or desc |
| page | Integer >= 1 |
| per_page | Integer 1–100; default 15 |

Default order: nama_lengkap ascending, then ID in the same direction. Invalid sort/direction/page-size values return 422. When section_id and status are combined, both must match the same membership row.

Example: `/api/students?search=EXAMPLE&per_page=2&sort=id&direction=desc`.

Student schema: the 35 fields above, id integer, created_at/updated_at Stamp or null, and deleted_at Stamp or null when loaded. Name is string; dates are Stamp or null; remaining identity/family fields are string or null. Membership status and section_id are not student attributes. Create can omit unsupplied nullable keys.

Deletion does not remove related memberships, notes, or progression history. No restore or deleted-student search endpoint is exposed.

### Student Excel import

Sources: [StudentsController.php](app/Http/Controllers/StudentsController.php), [StudentsImport.php](app/Imports/StudentsImport.php), [StudentSheetImport.php](app/Imports/StudentSheetImport.php).

| Method | Full path | Access | Request | Success |
| --- | --- | --- | --- | --- |
| POST | `/api/students/import` | Manage | Required multipart file field | 200 One&lt;ImportSummary&gt; |

#### File and workbook contract

- XLSX only: file/MIME/extension checks apply. Renaming CSV/XLS or changing Content-Type does not make it valid.
- Application size limit: **10,240 KiB = 10 MiB = 10,485,760 bytes**. PHP/proxy limits can be lower.
- Exactly one non-deleted academic year must be active.
- Each sheet name must match the supported list under [Excel import template](#excel-import-template), including spelling and spacing.
- A subset of supported sheets is allowed. One unknown sheet rejects the workbook before student writes.
- Sheet names determine grade and class-group name in the active year. Missing groups are created.
- Row 1 holds the 35 student headings above; data begins at row 2. Use snake_case keys and the generated template. Heading formatter uses slug formatting.
- Unknown/duplicate headings are not guaranteed to produce a dedicated schema error.
- Only nama_lengkap is required per non-empty row. Text max length is 255; gender uses its enum.
- Text is trimmed. L/P normalize to Laki-laki/Perempuan. Transgender is accepted.
- Birth dates may be empty. Supported Excel numeric dates are converted; textual dates use a valid-date rule rather than CRUD's strict date_format rule. Prefer YYYY-MM-DD.
- Store identity columns as text. The server cannot recover leading zeros already lost in the file.

#### Results and transaction behavior

Rows are validated before duplication checks. An invalid duplicate row can count as failed.

A valid row is skipped when its NIS or NISN already exists, including on soft-deleted records. There is no upsert/update of existing students. Upload duplicates are checked against earlier successful writes. Processing follows the importer's sheet order, not a promised tab-order priority.

| Result field | Meaning |
| --- | --- |
| imported | Non-negative integer; new students written with memberships |
| skipped | Non-negative integer; valid duplicate rows skipped |
| failed | Non-negative integer; invalid rows, not number of messages |
| errors | Array of sheet string, row integer, reason string |

Row numbers are physical Excel rows, starting at 2 for data. Multiple errors on one row are combined into reason. Duplicate reasons can appear in errors even if failed is zero. Blank rows/header-only sheets do not increment skipped.

**Partial success is supported.** Valid rows are saved, duplicates skipped, and invalid rows reported. HTTP 200 means the process finished, not that every row succeeded.

The configured database transaction wraps multi-sheet import. An unhandled write exception can roll back domain writes; intentionally skipped validation failures do not. A connection failure alone cannot establish whether data was saved. There is no dry-run, job/progress endpoint, or import process ID.

Example response:

~~~json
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
~~~

File validation failures return 422 errors.file; an invalid active-year count uses errors.academic_year. Unknown sheets use errors.file. Caught reader errors report an unreadable file; other exceptions are not guaranteed to return 422.

Request configuration:

~~~text
POST <BASE_URL>/api/students/import
Accept: application/json
Authorization: Bearer <TOKEN_FROM_LOGIN>

Body: multipart/form-data
file: <bytes of students.xlsx with filename students.xlsx>
~~~

According to the user's frontend inspection, XLSX selection, bytes upload, counters, and row-error display already exist. The separate StudentImportRepository Dio client was reported to omit Bearer authentication. Add authentication to that client rather than relaxing backend permissions. This frontend state was not independently re-tested here.

### Excel import template

Source: [StudentsImportTemplateController.php](app/Http/Controllers/StudentsImportTemplateController.php).

| Method | Full path | Access | Request | Success |
| --- | --- | --- | --- | --- |
| GET | `/api/students/import/template` | Read | No body/query | 200 XlsxFile |

Successful payload: XLSX bytes. Content-Type: `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`. Content-Disposition is an attachment named `template-import-siswa.xlsx`.

The workbook has 35 student headings, no student data, text-formatted columns, bold headers, and a frozen header row. Supported sheet names:

~~~text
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
~~~

Save the response as a file, populate the needed sheets, then upload it. Do not parse successful downloads as JSON; 401/403 access errors remain JSON. Source CORS settings do not expose Content-Disposition to browser JavaScript; Flutter Web can use the known filename as fallback.



### Class groups

Source: [SectionController.php](app/Http/Controllers/SectionController.php). A class group is called a rombel in the application.

| Method | Full path | Access | Behavior | Success |
| --- | --- | --- | --- | --- |
| GET | `/api/sections` | Read | Paginated list | 200 Page&lt;Section&gt; |
| POST | `/api/sections` | Manage | Create | 201 One&lt;Section&gt; |
| GET | `/api/sections/{section}` | Read | Detail | 200 One&lt;Section&gt; |
| PUT, PATCH | `/api/sections/{section}` | Manage | Partial update | 200 One&lt;Section&gt; |
| DELETE | `/api/sections/{section}` | Manage | Permanent delete | 200 Message |

| Body field | Rules |
| --- | --- |
| academic_year_id | Required on create; integer; existing non-deleted year |
| grade | Required on create; integer 1–6 |
| name | Required on create; non-empty string, max 255 |
| wali_kelas_id | Optional/nullable; integer; existing non-deleted employee |

The combination of academic year, grade, and group name must be unique. Updates accept the same fields partially.

Example create body:

~~~json
{"academic_year_id":1,"grade":1,"name":"Al Fajr","wali_kelas_id":2}
~~~

List queries: academic_year_id, grade (equality), search (partial name), page, per_page. Fixed order: grade, then name. No custom sort/direction. List ID/grade filters do not apply the write endpoint's exists/range validation; unmatched values can produce an empty array.

Class-group CRUD loads academic_year and wali_kelas. Wali-kelas write validation only requires an available employee; it does not enforce teacher category, active status, or unique assignment across groups. The available-teacher endpoint helps client selection but does not impose extra write restrictions.

DELETE physically removes the group and returns message only, without data. This controller does not cascade membership deletion.

SectionRaw schema: id integer; academic_year_id ID; grade integer or numeric string; name string; wali_kelas_id ID or null; created_at/updated_at Stamp or null. An omitted wali_kelas_id may be absent on create. Section adds academic_year AcademicYear or null, and wali_kelas EmployeeRaw or null.

### Student memberships

Sources: [StudentSectionController.php](app/Http/Controllers/StudentSectionController.php), relation methods in [StudentsController.php](app/Http/Controllers/StudentsController.php) and [SectionController.php](app/Http/Controllers/SectionController.php), and [StudentSection.php](app/Models/StudentSection.php).

| Method | Full path | Access | Request/behavior | Success |
| --- | --- | --- | --- | --- |
| GET | `/api/student-sections` | Read | Paginated list | 200 Page&lt;Enrollment&gt; |
| POST | `/api/student-sections` | Manage | student_id, section_id; optional status | 201 One&lt;Enrollment&gt; |
| GET | `/api/student-sections/{student_section}` | Read | Membership detail | 200 One&lt;Enrollment&gt; |
| PUT, PATCH | `/api/student-sections/{student_section}` | Manage | Partial membership update | 200 One&lt;Enrollment&gt; |
| DELETE | `/api/student-sections/{student_section}` | Manage | Delete selected membership row | 200 Empty |
| PATCH | `/api/student-sections/{student_section}/status` | Manage | Required status | 200 One&lt;Enrollment&gt; |
| GET | `/api/students/{student}/sections` | Read | Membership history; page/per_page | 200 Page&lt;Enrollment&gt; |
| POST | `/api/students/{student}/sections` | Manage | Required section_id; optional status | 201 One&lt;Enrollment&gt; |
| GET | `/api/sections/{section}/students` | Read | Group members; status/page/per_page | 200 Page&lt;StudentWithPivot&gt; |
| POST | `/api/sections/{section}/students` | Manage | Required student_ids array; optional status | 201 Many&lt;Enrollment&gt; |
| DELETE | `/api/sections/{section}/students/{student}` | Manage | Delete selected group's membership for this student | 200 Empty |

Accepted membership statuses:

~~~text
aktif
lulus
tinggal kelas
mutasi keluar
mutasi masuk
drop out
naik kelas
~~~

Create/attach defaults to aktif. Supply integer IDs for available students/groups; the group's academic year must also be available. A student/group pair must not already exist, even if its previous status is inactive. A student can have only one active membership in a given academic year; separate years may have separate rows. Supplied write status cannot be null/empty.

Example POST /api/student-sections body:

~~~json
{"student_id":1,"section_id":2,"status":"aktif"}
~~~

Example POST /api/students/1/sections body:

~~~json
{"section_id":2,"status":"aktif"}
~~~

Example POST /api/sections/2/students body:

~~~json
{"student_ids":[1,3],"status":"aktif"}
~~~

Bulk attachment uses one transaction: a failure for one student cancels the entire attachment request.

General list filters: student_id, section_id, academic_year_id, status, page, per_page. Academic year is resolved through the section. Status filters are equality filters, not write-enum validation. General list/student-history order is membership ID ascending; group-member order is student ID ascending. There is no additional search/sort/direction behavior.

Deletion physically removes only the selected membership. Other history rows remain. Removing a student from a group without that membership returns 404 rather than selecting a row from another group.

#### Membership response schemas

Enrollment fields: id integer; student_id ID; section_id ID or null in historical data; status string or null in historical data; created_at/updated_at Stamp or null. Historical nulls do not permit null values on new writes.

| Response | Loaded relations |
| --- | --- |
| General membership list/detail/create/update/status | student Student or null; section SectionRaw or null with academic_year AcademicYear or null |
| POST student sections / POST group students | Same relations; bulk attach returns an array |
| GET student sections | section.academic_year; no loaded student relation |
| GET group students | StudentWithPivot rather than Enrollment |

StudentWithPivot is Student plus pivot containing student_id, section_id, status, created_at, updated_at. Pivot does not promise the membership row's primary ID. Use /api/student-sections when that ID is required. Relations may be null when parents have been removed.

### Employees

Source: [EmployeeController.php](app/Http/Controllers/EmployeeController.php).

| Method | Full path | Access | Behavior | Success |
| --- | --- | --- | --- | --- |
| GET | `/api/employees` | Read | Paginated list | 200 Page&lt;Employee&gt; |
| POST | `/api/employees` | Manage | Create | 201 One&lt;Employee&gt; |
| GET | `/api/employees/{employee}` | Read | Detail | 200 One&lt;Employee&gt; |
| PUT, PATCH | `/api/employees/{employee}` | Manage | Partial update | 200 One&lt;Employee&gt; |
| DELETE | `/api/employees/{employee}` | Manage | Soft delete | 200 Empty |
| GET | `/api/employees/available-for-homeroom` | Read | Available homeroom teachers | 200 Many&lt;Employee&gt; |

#### Employee fields

| Field | Rules |
| --- | --- |
| nama_lengkap | Required on create; non-empty string when updated; max 255 |
| user_id | Optional/nullable; integer; existing account; unique among non-deleted employees |
| title_depan, title_belakang, nik, nip, nuptk, niy, pendidikan_terakhir | Optional/nullable strings, max 50 |
| category | Optional/nullable; guru, tendik, non-satmikal |
| jenis_kelamin | Optional/nullable; Laki-laki or Perempuan |
| tempat_lahir, alamat | Optional/nullable strings, max 255 |
| tanggal_lahir | Optional/nullable valid date |
| tmt_jabatan | Optional/nullable YYYY-MM-DD |
| telepon | Optional/nullable string, max 30 |
| jabatan | Optional/nullable string, max 100 |
| is_active | Optional boolean; default true |

Employee gender validation differs from student validation: Transgender is not accepted here. Identity numbers remain strings.

Example create body:

~~~json
{"nama_lengkap":"Example Teacher","category":"guru","user_id":2,"tmt_jabatan":"2026-07-01","is_active":true}
~~~

#### Employee queries

List search matches partial nama_lengkap, nik, nip, nuptk, niy, or jabatan. Equality filters: category and jenis_kelamin. Boolean filters: is_active and has_user. Use 1/0; unrecognized boolean values are ignored here, unlike bells/academic years where they can become false.

Sort fields: id, nama_lengkap, category, nip, jabatan, is_active, created_at. Default/unknown sort: nama_lengkap. Case-insensitive desc selects descending; other direction values become ascending. page/per_page apply. Category/gender queries are not enum-validated; unmatched values can return an empty list.

Available-for-homeroom queries:

| Query | Behavior |
| --- | --- |
| academic_year_id | Select year; defaults to an active year when available |
| exclude_section_id | Ignore that group's existing assignment |
| search | Teacher search |

This endpoint returns active guru-category employees not already assigned as homeroom teachers in the selected year, without pagination. If no year is supplied and no active year exists, year-specific assignment exclusion is not applied. Query IDs are not exists-validated here; the controller does not check that exclude_section_id belongs to the selected year.

#### Employee response schema

The Employee formatter always constructs: id integer; user_id ID or null; nama_lengkap string; title_depan/title_belakang/nik/nip/nuptk/niy/tempat_lahir/alamat/telepon/pendidikan_terakhir/jabatan strings or null; category enum or null; jenis_kelamin enum or null; tanggal_lahir Date or null; tmt_jabatan database date string or null; is_active JSON boolean; created_at/updated_at Stamp or null; user object or null. The user object contains id integer, name string, email string. Formatter output does not include deleted_at.

EmployeeRaw embedded in other modules is the Eloquent model rather than this formatter: birth date can be Stamp, deleted_at can be present, and user is not automatically loaded. Do not apply the formatted employee schema to every embedded relation.

Soft deletion does not delete the related user, class groups, or notes. Their employee relations may become null.

### Student progression

Source: [PromotionController.php](app/Http/Controllers/PromotionController.php), [Promotion.php](app/Models/Promotion.php), [PromotionItem.php](app/Models/PromotionItem.php).

| Method | Full path | Access | Behavior | Success |
| --- | --- | --- | --- | --- |
| GET | `/api/promotions` | Read | History array, not paginated | 200 Many&lt;PromotionDetail&gt; |
| GET | `/api/promotions/{promotion}` | Read | Detail | 200 One&lt;PromotionDetail&gt; |
| POST | `/api/promotions/preview` | Leadership | Preview eligible source students | 200 One&lt;PreviewResult&gt; |
| POST | `/api/promotions` | Leadership | Execute progression immediately | 201 One&lt;PromotionExecution&gt; |
| PUT, PATCH | `/api/promotions/{promotion}` | Leadership | Replace items on an existing draft | 200 One&lt;PromotionDraftResult&gt; |
| DELETE | `/api/promotions/{promotion}` | Leadership | Delete draft; no body | 200 Empty |
| POST | `/api/promotions/{promotion}/undo` | Leadership | Undo processed operation; no body | 200 One&lt;PromotionUndoResult&gt; |

History has no implemented filter/search/sort query or pagination; it orders created_at descending.

#### Preview

Required integer source_academic_year_id and target_academic_year_id must refer to different non-deleted years. Optional/nullable source_section_id must belong to the source year.

~~~json
{"source_academic_year_id":1,"target_academic_year_id":2,"source_section_id":3}
~~~

Response uses message Success and data containing source_academic_year, target_academic_year, students, total_students. Only active memberships in the selected source year/group appear.

Each preview student contains student_id integer, nama_lengkap string, nis string or null, source_student_section_id integer, source_section object (id, grade, name), action null, target_section_id null, status pending.

#### Immediate execution

| Field | Rules |
| --- | --- |
| source_academic_year_id, target_academic_year_id | Required integers; different available non-deleted years |
| source_section_id | Required integer; group in the source year |
| target_section_id | Optional/nullable integer; default target group when applicable |
| notes | Optional/nullable string, max 1000 |
| items | Optional/nullable array; minimum one item when provided |
| items[].student_id | Required integer; distinct within items; active student in source group |
| items[].action | Required; one of the four actions below |
| items[].target_section_id | Optional/nullable integer; per-item destination, subject to action rules |

| Action | Source membership becomes | Target |
| --- | --- | --- |
| naik | naik kelas | Source grade + 1, target year; grades 1–5 only |
| tinggal kelas | tinggal kelas | Same grade, target year |
| lulus | lulus | No new membership; source grade 6 only |
| mutasi keluar | mutasi keluar | No new membership |

If items is omitted/null, all active source-group students are processed: grades 1–5 advance, grade 6 graduates. Default/per-item targets are unused for graduation/transfer-out. Other destination IDs must match required year/grade. No existing target pair or other active target-year group is allowed.

Example POST /api/promotions body:

~~~json
{
  "source_academic_year_id": 1,
  "target_academic_year_id": 2,
  "source_section_id": 3,
  "target_section_id": 4,
  "notes": "Example annual progression",
  "items": [
    {"student_id":1,"action":"naik","target_section_id":4}
  ]
}
~~~

A failure on any item cancels all domain writes in the execution transaction. The process author comes from the logged-in account's employee when available, otherwise null.

Response message is Kenaikan kelas berhasil diproses. Data includes promotion status processed, processed_at, items, and summary counts per action, such as {"naik":1}. Each item records previous source status, source membership ID, and any new target membership ID.

#### Draft updates and undo

Draft updates require a non-empty students array each time. Every item needs student_id and action. source_student_section_id is required except for mutasi masuk. A destination is required for naik, tinggal kelas, and mutasi masuk; a non-null destination is rejected for lulus/mutasi keluar. employee_id and notes are optional/nullable.

~~~json
{
  "notes": "Example revised decision",
  "students": [
    {"student_id":1,"source_student_section_id":5,"action":"naik","target_section_id":4}
  ]
}
~~~

Updating a draft replaces all old items; it does not move students. Omitted notes and employee_id are stored as null rather than retained. Draft-update notes have nullable/string validation without POST's max:1000 rule. The older draft path also accepts mutasi masuk, whereas immediate POST accepts only the four actions in the table.

**Current workflow limitation:** POST creates a processed operation immediately. There is no separate endpoint to create a draft or execute a draft. Update/delete only apply to already-existing draft records; they must not be presented as a complete draft creation workflow.

Undo requires status processed and unchanged source/target memberships consistent with recorded execution. A missing/changed target or conflicting active source-year membership causes 422. A valid undo deletes memberships created by the process, restores source statuses, marks promotion/items undone, and sets undone_at. A second undo is rejected. Response message: Kenaikan kelas berhasil dibatalkan.

#### Progression schemas

| Schema | Fields/loaded relations |
| --- | --- |
| Promotion | id integer; source_academic_year_id/target_academic_year_id ID; source_section_id/target_section_id/employee_id ID or null; status draft/processed/undone in this flow; notes string or null; processed_at/undone_at Stamp or null when present; created_at/updated_at Stamp or null |
| PromotionItem | id integer; promotion_id/student_id ID; source_student_section_id/created_student_section_id/target_section_id ID or null; action string; status pending/processed/undone; previous_status string or null; created_at/updated_at Stamp or null |
| PromotionExecution | Promotion plus items array and summary object of action-name integer counts; summary only accompanies execution POST |
| PromotionDetail | Promotion plus source_academic_year/target_academic_year, source_section, employee, and items; items load student and target_section |
| PromotionDraftResult | Promotion plus items loading student/target_section; header relations and summary not promised |
| PromotionUndoResult | Promotion plus items; no summary or specially loaded item student/target_section |
| PreviewResult | source_academic_year AcademicYear; target_academic_year AcademicYear; students PreviewStudent array; total_students integer |

Loaded parent relations can be null if unavailable. In PreviewStudent, source_section is id integer, grade integer/numeric string, name string. Execution creates may omit undone_at until a later read. Item references to a created target membership remain as history after undo removes that row.

Business failures use 422 validation maps: for example source_section_id, items, items.N.action, items.N.target_section_id, status for non-draft modification/deletion, or promotion for rejected undo. Keys can differ for automatic and explicit plans. There is no idempotency-key contract.

### Daily notes

Sources: [DailyNoteController.php](app/Http/Controllers/DailyNoteController.php), [DailyNote.php](app/Models/DailyNote.php).

| Method | Full path | Access | Behavior | Success |
| --- | --- | --- | --- | --- |
| GET | `/api/daily-notes` | Read | Paginated/filtered list | 200 Page&lt;DailyNote&gt; |
| POST | `/api/daily-notes` | Read | Create | 201 One&lt;DailyNote&gt; |
| GET | `/api/daily-notes/{daily_note}` | Read | Detail | 200 One&lt;DailyNote&gt; |
| PUT, PATCH | `/api/daily-notes/{daily_note}` | Read | Partial update | 200 One&lt;DailyNote&gt; |
| DELETE | `/api/daily-notes/{daily_note}` | Read | Soft delete | 200 Empty |

| Body field | Rules |
| --- | --- |
| student_id, section_id | Nullable integer IDs; at least one must be present after combining incoming/stored values; student must not be deleted |
| academic_year_id | Optional/nullable integer; available non-deleted year |
| date | Required on create; YYYY-MM-DD; optional but non-empty on update |
| content | Required on create; non-empty string; optional but non-empty on update |
| title, category, status | Optional/nullable strings, max 255; category/status are not fixed enums |
| employee_id | Do not send; author assigned from the logged-in account on create; see known issue below |

Creating an account's note requires its linked, non-deleted employee. Otherwise creation returns 422 with an employee_id error. Ordinary updates that omit employee_id retain the author.

If both student and group are selected, the student must have a membership row in that group; active status is not required. The group's year must be available. If no year is provided, it is derived from the group; a conflicting year is rejected. When moving a note across years, update academic_year_id too or send null to derive the new group's year.

Example student-note body:

~~~json
{
  "student_id": 1,
  "date": "2026-12-09",
  "title": "Reading progress",
  "content": "The student completed the reading exercise.",
  "category": "akademik",
  "status": "published"
}
~~~

For a group note, use section_id instead. Published is an example free-text status, not a required enum. Updates cannot leave both targets null. Reads/create/update load student, section, employee, and academic_year. DELETE soft-deletes and returns data null.

List queries: date (YYYY-MM-DD), student_id, section_id, employee_id, academic_year_id, page, per_page. Optional ID filters are nullable integers >= 1; index does not require them to exist. Invalid filter types/date return 422. Filters combine; order is newest date, then newest ID. No category/status filter, text search, date range, or extra sort/direction is implemented.

DailyNote schema: id integer; student_id/section_id/employee_id/academic_year_id ID or null when included; date Stamp; content string; title/category/status string or null; created_at/updated_at Stamp or null; deleted_at Stamp or null when loaded. Nullable create keys may be absent. Relations are Student, SectionRaw, EmployeeRaw, and AcademicYear or null. Section does not automatically load its own teacher/year; the note has its separate academic_year relation.

All Read roles can update/delete any note under current route middleware. No author-ownership restriction is implemented.

#### Known author-null issue

The employee_id rule is prohibited, which rejects populated values but permits empty values such as null. Validated update data is passed to a model whose employee_id is fillable/nullable. Therefore `{"employee_id":null}` can clear the author.

This is a static implementation finding, not a fix or runtime test performed for this documentation. Frontend writes should omit employee_id entirely. That workaround is not a server-side guarantee against other clients; a backend fix and isolated regression test are separate work.

### School bells

Source: [SchoolBellController.php](app/Http/Controllers/SchoolBellController.php).

| Method | Full path | Access | Behavior | Success |
| --- | --- | --- | --- | --- |
| GET | `/api/school-bells` | Read | Array, ordered by time | 200 Many&lt;SchoolBell&gt; |
| POST | `/api/school-bells` | Manage | Create | 201 One&lt;SchoolBell&gt; |
| GET | `/api/school-bells/{school_bell}` | Read | Detail | 200 One&lt;SchoolBell&gt; |
| PUT, PATCH | `/api/school-bells/{school_bell}` | Manage | Partial update | 200 One&lt;SchoolBell&gt; |
| DELETE | `/api/school-bells/{school_bell}` | Manage | Soft delete | 200 Empty |
| POST | `/api/school-bells/{school_bell}/test` | Manage | Simulate active bell; no body | 200 One&lt;BellTestResult&gt; |

#### Bell fields and filters

| Field | Rules |
| --- | --- |
| name | Required on create; non-empty string when updated; max 255 |
| time | Required on create; HH:mm; non-empty when updated |
| day | Optional/nullable; senin, selasa, rabu, kamis, jumat, sabtu |
| duration_seconds | Optional/nullable integer 0–3600; default 0; explicit null becomes 0 |
| schedule_type | Optional/nullable; masuk, istirahat, pulang |
| exception_date | Optional/nullable valid date; prefer YYYY-MM-DD |
| is_active | Optional boolean; default true; not nullable |

Day/type are lowercased before validation, not translated from English. Minggu (Sunday) is not accepted. weekly/once are not schedule_type values: type means arrival/break/departure category, not recurrence. Time 07:00:00 fails the HH:mm rule.

Use JSON booleans for is_active; Laravel's rule also accepts 0/1 and strings "0"/"1", but strings "true"/"false" are not JSON booleans for body validation.

List queries: is_active (boolean parsing), day, schedule_type. Use 1/0 or true/false in the boolean query; unrecognized values can become false. Day/type query values are lowercased equality filters without enum validation. There is no pagination, search, or caller-defined sorting; order is time ascending.

Example create body:

~~~json
{
  "name": "Example arrival bell",
  "day": "Senin",
  "time": "07:00",
  "duration_seconds": 10,
  "schedule_type": "Masuk",
  "exception_date": null,
  "is_active": true
}
~~~

Example list response for GET /api/school-bells?is_active=1, HTTP 200:

~~~json
{
  "message": "Daftar bel sekolah berhasil diambil",
  "data": [
    {
      "id": 7,
      "name": "Example arrival bell",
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
~~~

SchoolBell formatter always includes id integer, name string, nullable day enum, time HH:mm string, duration_seconds integer, nullable schedule_type enum, exception_date Date or null, is_active JSON boolean, created_at/updated_at Stamp or null. It does not add deleted_at.

BellTestResult contains id, name, time, duration_seconds, nullable schedule_type, and played_at Stamp. Testing an inactive bell returns 422 with message Bel sekolah sedang nonaktif. and data null. Testing an active bell only checks availability/active status, not whether the current time/day/date matches the record.

#### Calendar meaning and execution limits

Backend validation treats day and exception_date independently. There is no required-without rule, exclusivity, day/date consistency check, or precedence rule.

| day | exception_date | Current backend behavior | Frontend interpretation reported by user |
| --- | --- | --- | --- |
| Set | null | Stores day/time; no repetition executor | Recurring calendar event |
| null | Set | Stores date/time; no single-date executor | One-date calendar event |
| Set | Set | Stores both; precedence undefined | Requires a business decision |
| null | null | Accepted when name/time are valid | Hidden from calendar |

The name exception_date alone does not establish whether it is an execution date, an excluded date, or an override. Maintainer decisions are still needed on that meaning, both-set/neither-set behavior, and whether automatic execution is in scope.

The /test endpoint returns a simulation; it does not control bell hardware. No scheduler or automatic bell executor was identified in this implementation. Frontend calendar display is not proof of scheduled execution.

Invalid-day example, HTTP 422:

~~~json
{"message":"Validation failed","errors":{"day":["Hari harus senin sampai sabtu."]}}
~~~

Inactive-test example, HTTP 422:

~~~json
{"message":"Bel sekolah sedang nonaktif.","data":null}
~~~



### Flutter integration

This section describes client connection requirements, not additional backend environment variables or implemented frontend changes.

#### Base URL and token

Example frontend configuration for a backend on the same development PC:

~~~dotenv
API_BASE_URL=http://127.0.0.1:8000
API_TOKEN=<DEVELOPMENT_TOKEN_FROM_LOGIN>
~~~

Do not commit real account credentials or tokens. API_TOKEN is the full data.token from login. APP_KEY is not a replacement. Current backend routes do not require an application API_KEY; confirm any gateway-specific key separately.

| Client | Example origin | Connection notes |
| --- | --- | --- |
| Flutter Windows on the backend PC | http://127.0.0.1:8000 | Use the actual configured backend port |
| Flutter Web on the backend PC | http://127.0.0.1:8000 | Frontend/backend origins differ if their ports differ; preflight/CORS apply |
| Standard Android Emulator | http://10.0.2.2:8000 | Reaches the host loopback; localhost inside the emulator means the emulator |
| Another device/PC | Reachable server HTTP/HTTPS origin | Use an address reachable from that client, not the client's localhost |

These are examples, not verified deployment addresses. EnvKit *.test hostnames known by Windows may not resolve inside the emulator; IP access may select a different virtual host. Confirm hostname, port, binding, firewall, DNS, and the actual project folder served.

Changing Laravel APP_URL does not automatically change web-server binding/port. Tailscale access to a remote database does not establish the HTTP API's origin.

Android needs INTERNET permission. Development HTTP may require a debug cleartext policy depending on platform settings. Confirm certificate trust for HTTPS; deployed clients should use trusted HTTPS. An HTTPS web frontend can be blocked from calling an HTTP non-loopback API by mixed-content rules. This documentation does not modify frontend manifests or certificates.

#### CORS

Source configuration has no published application config/cors.php, but the installed framework supplies defaults merged by Laravel: paths api/* and sanctum/csrf-cookie; allowed methods/origins/headers wildcard; supports_credentials false; exposed_headers empty. HandleCors is in the global middleware. Sources: vendor/laravel/framework/config/cors.php and vendor/laravel/framework/src/Illuminate/Foundation/Configuration/Middleware.php.

The effective server/proxy behavior still needs a separate runtime check. Cross-origin Authorization requests require preflight. OPTIONS and requested methods/headers must reach the application and be allowed. Personal Bearer tokens do not require cookie credentials mode; SANCTUM_STATEFUL_DOMAINS is not a substitute for Bearer authentication or CORS.

Because exposed_headers is empty, JavaScript cannot automatically read Content-Disposition. Use the template's known fallback filename if needed.

#### Client parsing and workflows

| Area | Client requirement |
| --- | --- |
| Authentication | Use the current token on every protected client, including independent upload clients; handle 401 and 403 separately |
| Bell list | Read the array under data; is_active is a JSON boolean |
| Bell editor | Use exact day/type enums and HH:mm time; do not label schedule_type as recurrence |
| Import upload | Send XLSX bytes and filename in multipart file with Bearer; let the client build boundary |
| Import result | Read imported, skipped, failed, and errors; HTTP 200 may contain failed rows |
| Template download | Read successful bytes, not JSON; distinguish JSON access errors by status/content type |
| Paginated lists | Read data plus four-key meta; no next_page_url/links contract |
| Relation objects | Handle null/missing relations and numeric-string foreign keys on raw models |
| Dates | Convert timestamps with timezone awareness; distinguish date-only and local clock fields |
| Daily notes | Omit employee_id; handle linked-employee prerequisites and target/year validation |
| Progression | Distinguish POST items from draft-update students; execution POST is immediate |
| Errors | Check status and key presence; errors can be absent; messages are not stable machine identifiers |

The user's frontend inspection reported XLSX selection/upload/results already present and bell CRUD/editor enums broadly matching the backend. These are reported findings, not an independent audit of the current frontend working tree.

The frontend's openapi.yaml was reported to exist and be referenced by some code. It was not accessed or compared during this documentation work. Synchronize it with current method/path, auth, schemas, enums, dates, and errors before claiming contract alignment. A page/model alone does not establish completed API integration.

### Limitations and verification

| Topic | Verified from source | Still requires confirmation or separate work |
| --- | --- | --- |
| API inventory | The tables cover 65 business HTTP method/path combinations when PUT/PATCH count separately; GET routes also support HEAD | Runtime server must run the same code/configuration |
| Authentication | Sanctum Bearer and route roles | Any external gateway API key, proxy policy, or changed token lifetime |
| Import | XLSX validation, summary, partial row success, transaction behavior | Actual PHP/proxy upload limits and end-to-end client requests |
| School bells | CRUD and simulated test | Calendar business semantics, scheduler/hardware execution scope |
| Daily notes | Author from linked employee on creation | employee_id:null update issue needs a separate backend fix/test |
| Progression | Immediate execution, undo, existing-draft update/delete | No complete draft creation/execution workflow is exposed |
| CORS/networking | Source defaults available | OPTIONS/header forwarding, HTTPS, virtual-host routing, emulator access |
| Frontend | User-reported client findings | Current openapi/client alignment and each module's actual request flows |

No implementation was changed to match frontend assumptions. In particular, this documentation does not add a scheduler, alter roles, fix daily-note author mutation, or invent a missing endpoint.

### Database and test references

The domain migrations provide students, academic years, employees, sections, memberships, daily notes, bells, promotions, and promotion items. Domain relationship columns do not use database foreign-key constraints. Application validation/transactions enforce relevant endpoint rules; parent deletion does not automatically cascade.

Feature tests are in [tests/Feature](tests/Feature). For a separately authorized validation run from the backend root:

~~~powershell
php vendor/bin/pest --compact
~~~

[phpunit.xml](phpunit.xml) forces testing environment, SQLite :memory:, array-backed cache/session, and synchronous queue. [tests/TestCase.php](tests/TestCase.php) checks the in-memory SQLite configuration before database-refresh hooks. The suite requires pdo_sqlite and is intended not to use the shared database. Test files cover migration, auth/roles, CRUD, validation, XLSX, relations, and progression/undo. Their existence does not prove a fresh successful run; SQLite tests do not establish MariaDB locking behavior under concurrency.

The command above is a reference, not a command executed for this README update.

Supporting routes outside the business /api prefix are GET / (welcome), GET /up (health), and Sanctum's GET /sanctum/csrf-cookie (204 in source configuration). The CSRF-cookie endpoint is not login and is not needed to obtain a personal token via POST /api/login. Do not add /api to these supporting paths.

