# Pengujian Sprint 17

File: `tests/Feature/AssessmentExecution/AssessmentExecutionTest.php`.

Seluruh pengujian memakai PostgreSQL (`sim_serti_komsindo_test`) dengan
`RefreshDatabase`, seeder RBAC, dan `Storage::fake('local')`.

## Daftar skenario (27)

1. Asesor hanya melihat pelaksanaan yang ditugaskan.
2. Asesor tidak dapat membuka pelaksanaan asesor lain.
3. Asesor dapat membuka profil asesi pada pelaksanaan yang ditugaskan.
4. Pelaksanaan tidak dapat dimulai tanpa prasyarat.
5. Instrumen mengikuti skema dan versi skema.
6. Snapshot instrumen tidak berubah saat master diubah.
7. Asesor dapat menyimpan instrumen sebagai draf.
8. Asesor dapat menambahkan bukti privat.
9. Bukti dapat ditautkan ke KUK.
10. Bukti privat tidak dapat diunduh tanpa otorisasi (asesor lain 403, tamu
    diarahkan ke login).
11. Asesor dapat membuat catatan observasi.
12. Pembaruan observasi tercatat pada riwayat.
13. Penyerahan ditolak bila dokumentasi belum lengkap.
14. Dokumentasi yang telah diserahkan terkunci.
15. Dokumentasi dapat dikembalikan untuk perbaikan.
16. Revisi setelah pengembalian tercatat pada riwayat.
17. Aksi Admin LSP dibatasi permission (tidak dapat memulai/mengubah catatan
    asesor).
18. Admin Mitra tidak dapat mengakses mitra lain.
19. Admin TUK tidak dapat mengakses TUK lain.
20. Hasil kompetensi tidak diisi otomatis setelah penyerahan.
21. Nomor pelaksanaan unik per catatan.
22. `ensureFor()` idempoten dalam transaksi.
23. Duplikasi pelaksanaan untuk jadwal+pendaftaran yang sama ditolak database.
24. Endpoint tidak membocorkan data pelaksanaan lain.
25. Admin LSP dapat membuat dan mengarsipkan instrumen.
26. Opsi instrumen menolak payload script.
27. Asesi tidak dapat mengakses pengelolaan pelaksanaan.

## Hasil

```text
Tests: 27 passed (65 assertions)
Duration: 66.99s
```

Seluruh suite regresi PostgreSQL dijalankan setelah penambahan modul untuk
memastikan tidak ada regresi pada sprint sebelumnya:

```text
Tests: 369 passed (2186 assertions)
Duration: 979.90s
```
