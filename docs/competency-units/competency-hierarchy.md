# Hierarki Kompetensi

Modul unit kompetensi menggunakan relasi database bertingkat, bukan kolom JSON tunggal, agar struktur dapat dicari, divalidasi, dan dikembangkan.

```text
Skema Sertifikasi (schemes)
    └── Unit Kompetensi (competency_units)
          ├── Kode Unit
          ├── Judul Unit
          ├── Deskripsi Unit
          ├── Standar Kompetensi + Versi
          ├── Referensi Asesmen
          ├── Status (aktif/nonaktif)
          └── Elemen Kompetensi (competency_elements)
                └── Kriteria Unjuk Kerja / KUK (performance_criteria)
```

## 1. Relasi

| Dari | Ke | Tipe | Kunci | Perilaku |
| --- | --- | --- | --- | --- |
| `schemes` | `competency_units` | one-to-many | `competency_units.scheme_id` | `restrictOnDelete` pada level database. |
| `competency_units` | `competency_elements` | one-to-many | `competency_elements.competency_unit_id` | `cascadeOnDelete` level database; aplikasi memakai soft delete. |
| `competency_elements` | `performance_criteria` | one-to-many | `performance_criteria.competency_element_id` | `cascadeOnDelete` level database; aplikasi memakai soft delete. |
| `competency_units` | `assessment_items` / `assessment_results` | reference | FK nullable | `nullOnDelete`; dijaga oleh proteksi arsip. |
| `competency_elements` | `assessment_items` | reference | FK nullable | `nullOnDelete`; dijaga oleh proteksi arsip. |
| `performance_criteria` | `assessment_items` / `apl02_answers` | reference | FK nullable | `nullOnDelete`; dijaga oleh proteksi arsip. |

## 2. Urutan

- `sort_order` unit unik secara praktis per skema (aplikasi mengisi otomatis bila kosong).
- `sort_order` elemen diurutkan per unit.
- `sort_order` KUK diurutkan per elemen.
- Query default: `ORDER BY sort_order, id`.

## 3. Contoh Struktur (Ilustratif)

```text
Skema: SKM-CONTOH-001 — Skema Contoh Okupasi
└── Unit: UNIT-CONTOH-001 — Melaksanakan Pekerjaan Contoh
    ├── Elemen 1: Mempersiapkan pekerjaan
    │   ├── KUK 1.1: Peralatan diperiksa sesuai prosedur.
    │   └── KUK 1.2: Material disiapkan sesuai kebutuhan.
    └── Elemen 2: Melaksanakan pekerjaan
        ├── KUK 2.1: Langkah kerja dijalankan sesuai standar.
        └── KUK 2.2: Keselamatan kerja diterapkan.
```

Contoh di atas hanya ilustrasi format, bukan data resmi LSP Komsindo.

## 4. Tampilan UI

- Daftar unit menampilkan kolom skema, jumlah elemen, urutan, dan status.
- Detail unit menampilkan ringkasan, identitas, status, dan **accordion** elemen.
- Di dalam setiap accordion elemen terdapat tabel KUK, form tambah KUK, serta form edit/arsip elemen.
- Form tambah elemen berada di luar accordion agar mudah diakses.
- Detail skema memiliki tab **Unit Kompetensi** yang menampilkan hierarki tingkat unit dan tautan ke detail.

## 5. Aturan Validasi

- Unit tidak dapat dibuat tanpa skema valid.
- Elemen tidak dapat dibuat/diubah untuk unit yang tidak sesuai (proteksi IDOR, HTTP 404).
- KUK tidak dapat dibuat/diubah untuk elemen yang bukan milik unit pada URL.
- Kode unit unik global dan hanya boleh memuat huruf, angka, titik, garis bawah, atau tanda hubung.
- Status unit hanya `aktif` atau `nonaktif`.

## 6. Perlindungan Historis

Ketika elemen/KUK diarsipkan, data tidak dihapus permanen. Referensi historis pada asesmen dan APL-02 tetap dapat menunjuk baris yang sudah di-soft-delete. Aplikasi memblokir arsip bila baris masih aktif dipakai pada asesmen/APL-02 atau memiliki instrumen.
