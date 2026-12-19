# Pengelolaan Tarif Sertifikasi

## Tujuan

Tarif sertifikasi menentukan nominal default invoice untuk kombinasi skema dan Mitra. Tarif dapat bersifat global (berlaku untuk semua Mitra) atau override khusus satu Mitra. Tarif memiliki periode berlaku dan tidak boleh tumpang tindih untuk kombinasi yang sama.

## Aturan Resolusi Tarif

`CertificationFeeService::resolveFor($schemeId, $mitraId, $date)`:

1. Cari tarif **aktif** dan **efektif pada tanggal** untuk skema.
2. Jika `mitra_id` diberikan, cari override Mitra terbaru (`effective_from` terbesar, lalu `id` terbesar).
3. Jika override tidak ada, gunakan tarif global (`mitra_id = null`) terbaru.
4. Jika tidak ada tarif, hasil `null`; invoice otomatis tidak dibuat dan invoice manual gagal dengan pesan validasi.

`applicableForScheme()` mengembalikan tarif global dan override Mitra yang berlaku untuk ditampilkan pada form.

## Periode Berlaku

- `effective_from` wajib.
- `effective_until` opsional; harus sama atau setelah `effective_from`.
- Tarif aktif tidak boleh tumpang tindih dengan tarif aktif lain untuk skema dan Mitra yang sama.
- Pengecekan tumpang tindih mempertimbangkan periode terbuka (`effective_until = null`).

## Imutabilitas Setelah Dipakai

Tarif yang sudah dipakai pada item invoice (`invoice_items.fee_id`) dianggap **digunakan**:

- Tidak dapat diubah.
- Tidak dapat dihapus.
- Dapat dinonaktifkan agar tidak dipakai invoice baru.

Invoice menyimpan snapshot nama, nominal, dan periode tarif pada `invoice_items` serta `metadata`, sehingga perubahan tarif setelah invoice dibuat tidak mengubah tagihan lama.

## Operasi

| Operasi | Permission | Efek |
| --- | --- | --- |
| Lihat daftar/detail | `certification-fees.view` | Dibatasi `DataScope::certificationFees`. |
| Tambah | `certification-fees.create` | Validasi skema, nominal, periode, dan tumpang tindih. |
| Ubah | `certification-fees.update` | Ditolak bila tarif sudah dipakai. |
| Nonaktifkan/aktifkan | `certification-fees.deactivate` | Mengubah status tanpa menghapus riwayat. |
| Hapus | `certification-fees.deactivate` | Hanya bila belum dipakai invoice. |

Semua operasi menulis audit `certification_fee.created`, `certification_fee.updated`, `certification_fee.status_changed`, atau `certification_fee.deleted`.

## Scoping

| Role | Cakupan tarif |
| --- | --- |
| Superadmin / Admin LSP / Direktur | Seluruh tarif. |
| Admin Mitra | Tarif global dan tarif `mitra_id` miliknya; tanpa `mitra_id` ditolak. |
| Asesi | Hanya tarif aktif (bila diberi akses katalog); tidak mengelola. |
| Admin TUK / Asesor | Tidak memiliki akses pengelolaan tarif. |

## Form dan Validasi

Form tarif memuat skema, Mitra opsional, nama, deskripsi, nominal, mata uang, tanggal mulai, tanggal berakhir, dan status. Validasi server-side mencakup:

- Skema harus ada.
- Nominal tidak boleh negatif.
- Tanggal berakhir tidak boleh sebelum tanggal mulai.
- Tidak boleh ada tarif aktif lain yang tumpang tindih.

## Integrasi Invoice Otomatis

Saat pendaftaran diajukan, `RegistrationService` memanggil `InvoiceService::autoCreateForRegistration`. Invoice draf hanya dibuat bila:

- Belum ada invoice non-cancelled untuk pendaftaran tersebut.
- Tarif efektif ditemukan untuk skema dan Mitra pendaftaran.

Pembuatan otomatis bersifat idempoten: invoice aktif yang sudah ada dikembalikan apa adanya.

## Contoh

| Skema | Mitra | Nominal | Periode | Hasil |
| --- | --- | --- | --- | --- |
| A | null | Rp500.000 | 1 Jan–31 Des | Berlaku untuk semua Mitra. |
| A | M1 | Rp350.000 | 1 Jun–31 Des | Override untuk M1; menang atas tarif global. |
| A | M2 | null | — | Memakai tarif global. |

Jika tanggal yang diminta berada di luar semua periode, hasil `null`.
