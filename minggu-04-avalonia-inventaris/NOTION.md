# Tugas PBKK Minggu 4: Aplikasi Inventaris Barang Lab (Avalonia)

- Nama: Ida Bagus Gde Dimas Sutha Maha
- NRP: 5025241218
- Kelas: PBKK <ISI>

## Pendahuluan

Aplikasi ini adalah program desktop untuk mencatat inventaris barang laboratorium. Tampilan ditulis dengan XAML, sedangkan logikanya ditulis dengan C#. Saya memakai Avalonia karena WPF hanya berjalan di Windows, sedangkan saya memakai Ubuntu.

## Deskripsi Tampilan

- Header bar berwarna teal gelap di bagian atas berisi judul "Inventaris Lab" dan subjudul.
- Tiga kartu statistik di bawah header: Total Barang, Kondisi Baik, dan Kondisi Rusak. Angkanya diperbarui otomatis saat data berubah.
- Tabel berada di kiri (sekitar 65% lebar). Di atasnya ada kotak pencarian dengan ikon dan filter kategori. Kolom Kondisi tampil sebagai badge hijau (Baik) atau merah (Rusak), baris berselang-seling warna, dan teks "Belum ada barang" muncul jika data kosong. Teks "Menampilkan X dari Y barang" ada di bawah tabel.
- Form "Input Barang" berada di kanan dalam kartu putih. Kondisi dipilih dengan dua tombol bergaya segmented. Tombol Tambah berwarna aksen, Reset netral, dan Hapus berwarna merah.
- Dialog berupa overlay modal di dalam jendela utama: latar digelapkan, kartu dialog di tengah dengan strip warna (merah untuk error validasi, kuning untuk konfirmasi hapus, biru untuk informasi).

## Deskripsi Data

Satu barang memiliki enam atribut (kelas `Barang`).

| No | Atribut | Keterangan | Kontrol |
|---|---|---|---|
| 1 | KodeBarang | Unik, contoh BRG001, dipakai juga untuk pencarian | TextBox |
| 2 | NamaBarang | Nama barang | TextBox |
| 3 | Merek | Merek barang | TextBox |
| 4 | Kategori | Elektronik, Jaringan, Perkakas, Furnitur, Alat Tulis | ComboBox |
| 5 | TanggalMasuk | Default hari ini | CalendarDatePicker |
| 6 | Kondisi | Baik atau Rusak | RadioButton |

## Langkah Pengerjaan

1. Memasang .NET SDK dan template Avalonia (`dotnet new install Avalonia.Templates`).
2. Membuat proyek dengan `dotnet new avalonia.app` lalu menyesuaikan paket: Avalonia, Avalonia.Desktop, Avalonia.Themes.Fluent, Avalonia.Controls.DataGrid, dan Avalonia.Fonts.Inter.
3. Menambahkan style DataGrid pada `App.axaml`.
4. Membuat model `Barang.cs` dengan enam properti.
5. Membuat `Dialog.cs`, yaitu dialog pesan dan konfirmasi buatan sendiri berupa overlay modal di dalam jendela, karena Avalonia tidak punya MessageBox.
6. Mendesain `MainWindow.axaml`: header bar, kartu statistik, lalu Grid dua kolom dengan tabel di kiri dan form di kanan.
7. Menulis logika di `MainWindow.axaml.cs`: validasi, tambah, reset, hapus, pencarian, filter kategori, kartu statistik, dan penghitung jumlah.
8. Membuat proyek `tests/ScreenshotRunner` (xUnit dan Avalonia Headless) untuk menjalankan skenario dan mengambil screenshot otomatis.
9. Menjalankan pengujian, memeriksa gambar, lalu menyusun laporan ini.

## Struktur Berkas

| Berkas | Kegunaan |
|---|---|
| `InventarisLab/Barang.cs` | Model data barang |
| `InventarisLab/Dialog.cs` | Dialog pesan dan konfirmasi buatan sendiri (overlay modal, `ShowMessage` dan `Confirm`) |
| `InventarisLab/MainWindow.axaml` | Tata letak antarmuka |
| `InventarisLab/MainWindow.axaml.cs` | Logika aplikasi (code-behind) |
| `InventarisLab/App.axaml` | Tema Fluent dengan warna aksen kustom dan style DataGrid |
| `InventarisLab/Program.cs` | Titik masuk aplikasi |
| `tests/ScreenshotRunner/InventarisTests.cs` | Skenario uji, assert, dan pengambilan screenshot |
| `tests/ScreenshotRunner/TestApp.cs` | Konfigurasi Avalonia Headless dengan render Skia |
| `docs/images/` | Hasil screenshot |

## Kontrol dan Event

