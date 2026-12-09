# Tugas PBKK Minggu 5: Student Management System (Rich UI, MVVM, Data Binding, SQL Server, ADO.NET)

- Nama: Ida Bagus Gde Dimas Sutha Maha
- NRP: 5025241218
- Kelas: PBKK <ISI>

## Deskripsi dan Teknologi

Aplikasi desktop "SIAKAD Mini" untuk mengelola data mahasiswa: tambah, lihat, ubah, hapus, cari, dan statistik. Tampilan memakai pola MVVM dengan data binding, dan data disimpan di SQL Server lewat ADO.NET.

Materi memakai WPF dan SQL Server LocalDB. Keduanya hanya berjalan di Windows, sedangkan saya memakai Ubuntu 24.04. Karena itu saya mengganti platformnya, tetapi konsep dan pola kodenya tetap sama.

| Layer | Materi | Yang saya pakai | Alasan |
|---|---|---|---|
| UI | WPF | Avalonia 12.2.1 (tema Fluent, DataGrid, font Inter) | WPF hanya jalan di Windows |
| Pola | MVVM manual | MVVM manual (tanpa library) | Sesuai materi |
| Data access | ADO.NET | ADO.NET dengan `Microsoft.Data.SqlClient` | Sama dengan materi |
| Database | SQL Server LocalDB | SQL Server 2022 di Docker | LocalDB hanya ada di Windows |
| Bahasa | C# | C# (.NET 10) | Sama dengan materi |
| Pengujian | - | xUnit v3 dan Avalonia Headless | Screenshot otomatis |

## Fitur dan Pemenuhan Target

| Target | Keterangan | Status |
|---|---|---|
| Create | Tambah mahasiswa dengan validasi dan cek NIM duplikat | Selesai |
| Read | Daftar mahasiswa dimuat dari SQL Server | Selesai |
| Update | Tombol Edit menyalin data ke form, lalu Simpan Perubahan | Selesai |
| Delete | Hapus dengan dialog konfirmasi | Selesai |
| Search | Pencarian live (debounce sekitar 300 ms), tombol Cari, dan tombol clear | Selesai |
| Statistik | 5 kartu: Total, Informatika, Sistem Informasi, Laki-laki, Perempuan | Selesai |
| Styling | Style terpusat di `App.axaml` (kartu, tombol, badge, segmented) | Selesai |
| MVVM | Model, View, ViewModel, Command, dan binding tanpa library | Selesai |

## Arsitektur MVVM

```mermaid
flowchart LR
    V[View<br/>MainWindow.axaml] -- binding dan command --> VM[ViewModel<br/>StudentViewModel]
    VM -- IStudentRepository --> R[Repository<br/>StudentRepository]
    R -- SqlConnection, SqlCommand, SqlDataReader --> A[ADO.NET<br/>Microsoft.Data.SqlClient]
    A --> DB[(SQL Server 2022<br/>StudentDB)]
    VM -- IDialogService --> D[OverlayDialogService]
    D --> V
```

- **View**: XAML murni. Code-behind hanya `InitializeComponent` dan mengatur `DataContext`.
- **ViewModel**: menyimpan state form, daftar, statistik, pesan validasi, dan command. Tidak mengenal View.
- **Repository**: satu-satunya tempat query SQL. Semua query memakai parameter.
- **ADO.NET**: `SqlConnection`, `SqlCommand`, dan `SqlDataReader` dari `Microsoft.Data.SqlClient`.
- **Service dialog**: ViewModel memanggil `IDialogService`; implementasinya menampilkan overlay di View.

## Struktur Project

```
minggu-05-student-management-mvvm/
  docker-compose.yml
  .env.example
  db/init.sql
  docs/
    images/            (12 screenshot)
    db-output.txt      (hasil SELECT * FROM Students)
  StudentManager/
    App.axaml(.cs), Program.cs
    appsettings.example.json
    Views/MainWindow.axaml(.cs), Zebra.cs
    Models/Student.cs
    ViewModels/ViewModelBase.cs, RelayCommand.cs, StudentViewModel.cs
    Data/AppConfig.cs, IStudentRepository.cs, StudentRepository.cs
    Services/IDialogService.cs, OverlayDialogService.cs
  tests/StudentManager.Tests/
    TestApp.cs, TestDb.cs, TestDialogService.cs, StudentTests.cs
```

