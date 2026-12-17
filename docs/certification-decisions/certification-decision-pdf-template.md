# Template Cetak dan PDF Keputusan

Dokumen ini menjelaskan pratinjau cetak dan PDF keputusan sertifikasi Sprint 19.

## Status Template

Template resmi LSP/BNSP, logo, alamat, nomor lisensi, dan tanda tangan resmi belum tersedia. Oleh karena itu:

- Setiap halaman cetak dan PDF selalu memuat label **`DRAFT INTERNAL`** dari konfigurasi `certification_decision_pdf_label`.
- Halaman memuat keterangan bahwa dokumen **bukan formulir resmi BNSP**.
- Tidak ada tanda tangan atau stempel palsu.
- Template internal memakai versi `certification_decision_pdf_template_version` (default `1.0`).

## Endpoint

| Method | Path | Permission | Keterangan |
| --- | --- | --- | --- |
| GET | `/certification-decisions/{decision}/print` | `certification-decision.print` + policy `print` | Pratinjau HTML. |
| GET | `/certification-decisions/{decision}/pdf` | `certification-decision.print` + policy `print` | PDF server-side Dompdf. |

Asesi tidak dapat mengakses keduanya (403), meskipun dapat melihat detail keputusan miliknya.

## Isi Dokumen

Dokumen memuat:

- Label `DRAFT INTERNAL` dan nomor keputusan `KEP-...`.
- Status keputusan, versi, tanggal, dan nomor laporan hasil asesmen.
- Identitas asesi, pendaftaran, skema/versi, Mitra, TUK.
- Rekomendasi asesor sebagai informasi terpisah dari keputusan.
- Keputusan final/pengambil keputusan bila sudah ada.
- Catatan administratif yang relevan.
- Keterangan template internal dan ketiadaan tanda tangan resmi.
- Hash dokumen dan waktu pembuatan bila sudah dihasilkan.

## Keamanan Dokumen

- PDF dihasilkan server-side dengan Dompdf (`isRemoteEnabled = false`).
- Header respons PDF mencakup `Content-Type: application/pdf`, `Cache-Control: private, no-store` (urutan header dapat dinormalisasi Symfony), dan `X-Content-Type-Options: nosniff`.
- Pratinjau dan PDF hanya untuk pengguna berwenang dalam scope.
- Tidak ada data internal sensitif yang ditampilkan kepada Asesi.

## Pencatatan Hash dan Versi

- Saat dokumen pertama kali dihasilkan, sistem mencatat:
  - `document_hash` (SHA-256),
  - `document_generated_at`,
  - `document_template_version`.
- Pencatatan dilakukan melalui `CertificationDecisionService::recordDocumentGeneration()`.
- Riwayat `document_generated` dan audit `certification_decision.document_generated` dibuat.
- Pembuatan ulang PDF setelah keputusan final tidak mengubah hash dan timestamp versi yang tercatat; event tetap dicatat di riwayat.

## Konfigurasi

```dotenv
CERTIFICATION_DECISION_PDF_LABEL="DRAFT INTERNAL"
CERTIFICATION_DECISION_PDF_TEMPLATE_VERSION=1.0
```

## Pengujian

Test `test_pdf_and_preview_carry_draft_internal_label_and_record_document_hash` memverifikasi label `DRAFT INTERNAL`, keterangan bukan formulir resmi BNSP, versi template, ketiadaan tanda tangan palsu, header PDF, hash SHA-256, penolakan akses Asesi dan Mitra lain, serta kestabilan hash setelah PDF final dibuat ulang.
