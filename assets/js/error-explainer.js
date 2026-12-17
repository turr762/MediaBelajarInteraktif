(function (global) {
  'use strict';

  /**
   * Deterministic Rule-Based Python Error Explainer (Bahasa Indonesia).
   * Translates common Python tracebacks and highlights the exact user code line.
   */
  function extractUserLine(trace) {
    if (!trace) return null;
    // Prioritize lines referencing <exec> or <string> from student script
    var execMatches = Array.from(trace.matchAll(/File "(?:<exec>|<string>|latihan\.py)", line (\d+)/g));
    if (execMatches.length > 0) {
      return parseInt(execMatches[execMatches.length - 1][1], 10);
    }
    var genericMatch = trace.match(/line (\d+)/i);
    return genericMatch ? parseInt(genericMatch[1], 10) : null;
  }

  function explainPythonError(rawTrace) {
    var trace = String(rawTrace || '').trim();
    var line = extractUserLine(trace);
    var lines = trace.split(/\r?\n/);
    var lastLine = lines[lines.length - 1] || '';

    var matchType = lastLine.match(/^([A-Za-z_][A-Za-z0-9_]*(?:Error|Exception)):\s*(.*)$/);
    var errorType = matchType ? matchType[1] : 'RuntimeError';
    var detail = matchType ? matchType[2] : lastLine;

    var summary = 'Terjadi kesalahan saat mengeksekusi kode Python.';
    var fix = 'Periksa kembali baris kode yang ditandai dan baca pesan error di bawah.';

    if (errorType === 'IndentationError' || errorType === 'TabError') {
      summary = 'Susunan spasi menjorok ke dalam (indentasi) tidak konsisten atau belum menjorok setelah tanda titik dua (:).';
      fix = 'Pastikan setiap blok setelah if, elif, else, for, while, def, atau class memakai 4 spasi secara konsisten tanpa mencampur Tab.';
    } else if (errorType === 'SyntaxError') {
      summary = 'Aturan penulisan sintaks Python belum tepat (' + detail + ').';
      if (/expected ':'/i.test(detail)) {
        fix = 'Tambahkan tanda titik dua (:) di akhir baris header if, elif, else, for, while, atau def.';
      } else if (/unterminated string/i.test(detail) || /EOL/i.test(detail)) {
        fix = 'Ada tanda kutip pembuka (" atau \') yang belum ditutup di baris tersebut.';
      } else if (/was never closed/i.test(detail) || /parenthesis/i.test(detail)) {
        fix = 'Periksa pasangan tanda kurung (), [], atau {} yang belum ditutup lengkap.';
      } else {
        fix = 'Periksa tanda kutip, tanda kurung, koma, atau titik dua pada baris yang disorot atau tepat satu baris di atasnya.';
      }
    } else if (errorType === 'NameError') {
      var nameMatch = detail.match(/name '([^']+)' is not defined/);
      var missingName = nameMatch ? nameMatch[1] : 'tersebut';
      summary = "Nama variabel atau fungsi '" + missingName + "' belum didefinisikan sebelum dipakai.";
      fix = "Cek ejaan huruf besar/kecil '" + missingName + "', atau pastikan variabel sudah diisi nilai terlebih dahulu. Jika maksudnya teks, bungkus dengan tanda kutip.";
    } else if (errorType === 'TypeError') {
      summary = 'Operasi atau pemanggilan fungsi memakai tipe data yang tidak cocok (' + detail + ').';
      if (/can only concatenate str/i.test(detail) || /unsupported operand type/i.test(detail)) {
        fix = 'Anda mencampur tipe berbeda (misalnya str dan int). Konversi dulu dengan str() atau int(), atau gunakan f-string.';
      } else if (/does not support item assignment/i.test(detail)) {
        fix = 'Tipe tersebut bersifat immutable (misalnya string atau tuple) sehingga elemennya tidak bisa diubah langsung dengan kurung siku.';
      } else if (/missing \d+ required positional argument/i.test(detail) || /takes \d+ positional/i.test(detail)) {
        fix = 'Jumlah argumen saat memanggil fungsi tidak sesuai dengan definisi parameternya (atau lupa parameter self pada method class).';
      } else {
        fix = 'Periksa tipe data variabel sebelum dioperasikan menggunakan type(...).';
      }
    } else if (errorType === 'IndexError') {
      summary = 'Indeks yang diakses melampaui panjang list/string atau berada di luar rentang.';
      fix = 'Ingat indeks Python dimulai dari 0 sampai len(data) - 1. Cek jumlah elemen dengan len().';
    } else if (errorType === 'KeyError') {
      summary = 'Kunci (key) ' + detail + ' tidak ditemukan di dalam dictionary.';
      fix = 'Pastikan ejaan key persis sama, atau gunakan method .get(key, default) agar aman jika key belum ada.';
    } else if (errorType === 'ZeroDivisionError') {
      summary = 'Program mencoba membagi angka dengan nol (0), yang secara matematis tidak terdefinisi.';
      fix = 'Pastikan penyebut bukan nol dengan pengecekan if pembagi != 0 atau tangani menggunakan try / except ZeroDivisionError.';
    } else if (errorType === 'ValueError') {
      summary = 'Tipe data sudah benar, tetapi nilainya tidak valid untuk operasi ini (' + detail + ').';
      fix = 'Misalnya saat mengubah huruf menjadi angka via int("abc"). Validasi isi input atau tangkap dengan try / except ValueError.';
    } else if (errorType === 'AttributeError') {
      summary = 'Objek tidak memiliki atribut atau method yang dipanggil (' + detail + ').';
      fix = 'Periksa nama method dan pastikan tipe objeknya sesuai (misalnya .append() hanya untuk list, bukan str atau None).';
    } else if (errorType === 'UnboundLocalError') {
      summary = 'Variabel lokal di dalam fungsi dibaca sebelum diberi nilai pada lingkup fungsi tersebut.';
      fix = 'Inisialisasi variabel di dalam fungsi sebelum dibaca, atau perhatikan aturan scope LEGB.';
    } else if (errorType === 'AssertionError') {
      summary = 'Output atau nilai variabel belum memenuhi syarat uji otomatis.';
      fix = 'Bandingkan nilai variabel dan hasil print() Anda dengan instruksi soal, termasuk huruf kapital dan spasi.';
    }

    return {
      errorType: errorType,
      line: line,
      summary: summary,
      fix: fix,
      raw: trace
    };
  }

  var api = {
    extractUserLine: extractUserLine,
    explainPythonError: explainPythonError
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = api;
  } else {
    global.ErrorExplainer = api;
  }
})(typeof window !== 'undefined' ? window : globalThis);