| Berkas | Kegunaan |
|---|---|
| `docker-compose.yml` | Service SQL Server 2022; password dari `.env` |
| `db/init.sql` | Membuat StudentDB, tabel Students, dan data seed (idempoten) |
| `App.axaml` | Tema Fluent, warna aksen, dan semua style terpusat |
| `Views/MainWindow.axaml` | Sidebar, topbar, kartu statistik, tabel, form, toast, dan overlay dialog |
| `Views/Zebra.cs` | Attached property untuk warna baris selang-seling |
| `Models/Student.cs` | Model data dan `StudentStats` |
| `ViewModels/ViewModelBase.cs` | `INotifyPropertyChanged` dan `SetProperty` |
| `ViewModels/RelayCommand.cs` | `RelayCommand` dan `RelayCommand<T>` |
| `ViewModels/StudentViewModel.cs` | Logika aplikasi, validasi, command |
| `Data/StudentRepository.cs` | Query ADO.NET berparameter |
| `Data/AppConfig.cs` | Membaca connection string dari environment atau appsettings.json |
| `Services/OverlayDialogService.cs` | Dialog modal di dalam window |
| `tests/StudentManager.Tests` | Skenario uji, database uji, dan pengambilan screenshot |

## Database

Skrip lengkap ada di `db/init.sql`. Bagian tabel:

```sql
CREATE TABLE dbo.Students (
    Id      INT IDENTITY(1,1) PRIMARY KEY,
    NIM     VARCHAR(20)  NOT NULL UNIQUE,
    Nama    VARCHAR(100) NOT NULL,
    Jurusan VARCHAR(100) NOT NULL,
    Gender  VARCHAR(20)  NOT NULL,
    Email   VARCHAR(100) NULL
);
```

Skrip memakai `IF DB_ID(...) IS NULL`, `IF OBJECT_ID(...) IS NULL`, dan `INSERT ... WHERE NOT EXISTS`, sehingga aman dijalankan berulang. Ada 8 data seed.

Menjalankan container dan inisialisasi:

```
cp .env.example .env        # lalu ganti password
docker compose up -d
docker exec studentdb-sql /opt/mssql-tools18/bin/sqlcmd -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -C -b -i /db/init.sql
```

Bukti data ada di SQL Server (`docs/db-output.txt`, hasil `SELECT * FROM Students`):

```
Id NIM Nama Jurusan Gender Email
-- --- ---- ------- ------ -----
1 5025241218 Ida Bagus Gde Dimas Sutha Maha Informatika Laki-laki dimas@example.com
2 5025241001 Budi Santoso Informatika Laki-laki budi.santoso@example.com
3 5025241002 Siti Nurhaliza Sistem Informasi Perempuan siti.nurhaliza@example.com
4 5025241003 Putu Ayu Lestari Teknologi Informasi Perempuan putu.lestari@example.com
5 5025241004 Ahmad Fauzi Data Science Laki-laki ahmad.fauzi@example.com
6 5025241005 Dewi Kartika Sari Sistem Informasi Perempuan NULL
7 5025241006 Rizky Pratama Informatika Laki-laki rizky.pratama@example.com
8 5025241007 Maria Gabriella Data Science Perempuan maria.g@example.com
```

## Penjelasan Kode

**Model.** `Student` berisi enam properti sesuai tabel. Properti tambahan seperti `Inisial` dan `IsInformatika` hanya membantu tampilan (avatar dan badge).

```csharp
public class Student
{
    public int Id { get; set; }
    public string NIM { get; set; } = "";
    public string Nama { get; set; } = "";
    public string Jurusan { get; set; } = "";
    public string Gender { get; set; } = "";
    public string? Email { get; set; }
}
```

**RelayCommand.** Membungkus method menjadi `ICommand`. `CanExecute` menentukan tombol aktif atau tidak, dan `RaiseCanExecuteChanged` memberi tahu View saat kondisinya berubah.

