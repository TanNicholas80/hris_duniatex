---
name: hris-file-compression
description: >-
  Prosedur standar unggah, validasi MIME, kompresi server otomatis ke <= 2MB,
  penyimpanan pada disk privat, dan penyajian file berotorisasi untuk Foto Profil
  dan Scan KTP karyawan. Gunakan saat menyentuh fitur upload, penyimpanan, atau
  tampilan Foto dan KTP.
---

# HRIS File Compression & Private Storage Procedure

## 1. Aturan Keamanan Mutlak

- **DILARANG** menyimpan Foto atau Scan KTP di disk `public` atau `public/storage`.
- Semua file dokumen karyawan wajib disimpan pada disk **`local`** (`storage/app/private`) di bawah direktori `employees/{user_id}/`.
- Gunakan nama file acak berbasis UUID (`photo-{uuid}.jpg`, `ktp-{uuid}.jpg`). Jangan pernah menggunakan nama file asli dari client.

## 2. Alur Kompresi (`ImageCompressionService`)

1. Validasi FormRequest: `['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240']`.
2. Baca file via `Intervention\Image\ImageManager` dengan `GdDriver`.
3. Jalankan `orient()` untuk menghormati rotasi EXIF kamera HP.
4. Resize proporsional `scaleDown`: lebar maksimal `1200px` untuk `photo`, `1600px` untuk `ktp`.
5. Encode ke JPEG secara iteratif (kualitas `85, 75, 65, 55, 45, 35`) — jika masih > `2_097_152` bytes, perkecil skala 80% dan ulangi — hingga ukuran byte hasil pasti **≤ 2.097.152 bytes (2MB)**.
6. Simpan ke `Storage::disk('local')->put($path, $binary)`.
7. Hapus `$oldPath` dari disk `local` jika ada dan berbeda dari `$path` baru.

## 3. Penyajian File Terotorisasi

- Route: `GET /employees/{user}/files/{type}` (`type` ∈ `photo`, `ktp`).
- Wajib panggil `Gate::authorize('viewDocument', $user)` (`EmployeeProfilePolicy`).
- Kembalikan response file dengan header `Cache-Control: private, no-store`.
- Untuk ekspor PDF (DomPDF), baca binary langsung dari `Storage::disk('local')->get($path)` lalu embed sebagai `data:image/jpeg;base64,...`.

## 4. Pembersihan Saat Hapus User

`DeleteUserAction` wajib memanggil `Storage::disk('local')->deleteDirectory("employees/{$user->id}")` setelah menghapus user.
