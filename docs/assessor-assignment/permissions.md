# Hak Akses dan Matriks Permission Penugasan Asesor

## Daftar Permission

Permission baru berada pada grup `assessor-assignment` di `App\Support\Rbac\PermissionCatalog`.

| Permission | Label | Fungsi |
| --- | --- | --- |
| `assessor-assignment.view` | Melihat penugasan asesor | Dashboard, daftar, detail, dan jadwal yang membutuhkan asesor |
| `assessor-assignment.view-own` | Melihat penugasan milik sendiri | Menu **Penugasan Saya** untuk asesor |
| `assessor-assignment.create` | Menawarkan penugasan asesor | Mengirim penawaran penugasan |
| `assessor-assignment.confirm` | Mengonfirmasi penugasan asesor | Mengonfirmasi penugasan yang diterima |
| `assessor-assignment.replace` | Mengganti asesor dengan alasan | Penggantian asesor |
| `assessor-assignment.cancel` | Membatalkan penugasan asesor | Pembatalan penugasan |
| `assessor-assignment.respond-own` | Menerima atau menolak penugasan sendiri | Respons asesor |
| `assessor-assignment.manage-requirements` | Mengelola ketentuan jumlah asesor | Minimum asesor dan kewajiban asesor utama |
| `assessor-assignment.manage-availability` | Mengelola ketersediaan asesor | Catatan cuti/blokir asesor |

## Baseline per Role

| Kemampuan | SA | LSP | DIR | MIT | TUK | ASR | ASI |
| --- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `assessor-assignment.view` | ya | ya | ya | ya | ya | – | – |
| `assessor-assignment.view-own` | ya | ya | – | – | – | ya | – |
| `assessor-assignment.create` | ya | ya | – | – | – | – | – |
| `assessor-assignment.confirm` | ya | ya | – | – | – | – | – |
| `assessor-assignment.replace` | ya | ya | – | – | – | – | – |
| `assessor-assignment.cancel` | ya | ya | – | – | – | – | – |
| `assessor-assignment.respond-own` | ya | ya | – | – | – | ya | – |
| `assessor-assignment.manage-requirements` | ya | ya | – | – | – | – | – |
| `assessor-assignment.manage-availability` | ya | ya | – | – | – | – | – |

Keterangan: SA = `superadmin`, LSP = `admin_lsp`, DIR = `direktur`, MIT = `admin_mitra`, TUK = `admin_tuk`, ASR = `asesor`, ASI = `asesi`.

Superadmin menerima seluruh permission secara eksplisit. Perubahan melalui halaman role/permission menggantikan baseline ini.

## Proteksi Route

### Area Admin LSP

Prefix: `/admin/assessor-assignments`, name prefix: `assessor-assignments.`.

| Route | Method | Permission middleware | Policy |
| --- | --- | --- | --- |
| `/` | GET | `assessor-assignment.view` | `viewAny` |
| `/schedules` | GET | `assessor-assignment.view` | `viewAny` |
| `/schedules/{schedule}` | GET | `assessor-assignment.view` | `view` jadwal |
| `/schedules/{schedule}/create` | GET | `assessor-assignment.create` | `create` + view jadwal |
| `/schedules/{schedule}` | POST | `assessor-assignment.create` | `create` + view jadwal |
| `/schedules/{schedule}/requirements` | POST | `assessor-assignment.manage-requirements` | `manageRequirements` + view jadwal |
| `/{assignment}/confirm` | POST | `assessor-assignment.confirm` | `confirm` |
| `/{assignment}/replace` | POST | `assessor-assignment.replace` | `replace` |
| `/{assignment}/cancel` | POST | `assessor-assignment.cancel` | `cancel` |
| `/availability` | GET/POST | `assessor-assignment.manage-availability` | `manageAvailability` |
| `/availability/{availability}` | DELETE | `assessor-assignment.manage-availability` | `manageAvailability` |

### Area Asesor

Prefix: `/asesor/penugasan-saya`, name prefix: `assessor-assignments.my.`, middleware `auth`, `role:asesor`, `permission:assessor-assignment.view-own`.

| Route | Method | Permission middleware | Policy |
| --- | --- | --- | --- |
| `/` | GET | `assessor-assignment.view-own` | `viewAny` |
| `/{assignment}` | GET | `assessor-assignment.view-own` | `view` |
| `/{assignment}/accept` | POST | `assessor-assignment.respond-own` | `respond` |
| `/{assignment}/reject` | POST | `assessor-assignment.respond-own` | `respond` |

Policy `respond` juga memeriksa kepemilikan: `assignment.assessor.user_id` harus sama dengan pengguna yang login.

## Pembatasan Data (DataScope)

`DataScope::scheduleAssignments()` membatasi daftar penugasan:

| Role | Cakupan |
| --- | --- |
| Superadmin, Admin LSP, Direktur | Seluruh penugasan |
| Admin Mitra | Penugasan pada jadwal dengan `mitra_id` miliknya |
| Admin TUK | Penugasan pada jadwal dengan `tuk_id` miliknya |
| Asesor | Penugasan dengan `assessor_id` miliknya |
| Role lain | Tidak ada data |

Admin Mitra, Admin TUK, dan Direktur memiliki akses baca untuk pemantauan, tetapi tidak dapat menawarkan, mengganti, membatalkan, atau mengonfirmasi penugasan karena policy manajerial hanya mengizinkan Superadmin dan Admin LSP.

## Prinsip Keamanan

1. Permission route dan policy diperiksa terpisah; keduanya harus lolos.
2. Setiap query dimulai dari `DataScope`, bukan dari ID yang dikirim browser.
3. Asesor tidak dapat mengubah jadwal atau menugaskan asesor lain.
4. Aksi yang mengubah status selalu menulis audit log dan riwayat penugasan.
5. Alasan penolakan, penggantian, dan pembatalan divalidasi di FormRequest dan service.