```csharp
public bool CanExecute(object? parameter) => _canExecute?.Invoke() ?? true;
public void Execute(object? parameter) => _execute();
public void RaiseCanExecuteChanged() => CanExecuteChanged?.Invoke(this, EventArgs.Empty);
```

**ViewModel dan binding.** `SetProperty` memberi tahu View hanya jika nilai berubah. Form memakai properti sendiri (`FormNim`, `FormNama`, dan seterusnya) yang di-bind dua arah.

```csharp
public string FormNim { get => _formNim; set => SetProperty(ref _formNim, value); }
```

```xml
<TextBox Text="{Binding FormNim}" />
<ComboBox ItemsSource="{Binding JurusanList}" SelectedItem="{Binding FormJurusan}" />
<Button Content="{Binding SaveText}" Command="{Binding SaveCommand}" />
```

**Repository dengan query berparameter.** Nilai dari pengguna tidak pernah digabung ke teks SQL.

```csharp
const string sql = @"SELECT Id, NIM, Nama, Jurusan, Gender, Email FROM Students
    WHERE @q = '' OR NIM LIKE @p OR Nama LIKE @p OR Jurusan LIKE @p OR Email LIKE @p
    ORDER BY Id";
cmd.Parameters.AddWithValue("@q", q);
cmd.Parameters.AddWithValue("@p", "%" + Escape(q) + "%");
```

**DialogService.** ViewModel hanya mengenal interface. Implementasi menampilkan overlay di dalam window dan menyelesaikan `Task` saat tombol ditekan (`TaskCompletionSource`).

```csharp
public interface IDialogService
{
    Task ShowMessageAsync(string judul, string pesan, DialogKind jenis = DialogKind.Error);
    Task<bool> ConfirmAsync(string judul, string pesan);
}
```

## Alur CRUD dan Search

Alur Simpan:

```mermaid
flowchart TD
    A[Klik Simpan] --> B{Validasi form}
    B -- tidak valid --> C[Tampilkan pesan inline]
    B -- valid --> D{NIM duplikat?}
    D -- ya --> E[Pesan inline dan dialog error]
    D -- tidak --> F{EditingId ada?}
    F -- tidak --> G[INSERT]
    F -- ya --> H[UPDATE]
    G --> I[Muat ulang daftar dan statistik]
    H --> I
    I --> J[Reset form dan tampilkan toast]
```

Alur Hapus:

```mermaid
flowchart TD
    A[Klik tombol Hapus pada baris] --> B[Dialog konfirmasi]
    B -- Batal --> C[Tidak ada perubahan]
    B -- Ya --> D[DELETE berdasarkan Id]
    D --> E[Muat ulang daftar dan statistik]
    E --> F[Toast Data dihapus]
```

Alur Search: pengguna mengetik, `SearchText` berubah, ViewModel menunggu sekitar 300 ms (pengetikan baru membatalkan tunggu sebelumnya), lalu repository menjalankan query `LIKE`. Tombol Cari menjalankan query yang sama langsung, dan tombol clear mengosongkan kata kunci.

## Perbedaan dengan Contoh Materi

1. **Form terpisah dari baris tabel.** Form tidak di-bind ke baris DataGrid. Form memakai properti sendiri (`FormNim`, `FormNama`, `FormJurusan`, `FormGender`, `FormEmail`, `EditingId`). Tombol Edit menyalin data ke form, sehingga tabel tidak berubah sebelum Simpan.
2. **ComboBox dengan string.** `ItemsSource` berupa daftar string dan `SelectedItem` berupa string. Contoh materi memakai `ComboBoxItem`, yang tidak cocok dengan string.
3. **Statistik dari seluruh data.** Angka dihitung dari database dengan query `COUNT`, bukan dari hasil filter pencarian.
4. **Pencarian live dan tombol Cari.** Pencarian berjalan otomatis dengan debounce sekitar 300 ms, dan tombol Cari tetap ada. Query `LIKE` mencakup NIM, Nama, Jurusan, dan Email.
5. **Validasi di ViewModel.** NIM wajib dan hanya angka (5 sampai 15 digit), Nama, Jurusan, dan Gender wajib, Email opsional tetapi formatnya divalidasi. NIM duplikat dicek ke repository, dan `SqlException` nomor 2627 dan 2601 juga ditangani.
6. **Konfirmasi lewat `IDialogService`.** ViewModel tidak tahu soal View.
7. **Error koneksi tidak membuat aplikasi crash.** Kesalahan database ditampilkan sebagai dialog.
8. **Compiled bindings.** Semua binding memakai `x:DataType`.
9. **Query berparameter.** Tidak ada penggabungan string ke dalam SQL.

