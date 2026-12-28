# Design System — HRIS Dashboard (Tema Merah & Putih)

Dokumen ini mendefinisikan sistem visual, token **Tailwind CSS v4 (`@theme`)**, tipografi, layout, dan katalog Blade Components (`x-ui.*`) untuk seluruh antarmuka `hris_dashboard`.

---

## 1. Filosofi Desain: Korporat Merah–Putih Modern

- **Bersih & Berwibawa:** Dominasi permukaan putih (`#FFFFFF`) dan latar abu sangat muda (`#F8FAFC`) agar formulir pendataan 6 section yang padat tetap lapang dan tidak melelahkan mata.
- **Merah Crimson Terukur:** Warna merah (`#C81E1E`) dipakai sebagai penanda identitas brand, aksi utama (*Primary CTA*), indikator navigasi aktif, dan aksen fokus — bukan memenuhi seluruh layar.
- **Keterbacaan & Aksesibilitas:** Kontras teks memenuhi WCAG AA (teks utama `#0F172A` di atas `#FFFFFF` > 16:1; teks putih `#FFFFFF` di atas `#C81E1E` > 5.7:1).

---

## 2. Token Desain Tailwind CSS v4 (`resources/css/app.css`)

```css
@import 'tailwindcss';

@theme {
    /* Brand Merah–Putih */
    --color-brand-50: #fef2f2;
    --color-brand-100: #fee2e2;
    --color-brand-200: #fecaca;
    --color-brand-500: #dc2626;
    --color-brand-600: #c81e1e; /* Primary Crimson */
    --color-brand-700: #9b1c1c; /* Primary Hover */
    --color-brand-800: #771d1d; /* Primary Active */
    --color-brand-900: #5c1616;

    /* Surfaces & Neutrals */
    --color-surface: #ffffff;
    --color-canvas: #f8fafc;
    --color-border-subtle: #e2e8f0;
    --color-ink-primary: #0f172a;
    --color-ink-secondary: #475569;
    --color-ink-muted: #64748b;

    /* Tipografi */
    --font-sans: 'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
}
```

---

## 3. Tipografi & Hierarki

- **Heading Halaman (`h1`):** `text-2xl font-bold tracking-tight text-slate-900`
- **Judul Section Card (`h2`):** `text-base font-semibold text-slate-900` dengan subjudul `text-sm text-slate-500`
- **Label Form:** `text-sm font-medium text-slate-700` (tanda wajib `*` memakai `text-brand-600`)
- **Angka & Kode:** Gunakan `tabular-nums` untuk No KTP, nomor telepon, usia, IPK, tahun, dan angka KPI.
- **Auto CAPS LOCK:** Input nama pada *Susunan Keluarga* memakai class `uppercase` di UI dan dinormalisasi `mb_strtoupper()` di backend.

---

## 4. Layout Utama

### 4.1 Halaman Login (`x-layouts.guest`)
- **Desktop (`lg:grid-cols-12`):**
  - Kolom kiri (5 kolom): Panel branding Merah Crimson (`bg-gradient-to-br from-brand-700 via-brand-600 to-brand-800`) dengan pola geometris halus, logo/ikon HRIS, judul sistem, dan ringkasan keamanan internal.
  - Kolom kanan (7 kolom): Permukaan Putih bersih berisi card form login (Email, Password + toggle visibility, Remember Me, tombol Merah Crimson penuh).
- **Mobile:** Header merah ringkas di atas card putih terpusat.

### 4.2 Dashboard Shell (`x-layouts.app`)
- **Sidebar Kiri (lebar `w-64` di desktop, slide-over drawer Alpine.js di mobile):**
  - Latar Putih (`bg-white border-r border-slate-200`), header logo Merah Crimson.
  - Item navigasi aktif: latar `bg-brand-50`, teks `text-brand-700 font-semibold`, aksen strip kiri `border-l-4 border-brand-600`.
  - Menu **Karyawan**: `My Profile`.
  - Menu **Admin**: `My Profile`, `User Management`, `Master Data Management`.
- **Topbar (`h-16 bg-white border-b border-slate-200`):**
  - Tombol hamburger (mobile), judul halaman / breadcrumb, dropdown akun (Avatar/Inisial, Nama, Badge Role, **Ubah Password**, **Keluar**).

---

## 5. Katalog Blade Components (`resources/views/components/ui/`)

| Komponen | Kegunaan & Varian |
|---|---|
| `x-ui.button` | Varian: `primary` (Merah Crimson), `secondary` (Putih ber-border), `outline-brand` (Border merah, teks merah), `danger` (Merah gelap untuk hapus), `ghost`. |
| `x-ui.card` | Permukaan putih `rounded-xl border border-slate-200 bg-white shadow-xs` dengan slot header opsional. |
| `x-ui.badge` | Varian: `brand`, `success` (hijau — Profil Lengkap / Aktif), `warning` (amber — Belum Lengkap), `danger` (merah — Nonaktif), `neutral`. |
| `x-ui.alert` | Banner notifikasi flash `success`, `error`, `warning`, `info` dengan tombol tutup Alpine.js. |
| `x-ui.input` | Input teks/number/date/email/password dengan label, tanda required, teks bantu, dan error `@error`. |
| `x-ui.select` | Dropdown terstandarisasi dengan fokus ring `focus:border-brand-600 focus:ring-brand-600/20`. |
| `x-ui.textarea` | Area teks konsisten dengan error state. |
| `x-ui.modal` | Modal Alpine.js aksesibel (`x-cloak`, backdrop blur halus, tutup via Escape / klik luar) untuk Ubah Password, preview KTP, konfirmasi Hapus, dan tambah/edit Master Data. |
