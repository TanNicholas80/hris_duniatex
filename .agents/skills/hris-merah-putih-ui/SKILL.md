---
name: hris-merah-putih-ui
description: >-
  Panduan implementasi UI tema Merah-Putih dengan Blade Components, Alpine.js,
  dan Tailwind CSS v4 (@theme) pada HRIS Dashboard. Gunakan saat membuat atau
  mengubah halaman Blade, komponen UI, form interaktif, tabel, atau template PDF.
---

# HRIS Merah–Putih UI Guide

Referensi lengkap: [DESIGN_SYSTEM.md](../../docs/DESIGN_SYSTEM.md).

## 1. Token & Warna

Gunakan semantic token dari `resources/css/app.css` — jangan menulis hex warna acak di class:
- Primary Brand: `bg-brand-600`, `hover:bg-brand-700`, `text-brand-600`, `border-brand-600`
- Soft Brand Tint: `bg-brand-50`, `text-brand-700`, `border-brand-200`
- Surface & Canvas: `bg-white` untuk card/form/modal, `bg-slate-50` untuk latar halaman
- Text: `text-slate-900` (judul/nilai utama), `text-slate-600` (label/sekunder), `text-slate-500` (helper)

## 2. Blade Components (`x-ui.*`)

Selalu pakai komponen reusable di `resources/views/components/ui/`:
- `x-ui.card`, `x-ui.button`, `x-ui.badge`, `x-ui.alert`, `x-ui.input`, `x-ui.select`, `x-ui.textarea`, `x-ui.modal`
- Layout utama: `x-layouts.app` (sidebar Merah–Putih + topbar + modal Ubah Password) dan `x-layouts.guest` (split-screen Login).

## 3. Konvensi Form & Alpine.js

- Gunakan `x-cloak` pada modal dan panel tab agar tidak berkedip saat render awal.
- Gunakan `tabular-nums` pada angka KTP, telepon, IPK, tahun, usia, dan KPI.
- Input nama pada **Susunan Keluarga** wajib memiliki `class="... uppercase"` agar visual langsung CAPS LOCK.
- Seluruh label UI, placeholder, dan pesan error wajib berbahasa Indonesia yang jelas dan sopan.
- Pastikan seluruh form tetap responsif di mobile (grid 1 kolom di mobile, 2–3 kolom di `md:`/`lg:`).

## 4. Verifikasi Build

Setelah mengubah CSS/JS atau menambah class Tailwind baru, selalu jalankan:
```powershell
npm run build
```