## Pengujian

Pengujian memakai database terpisah `StudentDB_Test` yang di-reset dan di-seed dari `db/init.sql` pada awal setiap skenario. Database utama `StudentDB` tidak disentuh. Dialog memakai `TestDialogService`: overlay tetap dirender agar terlihat di screenshot, lalu dijawab otomatis. Selain gambar, setiap skenario meng-assert isi ViewModel dan isi database.

| No | Skenario | Hasil yang Diharapkan | Hasil |
|---|---|---|---|
| 1 | Membaca data | 8 baris tampil, statistik sesuai database. | Sesuai |
| 2 | Validasi semua kosong | 4 pesan inline, tidak ada data tersimpan. | Sesuai |
| 3 | Validasi NIM berisi huruf | Pesan NIM muncul, data tidak tersimpan. | Sesuai |
| 4 | Validasi format email | Pesan email muncul, data tidak tersimpan. | Sesuai |
| 5 | Tambah data (Create) | Total 9, toast tampil, data ada di database. | Sesuai |
| 6 | NIM duplikat | Penyimpanan ditolak, total tetap 8. | Sesuai |
| 7 | Mode edit | Form terisi, tabel belum berubah. | Sesuai |
| 8 | Ubah data (Update) | Tabel dan statistik ikut berubah. | Sesuai |
| 9 | Konfirmasi hapus | Dialog konfirmasi tampil. | Sesuai |
| 10 | Setelah hapus (Delete) | Total 7, data hilang dari database. | Sesuai |
| 11 | Pencarian | 1 baris tampil, statistik tidak berubah. | Sesuai |
| 12 | Reset form | Form kosong, mode tambah. | Sesuai |

**1. Membaca data**

Aplikasi dibuka dengan 8 data seed. Total 8, Informatika 3, Sistem Informasi 2, Laki-laki 4, Perempuan 4.

![Membaca data](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/01-read.png)

**2. Validasi semua kosong**

Simpan ditekan tanpa mengisi form. Pesan merah muncul di bawah NIM, Nama, Jurusan, dan Gender. Email opsional sehingga tidak ada pesan.

![Validasi semua kosong](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/02-validasi-kosong.png)

**3. Validasi NIM berisi huruf**

NIM diisi "ABC123". Pesan menyatakan NIM harus berupa angka 5 sampai 15 digit.

![Validasi NIM berisi huruf](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/03-validasi-nim-huruf.png)

**4. Validasi format email**

Email diisi "nadia@". Pesan menyatakan format email tidak valid.

![Validasi format email](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/04-validasi-email.png)

**5. Tambah data (Create)**

Data valid disimpan. Baris baru muncul, Total menjadi 9, Data Science dan Perempuan bertambah, form dikosongkan, dan toast "Data tersimpan" muncul di pojok kanan bawah.

![Tambah data (Create)](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/05-create.png)

**6. NIM duplikat**

NIM 5025241001 sudah dipakai Budi Santoso. Muncul pesan inline dan dialog "NIM Duplikat". Data tidak bertambah.

![NIM duplikat](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/06-nim-duplikat.png)

**7. Mode edit**

Tombol Edit pada baris Siti Nurhaliza ditekan. Form terisi, judul menjadi "Edit Mahasiswa", dan strip kartu berwarna kuning. Mengubah isian form tidak mengubah baris di tabel sebelum Simpan.

![Mode edit](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/07-edit-mode.png)

**8. Ubah data (Update)**

Nama diubah dan jurusan dipindah dari Sistem Informasi ke Informatika. Tabel menampilkan perubahan, Informatika menjadi 4, Sistem Informasi menjadi 1, dan toast "Data diperbarui" muncul.

