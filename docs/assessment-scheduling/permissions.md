# Hak Akses dan Matriks Permission Penjadwalan

## Katalog Permission

Permission baru berada pada grup `assessment-schedule`:

| Permission | Deskripsi |
| --- | --- |
| `assessment-schedule.view` | Melihat jadwal asesmen |
| `assessment-schedule.view-own` | Melihat jadwal asesmen milik sendiri |
| `assessment-schedule.create` | Membuat jadwal asesmen |
| `assessment-schedule.update` | Mengubah jadwal asesmen |
| `assessment-schedule.delete-draft` | Menghapus jadwal draf |
| `assessment-schedule.publish` | Membuka jadwal untuk peserta |
| `assessment-schedule.confirm` | Mengonfirmasi/memulai/menyelesaikan jadwal |
| `assessment-schedule.cancel` | Membatalkan jadwal |
| `assessment-schedule.reschedule` | Menjadwalkan ulang |
| `assessment-schedule.manage-participants` | Mengelola peserta |
| `assessment-schedule.view-calendar` | Melihat kalender |
| `assessment-schedule.export` | Mengekspor data jadwal |

## Baseline Role

| Permission | SA | LSP | DIR | MIT | TUK | ASR | ASI |
| --- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `assessment-schedule.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | - |
| `assessment-schedule.view-own` | ✓ | ✓ | - | - | - | - | ✓ |
| `assessment-schedule.create` | ✓ | ✓ | - | - | - | - | - |
| `assessment-schedule.update` | ✓ | ✓ | - | - | - | - | - |
| `assessment-schedule.delete-draft` | ✓ | ✓ | - | - | - | - | - |
| `assessment-schedule.publish` | ✓ | ✓ | - | - | - | - | - |
| `assessment-schedule.confirm` | ✓ | ✓ | - | - | - | - | - |
| `assessment-schedule.cancel` | ✓ | ✓ | - | - | - | - | - |
| `assessment-schedule.reschedule` | ✓ | ✓ | - | - | - | - | - |
| `assessment-schedule.manage-participants` | ✓ | ✓ | - | - | - | - | - |
| `assessment-schedule.view-calendar` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | - |
| `assessment-schedule.export` | ✓ | ✓ | ✓ | ✓ | - | - | - |

Superadmin selalu menerima seluruh permission melalui `RolePermissionSeeder`.

## Policy

`App\Policies\AssessmentSchedulePolicy` memeriksa kombinasi permission dan role:

- `viewAny`, `view`, `viewCalendar`: permission melihat + `DataScope`.
- `create`: role Superadmin/Admin LSP + `assessment-schedule.create`.
- `update`, `deleteDraft`, `publish`, `confirm`, `cancel`, `reschedule`, `manageParticipants`: role manajerial + permission terkait + akses record.

## Data Scope

| Role | Cakupan |
| --- | --- |
| Superadmin / Admin LSP / Direktur | Seluruh jadwal |
| Admin Mitra | Jadwal dengan `mitra_id` miliknya **atau** memiliki peserta dari Mitra-nya |
| Admin TUK | Jadwal dengan `tuk_id` miliknya |
| Asesor | Jadwal dengan penugasan asesor terkait |
| Asesi | Jadwal yang memuat pendaftaran miliknya |

## Middleware Route

- Admin: `auth` + `permission:assessment-schedule.view`, ditambah permission spesifik per aksi.
- Asesi: `auth` + `role:asesi` + `permission:assessment-schedule.view-own`.

## Catatan Keamanan

- Permission saja tidak cukup; Policy dan `DataScope` tetap dijalankan.
- Aksi tulis divalidasi ulang di service, bukan hanya di FormRequest.
- Aksi pada peserta memverifikasi bahwa peserta benar-benar milik jadwal pada URL.
- Asesi tidak memiliki akses ke route admin maupun aksi tulis.
