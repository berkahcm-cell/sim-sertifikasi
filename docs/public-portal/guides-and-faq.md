# Panduan Asesi, FAQ, dan Konten CMS

## 1. Halaman Panduan (`/panduan-asesi`)

- Menampilkan panduan berstatus `published` dengan `published_at` null atau sudah tercapai.
- Pencarian `search` mencocokkan judul, ringkasan, dan konten.
- Filter `category` membatasi kategori panduan.
- Urutan berdasarkan `sort_order` lalu `id`.
- Panduan draft, unpublished, atau terjadwal (published_at di masa depan) tidak tampil dan detailnya 404.

## 2. Detail Panduan (`/panduan-asesi/{slug}`)

- Konten HTML tersanitasi ditampilkan dengan gaya artikel `.portal-guide-content`.
- Daftar isi otomatis dibuat dari heading (`h2`/`h3`/`h4`) dengan anchor `#bagian-1`, `#bagian-2`, dst.
- Jika `video_url` diisi, tautan/embed video ditampilkan sesuai URL yang tersimpan.
- Jika `pdf_path` ada dan file tersedia di disk privat `local`, tautan unduh mengarah ke `/panduan-asesi/{slug}/pdf`.
- Route PDF hanya melayani panduan publik dan mengembalikan 404 untuk panduan non-publik.
- FAQ publik ditampilkan di halaman panduan dan dapat dicari melalui parameter `search`.

## 3. FAQ

- Model `PublicFaq` menyimpan pertanyaan, jawaban, kategori, urutan, status, dan waktu publikasi.
- FAQ publik = status `published` dan `published_at` sudah tercapai.
- Pengguna dapat mencari FAQ dari halaman panduan.
- Jika tidak ada FAQ yang cocok, tampil pesan kosong yang jelas.

## 4. Konten Awal

Migration `2026_12_28_000012_seed_default_public_portal_content.php` mengisi:
- 10 panduan awal yang merujuk fitur aktual aplikasi (registrasi akun, login, profil, pendaftaran, APL01, pembayaran, jadwal, asesmen, sertifikat, verifikasi);
- 8 FAQ awal (akun, pendaftaran, persyaratan, biaya, jadwal, sertifikat, verifikasi, kendala).

Konten ini dapat disunting/dihapus melalui CMS admin; migration hanya menyiapkan konten awal.

## 5. Pengelolaan Konten di CMS

Menu **Portal Publik → Panduan Asesi** dan **FAQ** menyediakan:
- daftar dengan pagination;
- form tambah/ubah;
- unggah PDF panduan (disimpan di `storage/app/private/public-portal/guides` pada disk `local`, maksimum sesuai validasi request);
- tombol publish/unpublish;
- hapus dengan konfirmasi.

Setiap simpan/perubahan status/hapus:
- membersihkan HTML melalui `HtmlSanitizer`;
- mencatat audit log (`public_portal.guide.*` / `public_portal.faq.*`);
- mencatat `public_publication_histories`.

## 6. Sanitasi HTML

`HtmlSanitizer`:
- membuang elemen berbahaya beserta isinya (`script`, `style`, `iframe`, `object`, `embed`, `form`, `input`, `textarea`, `button`, `svg`, `math`, `link`, `meta`);
- membatasi tag yang diizinkan pada tag artikel dasar;
- menghapus atribut event (`on*`), `srcdoc`, `formaction`, `xlink:href`, dan URL `javascript:`.

## 7. Pengujian

`PublicPortalTest::test_guides_support_search_toc_faq_pdf_and_hide_non_public_content` dan `PublicPortalAdminTest::test_guide_crud_sanitizes_html_uploads_pdf_and_records_audit_and_history` memverifikasi pencarian, TOC, FAQ, PDF, penyembunyian draft/terjadwal, sanitasi XSS, unggah PDF, audit, dan riwayat.