![Ubah data (Update)](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/08-update.png)

**9. Konfirmasi hapus**

Tombol Hapus pada baris Budi Santoso ditekan. Overlay konfirmasi muncul dengan tombol Batal dan Ya, hapus. Memilih Batal membiarkan data tetap.

![Konfirmasi hapus](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/09-konfirmasi-hapus.png)

**10. Setelah hapus (Delete)**

Setelah memilih Ya, baris Budi Santoso hilang. Total menjadi 7, Informatika menjadi 2, Laki-laki menjadi 3, dan toast "Data dihapus" muncul.

![Setelah hapus (Delete)](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/10-setelah-hapus.png)

**11. Pencarian**

Kata kunci "Budi" diketik. Setelah jeda sekitar 300 ms, hanya satu baris tampil. Kartu statistik tetap 8 karena dihitung dari seluruh data. Pencarian juga mencakup jurusan dan email.

![Pencarian](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/11-search.png)

**12. Reset form**

Form dalam mode edit dengan pesan validasi di-reset. Semua isian dan pesan kosong, mode kembali ke "Tambah Mahasiswa".

![Reset form](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-05-student-management-mvvm/docs/images/12-reset.png)

## Kendala dan Solusi

| Kendala | Solusi |
|---|---|
| WPF dan LocalDB tidak ada di Linux | Mengganti ke Avalonia dan SQL Server 2022 di Docker, dengan pola MVVM dan ADO.NET yang sama |
| Docker belum terpasang, lalu `permission denied` pada `docker.sock` | Memasang Docker (snap), membuat grup `docker`, menambahkan akun ke grup, dan memperbaiki grup socket |
| `docker.service` tidak ditemukan | Pada snap, servis dikelola dengan `sudo snap restart docker` |
| Sertifikat TLS SQL Server di container tidak tepercaya untuk `SqlClient` | Connection string memakai `TrustServerCertificate=True` (hanya untuk lingkungan pengembangan) |
| `Avalonia.Headless.XUnit` 12 memakai xUnit v3 | Project test memakai `xunit.v3` dan `OutputType` Exe |
| DataGrid versi ini tidak punya `AlternatingRowBackground` | Membuat attached property `Zebra.Aktif` yang mewarnai baris saat `LoadingRow` |
| Compiled binding gagal di kolom DataGrid dan template | Menambahkan `x:DataType` pada DataGrid dan setiap `DataTemplate` |
| Teks pada tabel terpotong (NIM, Gender, header No) | Mengubah kolom teks menjadi template column dengan margin kecil dan menyesuaikan lebar kolom |
| Pesan validasi NIM terpotong di panel form | Style pesan error memakai `TextWrapping="Wrap"` |
| Dialog di dalam window tidak bisa diambil dengan dua capture | Tidak perlu composite: overlay ada di window utama, jadi cukup satu `CaptureRenderedFrame()` |

## Cara Menjalankan

Dari folder `minggu-05-student-management-mvvm/`:

```
# 1. Database
cp .env.example .env        # ganti password SA
docker compose up -d
export $(grep -v '^#' .env | xargs)
docker exec studentdb-sql /opt/mssql-tools18/bin/sqlcmd -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -C -b -i /db/init.sql

# 2. Connection string (pilih salah satu)
export STUDENTDB_CONN="Server=localhost,1433;Database=StudentDB;User Id=sa;Password=$MSSQL_SA_PASSWORD;TrustServerCertificate=True"
# atau salin StudentManager/appsettings.example.json menjadi StudentManager/appsettings.json lalu isi password

# 3. Jalankan aplikasi
dotnet run --project StudentManager

# 4. Jalankan pengujian dan buat ulang screenshot (hasil di docs/images/)
dotnet test tests/StudentManager.Tests
```

Versi: .NET SDK 10.0, Avalonia 12.2.1 (Avalonia.Controls.DataGrid 12.1.2, versi stabil terbaru), `Microsoft.Data.SqlClient` 8.0.0.

## Link GitHub

https://github.com/Sakuya133/PBKK/tree/master/minggu-05-student-management-mvvm
