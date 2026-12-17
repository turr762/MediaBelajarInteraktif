# KodeRasa: Media Pembelajaran Python Interaktif (PHP + Pyodide + Gemini AI)

Aplikasi web pembelajaran pemrograman Python berbahasa Indonesia untuk siswa SMK/SMA, disusun bertahap mengacu pada *Learning Python, 4th Edition* (Mark Lutz) dari Part I sampai Part VIII.

## Struktur Folder
- `index.php`: Halaman utama split-screen workspace (materi, kuis, editor kode, konsol Pyodide, hasil uji).
- `api/hint.php`: Endpoint backend PHP aman untuk meminta petunjuk AI on-demand (`gemini-3.5-flash-lite`).
- `src/`: Komponen PHP modular (`Config.php`, `Security.php`, `CurriculumRegistry.php`, `HintService.php`).
- `data/`: Registry jalur belajar (`tracks.php`) dan silabus kurikulum (`curriculum/python.php`).
- `assets/`: Desain UI (`css/app.css`), error explainer deterministik (`js/error-explainer.js`), runner WebAssembly (`js/pyodide-runner.js`), dan controller aplikasi (`js/app.js`).
- `tests/`: Pengujian unit dan integrasi PHP (`tests/run_tests.php`).

## Cara Menjalankan Lokal
1. Salin `.env.example` menjadi `.env`:
   ```bash
   cp .env.example .env
   ```
2. (Opsional untuk fitur AI Hint) Isi `API_GEMINI_KEY=...` di dalam `.env`. Tanpa API key pun, seluruh materi, eksekusi Pyodide, uji kasus, penjelas error bahasa Indonesia, dan petunjuk bertahap tetap berjalan penuh.
3. Jalankan server PHP bawaan:
   ```bash
   php -S 127.0.0.1:8000
   ```
4. Buka `http://127.0.0.1:8000` di browser.

## Deploy ke Render (Docker)
1. Upload isi folder ini ke repository GitHub Anda (file `.env` otomatis diabaikan oleh `.gitignore`).
2. Di dashboard Render, pilih **New +** -> **Blueprint** (menggunakan `render.yaml`) atau **Web Service** dengan runtime **Docker**.
3. Tambahkan Environment Variable di Render:
   - `API_GEMINI_KEY`: isi API key Gemini Anda.
   - `GEMINI_MODEL`: `gemini-3.5-flash-lite` (otomatis terisi jika memakai `render.yaml`).
4. Render akan build `Dockerfile`, mengekspos `$PORT` secara otomatis, dan memeriksa health check `/api/health.php`.

## Menjalankan Pengujian
```bash
php tests/run_tests.php
```
