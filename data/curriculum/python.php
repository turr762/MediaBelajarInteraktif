<?php
declare(strict_types=1);

/**
 * Kurikulum Python Inti mengacu pada Mark Lutz, "Learning Python, 4th Edition".
 * Pendekatan bottom-up: memahami objek, tipe, statement, fungsi, modul, kelas,
 * hingga eksepsi secara bertahap sebelum membangun proyek kompleks.
 */
return [
    'track_id' => 'python',
    'title' => 'Python Inti: Learning Python (4th Ed.)',
    'parts' => [
        [
            'id' => 'part-1',
            'number' => 'Part I',
            'title' => 'Getting Started: Cara Kerja Interpreter',
            'summary' => 'Memahami bagaimana Python mengompilasi kode menjadi bytecode, mengeksekusinya di PVM, serta kebiasaan menulis kode yang bersih.',
            'lessons' => [
                [
                    'id' => 'p1-interpreter',
                    'title' => '1.1 Interpreter, Bytecode, & Kode Bersih',
                    'duration' => '8 menit',
                    'concept_summary' => 'Python menerjemahkan kode sumber (.py) menjadi bytecode internal lalu mengeksekusinya di Python Virtual Machine (PVM).',
                    'explanation' => [
                        'Saat Anda menjalankan skrip Python, interpreter tidak langsung mengeksekusi teks mentah baris demi baris tanpa persiapan. Python mengompilasi kode menjadi bytecode (disimpan di __pycache__ sebagai .pyc untuk modul yang diimpor), lalu dijalankan oleh Python Virtual Machine (PVM).',
                        'Di mode interaktif (REPL), ekspresi seperti 2 ** 3 langsung menampilkan hasil (echo). Namun di dalam file skrip (.py), Anda wajib memakai fungsi print() agar hasilnya muncul di layar.',
                        'Fokus utama sejak awal adalah keterbacaan kode (readability): gunakan nama variabel yang jelas dan struktur sederhana daripada trik satu baris yang membingungkan.',
                    ],
                    'code_example' => <<<'PY'
# Di file skrip (.py), gunakan print() agar nilai tampil
nama_kelas = "X RPL 1"
total_siswa = 36
print("Kelas:", nama_kelas, "| Jumlah:", total_siswa)
PY,
                    'gotcha' => [
                        'title' => 'Gotcha Pemula: Expression Echo vs print() & Python 2.6 vs 3.x',
                        'body' => 'Menulis `2 + 5` saja di file skrip tidak mencetak apa-apa, berbeda dengan prompt interaktif (>>>). Selain itu, pada Python 2.6 dulu `print "Halo"` adalah statement tanpa tanda kurung, sedangkan pada Python 3.x modern `print("Halo")` adalah fungsi wajib bertanda kurung.',
                    ],
                    'quiz' => [
                        'question' => 'Mengapa menulis `10 * 4` tanpa `print()` di file `.py` tidak menampilkan hasil di konsol standar?',
                        'options' => [
                            'Karena perkalian hanya bekerja di mode interaktif',
                            'Karena di file skrip Python hanya menghitung ekspresi tanpa mencetak kecuali dipanggil dengan print()',
                            'Karena Python membutuhkan tanda titik koma (;) di akhir baris',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Echo otomatis hanya terjadi di prompt interaktif (REPL). Di dalam file skrip, ekspresi dievaluasi lalu dibuang jika tidak disimpan ke variabel atau dicetak dengan print().',
                    ],
                    'exercise' => [
                        'prompt' => 'Buat variabel `sekolah` berisi `"SMK Merdeka"` dan `tahun` berisi `2026`. Cetak persis teks `Belajar Python di SMK Merdeka 2026` menggunakan fungsi `print()`.',
                        'starter_code' => <<<'PY'
sekolah = "SMK Merdeka"
tahun = 2026
# Tulis perintah print() di bawah ini

PY,
                        'hints' => [
                            'Gunakan fungsi print() dengan menggabungkan teks pembuka dan kedua variabel yang sudah tersedia.',
                            'Anda bisa memisahkan argumen di print() memakai koma, misalnya print("Teks", variabel1, variabel2), atau memakai f-string.',
                            'Cek spasi dan huruf kapital: pastikan output persis `Belajar Python di SMK Merdeka 2026`.',
                        ],
                        'tests' => [
                            [
                                'label' => 'Variabel sekolah dan tahun bertipe benar',
                                'code' => "assert sekolah == 'SMK Merdeka' and tahun == 2026",
                            ],
                            [
                                'label' => 'Output layar sesuai target',
                                'code' => "assert _stdout.strip() == 'Belajar Python di SMK Merdeka 2026'",
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'id' => 'part-2',
            'number' => 'Part II',
            'title' => 'Types and Operations: Objek Inti Python',
            'summary' => 'Tipe data bawaan, dynamic typing (variabel sebagai referensi ke objek), mutability vs immutability, serta indexing dan slicing.',
            'lessons' => [
                [
                    'id' => 'p2-numbers-typing',
                    'title' => '2.1 Numbers, Dynamic Typing & Referensi Objek',
                    'duration' => '10 menit',
                    'concept_summary' => 'Di Python, tipe melekat pada objek di memori, bukan pada nama variabel. Pembagian `/` menghasilkan float, sedangkan `//` membulatkan ke bawah.',
                    'explanation' => [
                        'Python tidak memerlukan deklarasi tipe seperti `int x = 5`. Saat menulis `x = 5`, Python membuat objek integer `5` lalu menempelkan nama `x` sebagai referensi ke objek tersebut.',
                        'Jika dua variabel merujuk pada objek yang sama (shared reference), perubahan pada objek mutable akan terasa di kedua variabel, sedangkan objek immutable (angka, string, tuple) selalu membuat objek baru saat nilainya diubah.',
                        'Untuk operasi angka: `/` melakukan pembagian asli (true division, menghasilkan float), `//` melakukan floor division, `%` menghitung sisa bagi, dan `**` untuk pangkat.',
                    ],
                    'code_example' => <<<'PY'
a = 7
b = 2
print("True division:", a / b)   # 3.5
print("Floor division:", a // b) # 3
print("Pangkat:", a ** b)        # 49
PY,
                    'gotcha' => [
                        'title' => 'Gotcha: Pembagian `/` di Python 2.6 vs 3.x & Presisi Float',
                        'body' => 'Di Python 2.6, `7 / 2` menghasilkan `3` (memotong desimal). Di Python 3.x modern, `7 / 2` selalu menghasilkan `3.5`. Gunakan `//` bila Anda memang ingin hasil bilangan bulat.',
                    ],
                    'quiz' => [
                        'question' => 'Apa tipe data hasil dari ekspresi `10 / 2` di Python 3.x?',
                        'options' => [
                            'int (bilangan bulat: 5)',
                            'float (bilangan desimal: 5.0)',
                            'str (teks: "5")',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Operator `/` pada Python 3 selalu melakukan true division dan mengembalikan `float`, meskipun habis dibagi.',
                    ],
                    'exercise' => [
                        'prompt' => 'Diketahui `total_detik = 135`. Hitung `menit` (pembagian bulat dengan 60) dan `sisa_detik` (sisa bagi dengan 60), lalu cetak dengan format `2 menit 15 detik`.',
                        'starter_code' => <<<'PY'
total_detik = 135
menit = 0
sisa_detik = 0
# Hitung menit dan sisa_detik di sini

print(f"{menit} menit {sisa_detik} detik")
PY,
                        'hints' => [
                            'Ingat dua operator aritmetika bilangan bulat: floor division (`//`) dan modulo (`%`).',
                            'Gunakan `total_detik // 60` untuk mendapat jumlah menit utuh, dan `total_detik % 60` untuk sisanya.',
                            'Pastikan `menit` bernilai `2` dan `sisa_detik` bernilai `15` sebelum baris `print()`.',
                        ],
                        'tests' => [
                            [
                                'label' => 'Nilai menit == 2 dan sisa_detik == 15',
                                'code' => "assert menit == 2 and sisa_detik == 15",
                            ],
                            [
                                'label' => 'Output tercetak: 2 menit 15 detik',
                                'code' => "assert _stdout.strip() == '2 menit 15 detik'",
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'p2-strings-lists',
                    'title' => '2.2 Strings (Immutable) vs Lists (Mutable) & Slicing',
                    'duration' => '12 menit',
                    'concept_summary' => 'String adalah urutan karakter yang immutable (tidak bisa diubah di tempat), sedangkan List adalah urutan serbaguna yang mutable.',
                    'explanation' => [
                        'Baik String maupun List adalah tipe urutan (sequence) yang mendukung indexing (`s[0]`, `s[-1]`) dan slicing (`s[awal:batas]`). Batas akhir slice tidak ikut diambil.',
                        'Perbedaan mendasarnya adalah mutability: `teks[0] = "A"` akan memicu `TypeError` karena string bersifat immutable. Untuk mengubah teks, gunakan method seperti `.replace()` atau slicing yang menghasilkan string baru.',
                        'Sebaliknya, List bersifat mutable: Anda bisa mengubah elemen langsung (`daftar[0] = 99`), menambah dengan `.append()`, atau menghapus dengan `.pop()`.',
                    ],
                    'code_example' => <<<'PY'
kode = "SMK-RPL-01"
print(kode[:3])          # 'SMK'
print(kode[-2:])         # '01'

nilai = [75, 80, 85]
nilai.append(90)
nilai[0] = 78
print(nilai)             # [78, 80, 85, 90]
PY,
                    'gotcha' => [
                        'title' => 'Gotcha: Shared Reference pada List (b = a vs b = a.copy())',
                        'body' => 'Menulis `b = a` tidak menyalin list, melainkan membuat dua nama menunjuk list yang sama! Mengubah `b.append(4)` ikut mengubah `a`. Gunakan `b = a[:]` atau `a.copy()` jika butuh salinan terpisah.',
                    ],
                    'quiz' => [
                        'question' => 'Jika `kata = "Python"`, apa hasil dari `kata[1:4]`?',
                        'options' => [
                            '"Pyt"',
                            '"yth"',
                            '"ytho"',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Indeks dimulai dari 0: indeks 1 adalah "y", 2 adalah "t", 3 adalah "h", dan indeks 4 ("o") tidak diikutsertakan.',
                    ],
                    'exercise' => [
                        'prompt' => 'Diberikan `judul = "belajar python"`. Buat `judul_rapi` dalam huruf kapital awal tiap kata (`"Belajar Python"`). Lalu pada list `angka = [10, 20, 30]`, ubah elemen indeks ke-1 menjadi `25` dan tambahkan `40` ke akhir list.',
                        'starter_code' => <<<'PY'
judul = "belajar python"
judul_rapi = ""
angka = [10, 20, 30]
# Lengkapi kode Anda di bawah ini

PY,
                        'hints' => [
                            'String memiliki method bawaan untuk mengubah tiap awal kata menjadi huruf kapital (`.title()`).',
                            'Untuk list `angka`, ubah langsung indeks ke-1 dengan assignment `angka[1] = ...`, lalu panggil `.append(...)`.',
                            'Jangan lupa simpan hasil method string ke variabel `judul_rapi` karena string bersifat immutable.',
                        ],
                        'tests' => [
                            [
                                'label' => 'judul_rapi bernilai "Belajar Python"',
                                'code' => "assert judul_rapi == 'Belajar Python'",
                            ],
                            [
                                'label' => 'List angka menjadi [10, 25, 30, 40]',
                                'code' => "assert angka == [10, 25, 30, 40]",
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'p2-dicts-tuples-sets',
                    'title' => '2.3 Dictionaries, Tuples, Sets, & None',
                    'duration' => '11 menit',
                    'concept_summary' => 'Dictionary menyimpan pasangan key-value (mapping), Tuple adalah urutan immutable, Set menyimpan elemen unik, dan None menandai nilai kosong.',
                    'explanation' => [
                        'Jika List diakses lewat posisi angka (`[0]`), Dictionary diakses lewat kunci bermakna (`siswa["nama"]`). Pencarian di Dictionary dan Set sangat cepat karena memakai tabel hash.',
                        'Tuple ditulis dengan tanda kurung `()` dan tidak dapat diubah setelah dibuat, cocok untuk data tetap seperti koordinat atau kembalian fungsi multi-nilai.',
                        'Set ditulis dengan `{1, 2, 3}` (atau `set()` untuk himpunan kosong, BUKAN `{}` karena `{}` adalah dictionary kosong!) dan otomatis membuang duplikat.',
                    ],
                    'code_example' => <<<'PY'
profil = {"nama": "Dina", "jurusan": "TKJ"}
profil["angkatan"] = 2026
print(profil.get("nilai", 0))  # Aman jika key belum ada

hari = ("Senin", "Selasa", "Rabu")
unik = set([1, 2, 2, 3])       # {1, 2, 3}
PY,
                    'gotcha' => [
                        'title' => 'Gotcha: Tuple 1 Elemen & `{}` Kosong',
                        'body' => '`(5)` bukan tuple, melainkan angka `5` biasa! Tuple satu elemen wajib memakai koma: `(5,)`. Selain itu, `{}` selalu membuat dictionary kosong; untuk set kosong tulis `set()`.',
                    ],
                    'quiz' => [
                        'question' => 'Bagaimana cara aman mengambil nilai kunci `"skor"` dari dictionary `data` tanpa error `KeyError` jika kuncinya tidak ada?',
                        'options' => [
                            'data["skor"]',
                            'data.get("skor", 0)',
                            'data.find("skor")',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Method `.get(key, default)` mengembalikan nilai default (misalnya `0` atau `None`) alih-alih melempar `KeyError` saat key belum terdaftar.',
                    ],
                    'exercise' => [
                        'prompt' => 'Buat dictionary `produk` dengan key `"nama"` bernilai `"Keyboard"` dan `"stok"` bernilai `15`. Kurangi `"stok"` sebanyak `3`, lalu buat variabel `kategori_unik` berupa `set` dari list `["alat", "kabel", "alat"]`.',
                        'starter_code' => <<<'PY'
produk = {"nama": "Keyboard", "stok": 15}
# Kurangi stok sebanyak 3 dan buat set kategori_unik
raw_kategori = ["alat", "kabel", "alat"]
kategori_unik = None
PY,
                        'hints' => [
                            'Gunakan `produk["stok"] = produk["stok"] - 3` atau operator `produk["stok"] -= 3`.',
                            'Konversi list ke set memakai fungsi bawaan `set(...)`.',
                            'Pastikan `produk["stok"]` menjadi `12` dan `kategori_unik` bertipe `set`.',
                        ],
                        'tests' => [
                            [
                                'label' => 'Stok produk berkurang menjadi 12',
                                'code' => "assert isinstance(produk, dict) and produk.get('stok') == 12 and produk.get('nama') == 'Keyboard'",
                            ],
                            [
                                'label' => 'kategori_unik berisi {"alat", "kabel"}',
                                'code' => "assert isinstance(kategori_unik, set) and kategori_unik == {'alat', 'kabel'}",
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'id' => 'part-3',
            'number' => 'Part III',
            'title' => 'Statements and Syntax: Alur & Pengulangan',
            'summary' => 'Aturan indentasi Python, percabangan if/elif/else, unpacking, loop while/for, list comprehension, dan dokumentasi kode.',
            'lessons' => [
                [
                    'id' => 'p3-if-indentation',
                    'title' => '3.1 Percabangan if/elif/else & Aturan Indentasi',
                    'duration' => '10 menit',
                    'concept_summary' => 'Python memakai indentasi (4 spasi) dan titik dua (`:`) sebagai penanda blok kode, bukan kurung kurawal `{}`.',
                    'explanation' => [
                        'Aturan sintaks paling khas di Python adalah blok kode ditentukan oleh konsistensi spasi menjorok ke dalam (standar PEP 8: 4 spasi). Setiap header majemuk (`if`, `elif`, `else`, `for`, `while`, `def`) wajib diakhiri tanda titik dua `:`.',
                        'Percabangan dievaluasi dari atas ke bawah: begitu satu kondisi bernilai True (atau truthy), cabang di bawahnya dilewati.',
                        'Di Python, nilai kosong seperti `0`, `""`, `[]`, `{}`, dan `None` dianggap False dalam pengujian kondisi (falsy).',
                    ],
                    'code_example' => <<<'PY'
nilai = 82
if nilai >= 85:
    predikat = "A"
elif nilai >= 75:
    predikat = "B"
else:
    predikat = "C"
print(predikat)
PY,
                    'gotcha' => [
                        'title' => 'Gotcha: Mencampur Tab & Spasi + Tanda `=` vs `==`',
                        'body' => 'Mencampur karakter Tab dan Spasi memicu `TabError`/`IndentationError`. Selalu pakai 4 spasi. Ingat juga `=` adalah assignment (mengisi nilai), sedangkan `==` adalah perbandingan kesamaan.',
                    ],
                    'quiz' => [
                        'question' => 'Simbol apa yang wajib ada di akhir baris kondisi `if x > 10` sebelum masuk ke blok berindentasi?',
                        'options' => [
                            'Titik koma (;)',
                            'Titik dua (:)',
                            'Kurung kurawal buka ({)',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Semua pernyataan majemuk Python (compound statements) wajib diakhiri tanda titik dua `:` sebelum blok indentasi dimulai.',
                    ],
                    'exercise' => [
                        'prompt' => 'Diberikan variabel `jam = 14`. Tulis percabangan `if/elif/else` untuk mengisi variabel `sapaan`: `"Pagi"` jika `jam < 11`, `"Siang"` jika `jam < 15`, `"Sore"` jika `jam < 18`, dan `"Malam"` untuk lainnya.',
                        'starter_code' => <<<'PY'
jam = 14
sapaan = ""
# Tulis percabangan if / elif / else di bawah ini

PY,
                        'hints' => [
                            'Mulai dengan `if jam < 11:`, lalu beri indentasi 4 spasi untuk `sapaan = "Pagi"`.',
                            'Lanjutkan dengan `elif jam < 15:`, `elif jam < 18:`, dan akhiri dengan `else:`.',
                            'Periksa penulisan huruf kapital pada `"Pagi"`, `"Siang"`, `"Sore"`, dan `"Malam"`.',
                        ],
                        'tests' => [
                            [
                                'label' => 'Untuk jam = 14, sapaan bernilai "Siang"',
                                'code' => "assert sapaan == 'Siang'",
                            ],
                            [
                                'label' => 'Kode memakai struktur if dan elif dengan benar',
                                'code' => "assert 'elif' in _student_code and 'else' in _student_code",
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'p3-loops-comprehensions',
                    'title' => '3.2 Loop for/while, Unpacking, & List Comprehension',
                    'duration' => '12 menit',
                    'concept_summary' => 'Loop `for` mengiterasi objek iterable, sequence unpacking memecah isi koleksi ke beberapa variabel, dan list comprehension membangun list secara ringkas.',
                    'explanation' => [
                        'Loop `for` di Python bekerja langsung pada elemen koleksi (`for item in daftar:`), tidak perlu mengelola indeks manual kecuali membutuhkan `enumerate()` atau `range()`.',
                        'Sequence unpacking mempermudah penukaran atau pembacaan pasangan data, misalnya `nama, nilai = ("Budi", 88)` atau unpacking bertanda bintang `awal, *tengah, akhir = [1, 2, 3, 4]`.',
                        'List comprehension `[x * 2 for x in angka if x > 0]` sering lebih cepat dan lebih bersih daripada membuat list kosong lalu `.append()` di dalam loop.',
                    ],
                    'code_example' => <<<'PY'
angka = [1, 2, 3, 4, 5]
kuadrat_genap = [x ** 2 for x in angka if x % 2 == 0]
print(kuadrat_genap)  # [4, 16]

paket = [("Ani", 90), ("Budi", 84)]
for nama, skor in paket:
    print(nama, "->", skor)
PY,
                    'gotcha' => [
                        'title' => 'Gotcha: Mengubah List Saat Sedang Di-loop & `range()` di Python 3',
                        'body' => 'Jangan memanggil `.remove()` atau `.append()` pada list yang sedang diiterasi `for` karena indeks akan bergeser. Gunakan salinan `daftar[:]` atau buat list baru dengan comprehension. Di Python 3, `range()` mengembalikan objek iterator hemat memori, bukan list langsung.',
                    ],
                    'quiz' => [
                        'question' => 'Apa hasil dari `[n * 10 for n in [1, 2, 3] if n != 2]`?',
                        'options' => [
                            '[10, 20, 30]',
                            '[10, 30]',
                            '[20]',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Klausa `if n != 2` menyaring elemen `2`, sehingga hanya `1` dan `3` yang dikalikan 10.',
                    ],
                    'exercise' => [
                        'prompt' => 'Diberikan `nilai_siswa = [55, 78, 82, 64, 90]`. Gunakan list comprehension (atau loop) untuk menghasilkan variabel `lulus` berisi hanya nilai yang `>= 75`.',
                        'starter_code' => <<<'PY'
nilai_siswa = [55, 78, 82, 64, 90]
# Buat variabel lulus berisi nilai >= 75
lulus = []
PY,
                        'hints' => [
                            'Dengan list comprehension: `[n for n in nilai_siswa if ...]`',
                            'Kondisi penyaringnya adalah `n >= 75`.',
                            'Hasil akhirnya harus berupa list `[78, 82, 90]`.',
                        ],
                        'tests' => [
                            [
                                'label' => 'Variabel lulus berisi [78, 82, 90]',
                                'code' => "assert lulus == [78, 82, 90]",
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'id' => 'part-4',
            'number' => 'Part IV',
            'title' => 'Functions: Modularitas, Scope LEGB & Argumen',
            'summary' => 'Mendefinisikan fungsi dengan def, aturan pencarian nama LEGB, jenis argumen, lambda, dan jebakan mutable default arguments.',
            'lessons' => [
                [
                    'id' => 'p4-def-legb',
                    'title' => '4.1 def, Polymorphism, & Aturan Scope LEGB',
                    'duration' => '11 menit',
                    'concept_summary' => 'Fungsi dibuat saat runtime oleh `def`. Pencarian nama mengikuti urutan Local -> Enclosing -> Global -> Built-in (LEGB).',
                    'explanation' => [
                        'Statement `def` menciptakan objek fungsi dan mengikatnya ke sebuah nama. Karena Python bertipe dinamis, fungsi yang sama bisa bekerja pada berbagai tipe data (polymorphism) selama operasi di dalamnya didukung.',
                        'Saat variabel dibaca di dalam fungsi, Python mencari berurutan di: (L) Local fungsi itu, (E) Enclosing fungsi pembungkus, (G) Global tingkat modul, dan (B) Built-in bawaan Python (`len`, `print`, dll).',
                        'Selalu gunakan `return` untuk mengirim hasil perhitungan ke pemanggil, dan tulis docstring `"""..."""` di baris pertama fungsi untuk dokumentasi `help()`.',
                    ],
                    'code_example' => <<<'PY'
def hitung_luas(panjang, lebar):
    """Mengembalikan luas persegi panjang."""
    return panjang * lebar

print(hitung_luas(5, 3))    # 15
print(hitung_luas("Hi", 3)) # 'HiHiHi' (polymorphism!)
PY,
                    'gotcha' => [
                        'title' => 'Gotcha: Fungsi Tanpa `return` & Variabel Lokal Bayangan',
                        'body' => 'Jika Anda lupa menulis `return` dan hanya menulis `print()`, fungsi mengembalikan `None`. Selain itu, jika Anda melakukan assignment `x = 10` di dalam fungsi, Python menganggap `x` lokal meskipun ada `x` global, sehingga membaca `x` sebelum baris assignment akan memicu `UnboundLocalError`.',
                    ],
                    'quiz' => [
                        'question' => 'Dalam aturan LEGB, apa arti huruf E?',
                        'options' => [
                            'External (dari file lain)',
                            'Enclosing (lingkup fungsi pembungkus pada fungsi bersarang)',
                            'Environment (variabel sistem operasi)',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'E adalah Enclosing function locals, yaitu ruang lingkup fungsi luar saat Anda mendefinisikan fungsi di dalam fungsi.',
                    ],
                    'exercise' => [
                        'prompt' => 'Tulis fungsi `cek_kelulusan(nilai, kkm=75)` yang mengembalikan string `"Lulus"` jika `nilai >= kkm`, atau `"Remedial"` jika di bawah `kkm`.',
                        'starter_code' => <<<'PY'
# Definisikan fungsi cek_kelulusan di bawah ini

PY,
                        'hints' => [
                            'Gunakan header `def cek_kelulusan(nilai, kkm=75):` agar `kkm` punya nilai default 75.',
                            'Gunakan `if nilai >= kkm:` diikuti `return "Lulus"`, dan `else: return "Remedial"`.',
                            'Pastikan memakai `return`, bukan hanya `print()`.',
                        ],
                        'tests' => [
                            [
                                'label' => 'cek_kelulusan(80) == "Lulus"',
                                'code' => "assert cek_kelulusan(80) == 'Lulus'",
                            ],
                            [
                                'label' => 'cek_kelulusan(70) == "Remedial"',
                                'code' => "assert cek_kelulusan(70) == 'Remedial'",
                            ],
                            [
                                'label' => 'Parameter default kkm bisa ditimpa: cek_kelulusan(78, 80) == "Remedial"',
                                'code' => "assert cek_kelulusan(78, 80) == 'Remedial'",
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'p4-args-gotchas',
                    'title' => '4.2 Argumen (*args, **kwargs), Lambda & Jebakan Default Mutable',
                    'duration' => '12 menit',
                    'concept_summary' => 'Memahami pengiriman argumen posisi/keyword, fungsi anonim `lambda`, dan mengapa default parameter tidak boleh berupa list/dict langsung.',
                    'explanation' => [
                        'Python mendukung argumen posisional, keyword (`f(nama="Eka")`), default (`def f(a=1):`), serta jumlah tak terbatas via `*args` (mengumpulkan tuple) dan `**kwargs` (mengumpulkan dictionary).',
                        'Ekspresi `lambda` membuat fungsi ringkas satu ekspresi tanpa nama, berguna untuk callback pendek seperti `sorted(daftar, key=lambda item: item[1])`.',
                        'Aturan emas dari *Learning Python*: argumen default dievaluasi HANYA SEKALI saat `def` dijalankan, bukan setiap kali fungsi dipanggil!',
                    ],
                    'code_example' => <<<'PY'
# POLA AMAN untuk default list:
def tambah_catatan(item, daftar=None):
    if daftar is None:
        daftar = []
    daftar.append(item)
    return daftar

print(tambah_catatan("A"))  # ['A']
print(tambah_catatan("B"))  # ['B']
PY,
                    'gotcha' => [
                        'title' => 'Gotcha Klasik: `def f(x=[]):` (Mutable Default Argument)',
                        'body' => 'Jika Anda menulis `def tambah(x, daftar=[]):`, list `[]` yang sama akan terus dipakai ulang di pemanggilan berikutnya sehingga data lama ikut menumpuk! Selalu gunakan `daftar=None` lalu buat `daftar = []` di dalam tubuh fungsi.',
                    ],
                    'quiz' => [
                        'question' => 'Kapan nilai argumen default pada fungsi `def simpan(data=[]):` dibuat oleh Python?',
                        'options' => [
                            'Setiap kali fungsi `simpan()` dipanggil',
                            'Hanya sekali saat statement `def` dieksekusi pertama kali',
                            'Saat program selesai berjalan',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Objek default dibuat sekali waktu definisi fungsi (`def`), sehingga objek mutable seperti `[]` akan berbagi state antar pemanggilan.',
                    ],
                    'exercise' => [
                        'prompt' => 'Perbaiki fungsi `masukkan_antrean(nama, antrean=...)` agar aman (tidak membocorkan list antar pemanggilan jika `antrean` tidak dikirim) dan mengembalikan list `antrean` yang sudah ditambah `nama`.',
                        'starter_code' => <<<'PY'
def masukkan_antrean(nama, antrean=[]):
    # Perbaiki pola default mutable ini agar aman!
    antrean.append(nama)
    return antrean
PY,
                        'hints' => [
                            'Ubah nilai default `antrean=[]` menjadi `antrean=None`.',
                            'Di baris pertama dalam fungsi, cek `if antrean is None:` lalu isi `antrean = []`.',
                            'Pastikan pemanggilan `masukkan_antrean("Ali")` diikuti `masukkan_antrean("Budi")` masing-masing mengembalikan list berisi 1 elemen.',
                        ],
                        'tests' => [
                            [
                                'label' => 'Pemanggilan pertama menghasilkan ["Ali"]',
                                'code' => "assert masukkan_antrean('Ali') == ['Ali']",
                            ],
                            [
                                'label' => 'Pemanggilan kedua tanpa argumen list tetap terpisah: ["Budi"]',
                                'code' => "assert masukkan_antrean('Budi') == ['Budi']",
                            ],
                            [
                                'label' => 'Jika list dikirim eksplisit, elemen ditambahkan ke list tersebut',
                                'code' => "buf = ['X']; assert masukkan_antrean('Y', buf) == ['X', 'Y']",
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'id' => 'part-5',
            'number' => 'Part V',
            'title' => 'Modules: Organisasi Program & Namespaces',
            'summary' => 'Cara import bekerja, namespace modul, struktur paket (__init__.py), dan pola __name__ == "__main__".',
            'lessons' => [
                [
                    'id' => 'p5-modules-main',
                    'title' => '5.1 Import, Namespace, Paket & `__name__ == "__main__"`',
                    'duration' => '10 menit',
                    'concept_summary' => 'Setiap file `.py` adalah modul sekaligus namespace terpisah. `import` hanya mengeksekusi file sekali lalu menyimpannya di `sys.modules`.',
                    'explanation' => [
                        'Saat `import math` dijalankan, Python mencari modul di `sys.path`, mengompilasi jika perlu, lalu menjalankan kode dari atas ke bawah satu kali. Untuk mengakses isinya digunakan notasi titik (`math.sqrt(16)`).',
                        'Menulis `from modul import *` tidak disarankan di proyek nyata karena mencemari namespace dan menyulitkan pelacakan asal variabel.',
                        'Blok `if __name__ == "__main__":` dipakai agar bagian uji coba atau skrip utama hanya berjalan saat file dieksekusi langsung, bukan saat di-import oleh file lain.',
                    ],
                    'code_example' => <<<'PY'
import math

def keliling_lingkaran(r):
    return round(2 * math.pi * r, 2)

if __name__ == "__main__":
    print(keliling_lingkaran(7))
PY,
                    'gotcha' => [
                        'title' => 'Gotcha: Nama File Menabrak Modul Standar (Shadowing)',
                        'body' => 'Jangan pernah menamai file Anda `math.py`, `random.py`, atau `json.py`! Python mencari direktori kerja dulu sebelum pustaka standar, sehingga `import random` akan mengimpor file Anda sendiri dan menyebabkan `AttributeError`.',
                    ],
                    'quiz' => [
                        'question' => 'Apa nilai variabel `__name__` di dalam file `alat.py` ketika file lain menjalankan `import alat`?',
                        'options' => [
                            '"__main__"',
                            '"alat"',
                            'None',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Saat diimpor sebagai modul, `__name__` bernilai nama modul tersebut (`"alat"`), bukan `"__main__"`.',
                    ],
                    'exercise' => [
                        'prompt' => 'Impor modul standar `math`, lalu buat fungsi `luas_lingkaran(r)` yang mengembalikan `round(math.pi * (r ** 2), 2)`.',
                        'starter_code' => <<<'PY'
# Impor modul math dan buat fungsi luas_lingkaran(r)

PY,
                        'hints' => [
                            'Awali dengan `import math` di baris paling atas.',
                            'Di dalam `def luas_lingkaran(r):`, hitung `math.pi * (r ** 2)` dan bungkus dengan `round(..., 2)`.',
                            'Jangan lupa keyword `return`.',
                        ],
                        'tests' => [
                            [
                                'label' => 'luas_lingkaran(7) mengembalikan 153.94',
                                'code' => "assert luas_lingkaran(7) == 153.94",
                            ],
                            [
                                'label' => 'luas_lingkaran(10) mengembalikan 314.16',
                                'code' => "assert luas_lingkaran(10) == 314.16",
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'id' => 'part-6',
            'number' => 'Part VI',
            'title' => 'Classes and OOP: Pemodelan Objek',
            'summary' => 'Membuat class & instance, konstruktor __init__, inheritance (pewarisan), operator overloading dasar, serta kapan memakai class vs dict.',
            'lessons' => [
                [
                    'id' => 'p6-classes-inheritance',
                    'title' => '6.1 Class, Instance, Inheritance & `__str__`',
                    'duration' => '13 menit',
                    'concept_summary' => 'Class adalah pabrik pembentuk objek (instance) yang menyatukan data (atribut) dan perilaku (method), serta mendukung pewarisan untuk menghindari duplikasi kode.',
                    'explanation' => [
                        'Jika data hanya berupa rekaman pasif tanpa perilaku khusus, `dict` sudah cukup. Gunakan `class` ketika Anda butuh banyak objek dengan struktur sama yang memiliki method terikat pada datanya.',
                        'Method `__init__(self, ...)` otomatis dipanggil setiap kali instance baru dibuat. Parameter `self` selalu merujuk pada objek instance yang sedang diproses.',
                        'Pewarisan (`class SiswaMagang(Siswa):`) memungkinkan subclass mewarisi atribut/method dari superclass dan menimpa (override) atau memperluasnya memakai `super().__init__(...)`. Operator overloading seperti `__str__` mengatur tampilan saat objek dicetak.',
                    ],
                    'code_example' => <<<'PY'
class Siswa:
    def __init__(self, nama, nilai):
        self.nama = nama
        self.nilai = nilai

    def __str__(self):
        return f"{self.nama}: {self.nilai}"

s1 = Siswa("Raka", 88)
print(s1)
PY,
                    'gotcha' => [
                        'title' => 'Gotcha: Lupa Parameter `self` & Atribut Class vs Instance',
                        'body' => 'Setiap method biasa di dalam `class` wajib menerima `self` sebagai parameter pertama. Selain itu, menaruh list langsung di tubuh `class` (bukan di `self.daftar` di dalam `__init__`) membuatnya dibagi bersama oleh SEMUA instance!',
                    ],
                    'quiz' => [
                        'question' => 'Fungsi khusus apa yang dipanggil otomatis oleh Python untuk menginisialisasi atribut awal saat membuat objek `Akun("Budi")`?',
                        'options' => [
                            '__main__',
                            '__init__',
                            '__str__',
                        ],
                        'correct_index' => 1,
                        'explanation' => '`__init__` adalah konstruktor inisialisasi instance yang dijalankan otomatis segera setelah objek dibuat.',
                    ],
                    'exercise' => [
                        'prompt' => 'Buat `class Rekening` dengan `__init__(self, pemilik, saldo=0)` yang menyimpan `self.pemilik` dan `self.saldo`. Tambahkan method `setor(self, jumlah)` untuk menambah `self.saldo` lalu mengembalikan `self.saldo`.',
                        'starter_code' => <<<'PY'
class Rekening:
    # Tulis __init__ dan method setor di sini
    pass
PY,
                        'hints' => [
                            'Ganti `pass` dengan `def __init__(self, pemilik, saldo=0):` lalu isi `self.pemilik = pemilik` dan `self.saldo = saldo`.',
                            'Buat method `def setor(self, jumlah):` di dalam `class Rekening` (perhatikan indentasinya sejajar dengan `__init__`).',
                            'Di dalam `setor`, tambahkan `self.saldo += jumlah` lalu `return self.saldo`.',
                        ],
                        'tests' => [
                            [
                                'label' => 'Inisialisasi Rekening("Sari", 50000) menyimpan pemilik dan saldo',
                                'code' => "r = Rekening('Sari', 50000); assert r.pemilik == 'Sari' and r.saldo == 50000",
                            ],
                            [
                                'label' => 'Saldo default bernilai 0 jika tidak diisi',
                                'code' => "r0 = Rekening('Adi'); assert r0.saldo == 0",
                            ],
                            [
                                'label' => 'Method setor(25000) menambah saldo dan mengembalikannya',
                                'code' => "r = Rekening('Sari', 50000); res = r.setor(25000); assert res == 75000 and r.saldo == 75000",
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'id' => 'part-7',
            'number' => 'Part VII',
            'title' => 'Exceptions & Tools: Menangani Error dengan Rapi',
            'summary' => 'Blok try/except/else/finally, membaca traceback dari bawah ke atas, serta menghindari jebakan except kosong.',
            'lessons' => [
                [
                    'id' => 'p7-try-except-traceback',
                    'title' => '7.1 try/except/else/finally & Membaca Traceback',
                    'duration' => '11 menit',
                    'concept_summary' => 'Exception menangani kondisi error runtime secara terkontrol tanpa menghentikan program mendadak. Traceback dibaca dari baris paling bawah.',
                    'explanation' => [
                        'Saat membaca traceback Python, fokuslah pada baris paling bawah terlebih dahulu: di sana tertera jenis error (misalnya `ZeroDivisionError` atau `ValueError`) dan pesan penyebabnya, lalu lihat nomor baris di atasnya.',
                        'Blok `try` membungkus kode yang rawan gagal, `except TipeError:` menangani kegagalan spesifik, `else:` berjalan hanya jika `try` sukses tanpa error, dan `finally:` selalu berjalan untuk pembersihan sumber daya.',
                        'Menangkap eksepsi spesifik jauh lebih aman daripada `except:` kosong, karena `except:` kosong bisa menyembunyikan bug salah ketik nama variabel (`NameError`).',
                    ],
                    'code_example' => <<<'PY'
def bagi_aman(a, b):
    try:
        hasil = a / b
    except ZeroDivisionError:
        return "Tidak bisa membagi dengan nol"
    else:
        return hasil

print(bagi_aman(10, 0))
PY,
                    'gotcha' => [
                        'title' => 'Gotcha: `except:` Kosong & Sintaks `except E, e` di Python 2.6',
                        'body' => 'Jangan menulis `except:` tanpa menyebut nama error! Selain itu, sintaks lama Python 2.6 `except ValueError, e:` sudah dihapus di Python 3; selalu gunakan `except ValueError as e:`.',
                    ],
                    'quiz' => [
                        'question' => 'Bagian mana pada blok `try / except / else / finally` yang DIJAMIN selalu dieksekusi baik terjadi error maupun tidak?',
                        'options' => [
                            'Blok else',
                            'Blok except',
                            'Blok finally',
                        ],
                        'correct_index' => 2,
                        'explanation' => 'Blok `finally` selalu dijalankan di akhir untuk tugas pembersihan (seperti menutup file/koneksi), terlepas dari berhasil atau gagalnya blok `try`.',
                    ],
                    'exercise' => [
                        'prompt' => 'Tulis fungsi `ubah_ke_int(teks)` memakai `try / except ValueError:` agar mengembalikan integer `int(teks)` jika valid, atau mengembalikan `None` jika `teks` tidak bisa dikonversi menjadi angka.',
                        'starter_code' => <<<'PY'
def ubah_ke_int(teks):
    # Gunakan try dan except ValueError
    pass
PY,
                        'hints' => [
                            'Di dalam `try:`, kembalikan `int(teks)`.',
                            'Di dalam `except ValueError:`, kembalikan `None`.',
                            'Pastikan tidak memakai `except:` kosong agar bug lain tidak tertutupi.',
                        ],
                        'tests' => [
                            [
                                'label' => 'ubah_ke_int("42") == 42',
                                'code' => "assert ubah_ke_int('42') == 42",
                            ],
                            [
                                'label' => 'ubah_ke_int("abc") is None',
                                'code' => "assert ubah_ke_int('abc') is None",
                            ],
                            [
                                'label' => 'Kode menangkap ValueError secara eksplisit',
                                'code' => "assert 'ValueError' in _student_code",
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'id' => 'part-8',
            'number' => 'Part VIII',
            'title' => 'Pengayaan Lanjutan (Opsional): Unicode & Decorators',
            'summary' => 'Perbedaan str (Unicode) vs bytes, serta cara kerja @decorator untuk membungkus perilaku fungsi.',
            'optional' => true,
            'lessons' => [
                [
                    'id' => 'p8-decorators-unicode',
                    'title' => '8.1 Pengenalan @Decorator & Teks Unicode vs Bytes',
                    'duration' => '10 menit',
                    'concept_summary' => 'Di Python 3, `str` menyimpan teks Unicode sedangkan `bytes` menyimpan data biner mentah. Decorator `@` adalah sintaks ringkas pembungkus fungsi.',
                    'explanation' => [
                        'Pada Python 3.x, semua teks literal `"Halo"` adalah objek `str` berbasis Unicode (aman untuk aksara Indonesia, simbol matematika, dll). Untuk mengirim data lewat jaringan atau file biner, gunakan `.encode("utf-8")` menjadi `bytes` dan `.decode("utf-8")` untuk kembali ke `str`.',
                        'Decorator adalah fungsi yang menerima fungsi lain dan mengembalikan fungsi pembungkus (wrapper). Penulisan `@log_panggilan` di atas `def sapa():` identik dengan `sapa = log_panggilan(sapa)`.',
                        'Modul pengayaan ini bersifat opsional setelah Anda menguasai Part I sampai VII.',
                    ],
                    'code_example' => <<<'PY'
teks = "SMK Bisa"
data_biner = teks.encode("utf-8")
print(type(data_biner), data_biner)

def huruf_besar(fn):
    def wrapper(nama):
        return fn(nama).upper()
    return wrapper

@huruf_besar
def salam(nama):
    return f"halo {nama}"

print(salam("rani"))  # HALO RANI
PY,
                    'gotcha' => [
                        'title' => 'Gotcha: Mencampur `str` dan `bytes` di Python 3.x',
                        'body' => 'Python 2.6 sering mencampur string biasa dan byte secara diam-diam yang berujung `UnicodeDecodeError`. Di Python 3, `b"abc" + "def"` langsung ditolak (`TypeError`): Anda harus menyamakan tipenya terlebih dahulu.',
                    ],
                    'quiz' => [
                        'question' => 'Penulisan `@dekor` tepat di atas `def proses():` setara dengan pernyataan apa?',
                        'options' => [
                            'proses = dekor(proses)',
                            'dekor = proses()',
                            'import dekor as proses',
                        ],
                        'correct_index' => 0,
                        'explanation' => 'Decorator meneruskan fungsi di bawahnya sebagai argumen ke fungsi decorator lalu mengikat ulang namanya ke hasil return.',
                    ],
                    'exercise' => [
                        'prompt' => 'Lengkapi decorator `tanda_seru(fn)` agar membungkus fungsi tanpa argumen dan mengembalikan hasil `fn()` ditambah `"!"` di belakangnya, lalu terapkan ke `def pesan(): return "Siap"` menggunakan `@tanda_seru`.',
                        'starter_code' => <<<'PY'
def tanda_seru(fn):
    def pembungkus():
        # Panggil fn() dan tambahkan '!'
        return ""
    return pembungkus

# Terapkan @tanda_seru ke fungsi pesan()
def pesan():
    return "Siap"
PY,
                        'hints' => [
                            'Di dalam `pembungkus()`, kembalikan `fn() + "!"`.',
                            'Tambahkan baris `@tanda_seru` tepat di atas `def pesan():`.',
                            'Pastikan `pesan()` mengembalikan `"Siap!"`.',
                        ],
                        'tests' => [
                            [
                                'label' => 'pesan() mengembalikan "Siap!"',
                                'code' => "assert pesan() == 'Siap!'",
                            ],
                            [
                                'label' => 'Menggunakan sintaks decorator @tanda_seru',
                                'code' => "assert '@tanda_seru' in _student_code",
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
];