| Kontrol | Jenis | Event atau fungsi |
|---|---|---|
| `txtKode`, `txtNama`, `txtMerek` | TextBox | Isian teks |
| `cmbKategori` | ComboBox | Pilihan 5 kategori |
| `dpTanggal` | CalendarDatePicker | Tanggal masuk, default hari ini |
| `rbBaik`, `rbRusak` | RadioButton | Kondisi barang, bergaya toggle/segmented |
| `btnTambah` | Button | `BtnTambah_Click`: validasi, cek duplikat, tambah data |
| `btnReset` | Button | `BtnReset_Click`: kosongkan form dan fokus ke kode |
| `btnHapus` | Button | `BtnHapus_Click`: dialog info atau konfirmasi, lalu hapus |
| `txtCari` | TextBox | `TxtCari_TextChanged`: pencarian langsung (kode, nama, merek) |
| `cmbFilterKategori` | ComboBox | `SelectionChanged`: filter kategori ("Semua" dan 5 kategori), digabung dengan pencarian |
| `txtTotal`, `txtBaik`, `txtRusak` | TextBlock | Kartu statistik, diperbarui oleh `UpdateJumlah` |
| `txtKosong` | TextBlock | Teks "Belum ada barang" saat tabel kosong |
| `overlayDialog` | Grid | Wadah overlay dialog, diisi oleh `Dialog.cs` |
| `dgBarang` | DataGrid | Menampilkan hasil filter; kolom Kondisi berupa badge berwarna |
| `txtJumlah` | TextBlock | "Menampilkan X dari Y barang" |

## Pengujian

Ada 10 skenario. Semuanya dijalankan otomatis dan hasil logikanya di-assert pada test.

**Skenario 1: semua isian kosong**

Tombol Tambah ditekan tanpa mengisi apa pun. Validasi berhenti di kode dan muncul dialog "Kode barang tidak boleh kosong."

![Skenario 1: semua isian kosong](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/01-semua-kosong.png)

**Skenario 2: nama kosong**

Hanya kode yang diisi. Dialog menyatakan nama barang tidak boleh kosong.

![Skenario 2: nama kosong](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/02-nama-kosong.png)

**Skenario 3: merek kosong**

Kode dan nama sudah diisi, merek belum. Dialog menyatakan merek tidak boleh kosong.

![Skenario 3: merek kosong](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/03-merek-kosong.png)

**Skenario 4: kategori belum dipilih**

Kode, nama, dan merek sudah diisi. Dialog meminta kategori dipilih.

![Skenario 4: kategori belum dipilih](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/04-kategori-kosong.png)

**Skenario 5: kondisi belum dipilih**

Semua isian terisi kecuali kondisi. Dialog meminta kondisi dipilih.

![Skenario 5: kondisi belum dipilih](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/05-kondisi-kosong.png)

**Skenario 6: data valid**

Tiga barang (BRG001 sampai BRG003) ditambahkan. Data tampil di DataGrid, form kembali kosong, dan jumlah menjadi 3.

![Skenario 6: data valid](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/06-data-valid.png)

**Skenario 7: kode duplikat**

Kode "brg001" dimasukkan padahal BRG001 sudah ada. Pemeriksaan tidak membedakan huruf besar kecil dan mengabaikan spasi, sehingga dialog duplikat muncul.

![Skenario 7: kode duplikat](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/07-kode-duplikat.png)

**Skenario 8: tombol Reset**

Setelah Reset, semua isian kosong, tanggal kembali ke hari ini, dan kursor berada di kolom kode.

![Skenario 8: tombol Reset](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/08-reset.png)

**Skenario 9: pencarian**

Kata kunci "router" diketik. Hanya BRG002 yang tampil dan teks jumlah menjadi "Menampilkan 1 dari 3 barang". Kartu statistik tidak berubah.

![Skenario 9: pencarian](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/09-cari.png)

Filter kategori "Perkakas" dipilih. Hanya BRG003 yang tampil, lengkap dengan badge Rusak, dan jumlah menjadi "Menampilkan 1 dari 3 barang".

![Skenario 9b: filter kategori](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/09b-filter-kategori.png)

**Skenario 10a: konfirmasi hapus**

Baris BRG002 dipilih lalu Hapus ditekan. Dialog konfirmasi Ya/Tidak muncul.

![Skenario 10a: konfirmasi hapus](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/10a-konfirmasi-hapus.png)

**Skenario 10b: setelah hapus**

Setelah memilih Ya, BRG002 hilang, jumlah menjadi 2, dan kartu statistik menjadi 2, 1, 1. Jika belum ada baris dipilih, tombol Hapus hanya menampilkan dialog informasi.

![Skenario 10b: setelah hapus](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-04-avalonia-inventaris/docs/images/10b-setelah-hapus.png)

## Catatan

- Dialog dibuat sendiri di `Dialog.cs` sebagai overlay di dalam `MainWindow` (Avalonia tidak menyediakan MessageBox). API-nya asinkron: `await Dialog.ShowMessage(...)` dan `await Dialog.Confirm(...)` yang mengembalikan `Task<bool>` lewat `TaskCompletionSource`. Tidak ada paket pihak ketiga. Karena dialog ada di dalam jendela, satu capture jendela sudah cukup untuk screenshot.
- Versi: .NET SDK 10.0 (target `net10.0`). Avalonia 12.2.1 untuk semua paket, kecuali Avalonia.Controls.DataGrid 12.1.2 karena itu versi stabil terbaru yang tersedia (bergantung pada Avalonia 12.1.0 atau lebih baru).
- Cara menjalankan aplikasi:

```
dotnet run --project minggu-04-avalonia-inventaris/InventarisLab
```

- Cara membuat ulang screenshot (hasil di `docs/images/`):

```
dotnet test minggu-04-avalonia-inventaris/tests/ScreenshotRunner
```

- Kode sumber: https://github.com/Sakuya133/PBKK/tree/master/minggu-04-avalonia-inventaris
