# Tugas PBKK Minggu 6: SQL Server dan ADO.NET (Hands-On Lab 1 dan 2)

- Nama: Ida Bagus Gde Dimas Sutha Maha
- NRP: 5025241218
- Kelas: PBKK <ISI_KELAS_SAYA>

## Latar Belakang dan Tujuan

Hands-On Lab 1 membuat database SQL Server `StudentRegistrationDB` berisi tabel, constraint, data awal, dan query. Hands-On Lab 2 membuat aplikasi desktop yang membaca database itu dengan ADO.NET dan menampilkannya di DataGrid.

Kedua lab saya terapkan pada studi kasus Student Management. Tabel Programs dan Students mengikuti modul. Saya menambah tabel Courses (mata kuliah) dan Enrollments (KRS) sehingga ada relasi many-to-many antara mahasiswa dan mata kuliah. Aplikasinya menampilkan data mahasiswa, ringkasan per program studi, dan KRS lengkap dengan total SKS dan IPK.

## Gambaran Arsitektur

```mermaid
flowchart LR
    U[Pengguna] --> V[MainWindow<br/>XAML dan code-behind]
    V --> R[Repository<br/>StudentRepository, EnrollmentRepository]
    R --> A[ADO.NET<br/>SqlConnection, SqlCommand, SqlDataReader]
    A --> DB[(SQL Server 2022<br/>StudentRegistrationDB)]
    DB --> A
    A --> R
    R --> V
```

| Komponen | Peran |
|---|---|
| `MainWindow` | Tampilan (tab Mahasiswa, Program Studi, KRS) dan penanganan event di code-behind |
| `StudentRepository` | Query mahasiswa, program studi, dan ringkasan GROUP BY |
| `EnrollmentRepository` | Query mata kuliah dan KRS (baca, tambah, hapus) |
| Model | Objek data: `Student`, `Program`, `Course`, `EnrollmentDetail`, `ProgramSummary` |
| `Dialog` | Dialog overlay di dalam window |
| SQL Server di Docker | Menyimpan database; diakses lewat `localhost,1433` |
| `sqlcmd` | Menjalankan script SQL dan query bukti |

## Penyesuaian karena Memakai Ubuntu

| Pada Modul | Yang Dipakai | Alasan |
|---|---|---|
| SQL Server Express (Windows) | SQL Server 2022 di Docker (`mcr.microsoft.com/mssql/server:2022-latest`), port 1433 | SQL Server Express hanya untuk Windows |
| SSMS | `sqlcmd` (mssql-tools18 di dalam container) | SSMS hanya untuk Windows |
| Windows Authentication, `.\SQLEXPRESS` | SQL Authentication (user `sa`), `localhost,1433` | Windows Authentication tidak tersedia di Linux |
| WPF | Avalonia 12.2.1 (tema Fluent, DataGrid, font Inter) | WPF hanya berjalan di Windows |
| Screenshot SSMS | Output asli `sqlcmd` dirender menjadi PNG bergaya terminal | SSMS tidak ada; isi output tidak diedit |

## Persiapan Environment

Dari folder `minggu-06-sqlserver-adonet/`:

```
cp .env.example .env                 # ganti password SA
docker compose up -d                 # container studentreg-sql, port 1433
export $(grep -v '^#' .env | xargs)
```

Cek koneksi dan versi:

```
docker exec studentreg-sql /opt/mssql-tools18/bin/sqlcmd -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -C -Q "SELECT @@VERSION"
```

Menjalankan script database (aman diulang):

```
docker exec -i studentreg-sql /opt/mssql-tools18/bin/sqlcmd -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -C -b -i /dev/stdin < db/db_student_registration.sql
```

Catatan: jika container Minggu 5 sedang berjalan di port 1433, pakai container itu (ganti `studentreg-sql` dengan `studentdb-sql` pada perintah di atas, dan jalankan `SQL_CONTAINER=studentdb-sql bash tools/run_sql_evidence.sh`), atau hentikan dulu dengan `docker stop studentdb-sql` sebelum `docker compose up -d`. Database tetap `StudentRegistrationDB` sehingga tidak bercampur dengan database Minggu 5.

## Perancangan Database

```mermaid
erDiagram
    PROGRAMS ||--o{ STUDENTS : "memiliki"
    PROGRAMS ||--o{ COURSES : "menyelenggarakan"
    STUDENTS ||--o{ ENROLLMENTS : "mengambil"
    COURSES ||--o{ ENROLLMENTS : "diambil"
    PROGRAMS {
        int ProgramId PK
        varchar ProgramCode UK
        varchar ProgramName
        bit IsActive
        datetime2 CreatedAt
    }
    STUDENTS {
        int StudentId PK
        varchar NIM UK
        varchar Name
        int ProgramId FK
        date BirthDate
        varchar Address
        varchar PhoneNumber
        datetime2 CreatedAt
        datetime2 UpdatedAt
    }
    COURSES {
        int CourseId PK
        varchar CourseCode UK
        varchar CourseName
        tinyint Credits
        int ProgramId FK
        datetime2 CreatedAt
    }
    ENROLLMENTS {
        int EnrollmentId PK
        int StudentId FK
        int CourseId FK
        varchar AcademicTerm
        varchar Grade
        datetime2 EnrolledAt
    }
```

**Relasi.** Satu program studi memiliki banyak mahasiswa dan banyak mata kuliah (1:N). Mahasiswa dan mata kuliah berhubungan many-to-many: satu mahasiswa mengambil banyak mata kuliah, dan satu mata kuliah diambil banyak mahasiswa. Hubungan ini dipecah oleh tabel penghubung Enrollments (KRS). Satu mahasiswa tidak boleh mengambil mata kuliah yang sama dua kali pada term yang sama.

| Tabel | Fungsi | Asal |
|---|---|---|
| Programs | Daftar program studi (ada kolom `IsActive`) | Modul |
| Students | Data mahasiswa (`Name`, `BirthDate`, `Address`, `PhoneNumber`, `UpdatedAt`) | Modul |
| Courses | Mata kuliah milik program studi | Tambahan studi kasus |
| Enrollments | KRS (penghubung mahasiswa dan mata kuliah) | Tambahan studi kasus |

| Jenis | Nama constraint | Keterangan |
|---|---|---|
| PRIMARY KEY (`IDENTITY(1,1)`) | `PK_Programs`, `PK_Students`, `PK_Courses`, `PK_Enrollments` | Kolom Id, nomor otomatis |
| UNIQUE | `UQ_Programs_ProgramCode`, `UQ_Students_NIM`, `UQ_Courses_CourseCode` | Kode dan NIM tidak boleh kembar |
| UNIQUE | `UQ_Enrollments_Student_Course_Term` | Mencegah KRS ganda |
| FOREIGN KEY | `FK_Students_Programs`, `FK_Courses_Programs`, `FK_Enrollments_Students`, `FK_Enrollments_Courses` | Menjaga referensi tetap valid |
| CHECK (tambahan, bukan dari modul) | `CK_Students_NIM_Numeric` | NIM hanya angka (`NIM NOT LIKE '%[^0-9]%'`); dipasang terpisah dengan `ALTER TABLE ... ADD CONSTRAINT` |
| CHECK | `CK_Courses_Credits` | SKS antara 1 dan 6 |
| CHECK | `CK_Enrollments_Grade` | Nilai hanya A, AB, B, BC, C, D, E |
| DEFAULT | `DF_Programs_IsActive` | `IsActive = 1` |
| DEFAULT | `DF_Programs_CreatedAt`, `DF_Students_CreatedAt`, `DF_Courses_CreatedAt`, `DF_Enrollments_EnrolledAt` | `SYSDATETIME()` |

Contoh definisi tabel Enrollments:

```sql
CREATE TABLE dbo.Enrollments (
    EnrollmentId INT IDENTITY(1,1) NOT NULL,
    StudentId    INT          NOT NULL,
    CourseId     INT          NOT NULL,
    AcademicTerm VARCHAR(20)  NOT NULL,
    Grade        VARCHAR(2)   NULL,
    EnrolledAt   DATETIME2(0) NOT NULL
        CONSTRAINT DF_Enrollments_EnrolledAt DEFAULT SYSDATETIME(),
    CONSTRAINT PK_Enrollments PRIMARY KEY (EnrollmentId),
    CONSTRAINT FK_Enrollments_Students FOREIGN KEY (StudentId) REFERENCES dbo.Students (StudentId),
    CONSTRAINT FK_Enrollments_Courses  FOREIGN KEY (CourseId)  REFERENCES dbo.Courses (CourseId),
    CONSTRAINT CK_Enrollments_Grade CHECK (Grade IN ('A','AB','B','BC','C','D','E')),
    CONSTRAINT UQ_Enrollments_Student_Course_Term UNIQUE (StudentId, CourseId, AcademicTerm)
);
```

## Implementasi Database

Seluruh pekerjaan Lab 1 ada dalam satu file, `db/db_student_registration.sql`. Struktur Programs dan Students mengikuti modul. Courses, Enrollments, tiga view, dan constraint `CK_Students_NIM_Numeric` adalah tambahan studi kasus. Script ini idempoten: view dan tabel lama dihapus dengan urutan yang menghormati foreign key, lalu semuanya dibuat ulang. Urutan isinya:

1. Membuat database `StudentRegistrationDB` jika belum ada, lalu `USE`.
2. Menghapus view dan tabel lama (Enrollments, Courses, Students, Programs).
3. Membuat Programs dan Students sesuai modul, lalu constraint tambahan `CK_Students_NIM_Numeric`.
4. Membuat tabel tambahan Courses dan Enrollments.
5. Seed: 5 program studi, 5 mahasiswa modul, 3 mahasiswa Mini Assignment (TI, SI, TE), 9 mata kuliah, dan 22 data KRS.
6. Membuat view `vw_StudentDetail`, `vw_EnrollmentDetail`, dan `vw_StudentGpa` (IPK).
7. Query modul: JOIN, uji FK dan UNIQUE, Challenge 1 sampai 4, dan Mini Assignment.
8. Query tambahan: mata kuliah, KRS, total SKS, dan IPK.
9. Uji constraint tambahan dan struktur tabel.

Bukti di bawah adalah output asli `sqlcmd` yang dirender menjadi gambar oleh `tools/run_sql_evidence.sh` dan `tools/render_terminal.py`. Teks mentahnya ada di `docs/sql-output/`.

**sql-01-version-koneksi**

Koneksi ke SQL Server 2022 berhasil. `SELECT @@VERSION` menampilkan versi, dan login yang dipakai adalah `sa`.

![sql-01-version-koneksi](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-01-version-koneksi.png)

**sql-02-database**

`StudentRegistrationDB` muncul pada daftar database di server.

![sql-02-database](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-02-database.png)

**sql-03-programs**

Tabel Programs berisi 5 program studi: TI, SI, MNJ, TE, dan DKV.

![sql-03-programs](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-03-programs.png)

**sql-04-students**

Tabel Students berisi 8 mahasiswa: 5 data modul dan 3 data Mini Assignment (NIM 20231006 sampai 20231008).

![sql-04-students](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-04-students.png)

**sql-05-join**

Query JOIN modul menampilkan kode dan nama program studi tiap mahasiswa.

![sql-05-join](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-05-join.png)

**sql-06-uji-fk-unique**

Uji FK (`ProgramId = 99`, error 547) dan uji UNIQUE (NIM `20231001` ganda, error 2627) keduanya ditolak SQL Server.

![sql-06-uji-fk-unique](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-06-uji-fk-unique.png)

**sql-07a-challenge-1**

Challenge 1: `SELECT * FROM Students` menampilkan semua kolom dan 8 baris.

![sql-07a-challenge-1](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-07a-challenge-1.png)

**sql-07b-challenge-2**

Challenge 2: mahasiswa Teknik Informatika (kode `TI`) dengan `WHERE`.

![sql-07b-challenge-2](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-07b-challenge-2.png)

**sql-07c-challenge-3**

Challenge 3: `COUNT(*)` memberi `TotalMahasiswa` 8.

![sql-07c-challenge-3](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-07c-challenge-3.png)

**sql-07d-challenge-4**

Challenge 4: jumlah mahasiswa per program studi dengan `LEFT JOIN` dan `GROUP BY`; DKV bernilai 0.

![sql-07d-challenge-4](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-07d-challenge-4.png)

**sql-08-mini-assignment**

Mini Assignment: daftar mahasiswa diurutkan dengan `ORDER BY s.Name`, termasuk tiga mahasiswa baru.

![sql-08-mini-assignment](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-08-mini-assignment.png)

**sql-09-courses**

Sembilan mata kuliah beserta SKS dan kode program studi pemiliknya (tabel tambahan).

![sql-09-courses](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-09-courses.png)

**sql-10-enrollment-detail**

View `vw_EnrollmentDetail` menampilkan 22 data KRS; sebagian kolom Grade masih NULL.

![sql-10-enrollment-detail](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-10-enrollment-detail.png)

**sql-11-sks-ipk**

Total SKS per mahasiswa per term (`SUM` dan `GROUP BY`), dan IPK dari view `vw_StudentGpa`.

![sql-11-sks-ipk](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-11-sks-ipk.png)

**sql-12-uji-constraint-tambahan**

Empat pelanggaran constraint tambahan ditolak: NIM berhuruf (547), Credits 9 (547), Grade Z (547), dan KRS ganda (2627).

![sql-12-uji-constraint-tambahan](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-12-uji-constraint-tambahan.png)

**sql-13-struktur**

Daftar kolom keempat tabel dan keempat foreign key dari `INFORMATION_SCHEMA` dan `sys.foreign_keys`.

![sql-13-struktur](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/sql-13-struktur.png)

## Aplikasi

Struktur project:

```
StudentRegistration/
  Models/Student.cs, Program.cs, Course.cs, EnrollmentDetail.cs, ProgramSummary.cs
  Repositories/StudentRepository.cs, EnrollmentRepository.cs
  MainWindow.axaml(.cs)
  App.axaml(.cs)
  Program.cs            (entry point)
  AppConfig.cs, Dialog.cs
```

| Berkas | Fungsi |
|---|---|
| `Program.cs` | Entry point aplikasi (`Main`) |
| `App.axaml(.cs)` | Tema Fluent, warna aksen hijau, dan style (kartu, pill tabs, tombol) |
| `MainWindow.axaml` | Tampilan: banner error, header, tiga tab, status bar, dan wadah overlay dialog |
| `MainWindow.axaml.cs` | Logika di code-behind: `LoadAll()`, `LoadStudents()`, `RefreshButton_Click`, filter, KRS, dan banner error |
| `Models/*.cs` | Kelas data. `Student` berisi `ProgramName` dari JOIN, `Program` berisi `IsActive` |
| `Repositories/StudentRepository.cs` | Mahasiswa (JOIN), `COUNT(*)`, program studi, dan `GROUP BY` |
| `Repositories/EnrollmentRepository.cs` | Mata kuliah, KRS dari `vw_EnrollmentDetail`, IPK, `INSERT`, dan `DELETE` |
| `AppConfig.cs` | Connection string dari environment variable `STUDENTDB_CONN`, atau `appsettings.json` lokal |
| `Dialog.cs` | Dialog konfirmasi dan pesan berupa overlay di dalam window |

Kelas ADO.NET yang dipakai (paket `Microsoft.Data.SqlClient`):

| Kelas | Peran |
|---|---|
| `SqlConnection` | Membuka koneksi ke SQL Server |
| `SqlCommand` | Membawa teks SQL dan parameternya |
| `SqlParameter` (lewat `Parameters.AddWithValue`) | Mengirim input pengguna tanpa digabung ke teks SQL |
| `SqlDataReader` | Membaca hasil query baris demi baris (`GetOrdinal`, `IsDBNull`) |
| `SqlException` | Dibaca nomor error-nya (2627, 2601, 547) untuk pesan yang ramah |

Mengambil data (`GetAll`):

```csharp
using var conn = new SqlConnection(_connectionString);
conn.Open();
using var cmd = new SqlCommand(sql, conn);
if (programId != null) cmd.Parameters.AddWithValue("@programId", programId.Value);

using var reader = cmd.ExecuteReader();
int iTelp = reader.GetOrdinal("PhoneNumber");
int iLahir = reader.GetOrdinal("BirthDate");
while (reader.Read())
{
    hasil.Add(new Student
    {
        NIM = reader.GetString(reader.GetOrdinal("NIM")),
        Name = reader.GetString(reader.GetOrdinal("Name")),
        BirthDate = reader.IsDBNull(iLahir) ? null : reader.GetDateTime(iLahir),
        PhoneNumber = reader.IsDBNull(iTelp) ? null : reader.GetString(iTelp),
        // ...kolom lain
    });
}
```

Menambah KRS (`Insert` berparameter):

```csharp
const string sql = @"INSERT INTO Enrollments (StudentId, CourseId, AcademicTerm, Grade)
                     VALUES (@studentId, @courseId, @term, @grade)";
cmd.Parameters.AddWithValue("@studentId", studentId);
cmd.Parameters.AddWithValue("@courseId", courseId);
cmd.Parameters.AddWithValue("@term", academicTerm);
cmd.Parameters.AddWithValue("@grade", (object?)grade ?? DBNull.Value);
cmd.ExecuteNonQuery();
```

Alur data dari SQL Server sampai DataGrid:

```mermaid
flowchart TD
    A[1. MainWindow dibuat] --> B[2. Konstruktor memanggil LoadAll]
    B --> C[3. StudentRepository dibuat dengan connection string]
    C --> D[4. SqlConnection.Open ke localhost,1433]
    D --> E[5. SqlCommand berisi SELECT dengan JOIN]
    E --> F[6. ExecuteReader mengirim query ke SQL Server]
    F --> G[7. Loop reader.Read: GetOrdinal dan IsDBNull]
    G --> H[8. Hasil disimpan sebagai List of Student]
    H --> I[9. dgStudents.ItemsSource = list, DataGrid menampilkan baris]
```

Alur simpan KRS:

```mermaid
flowchart TD
    A[Klik Tambah KRS] --> B{Mahasiswa, mata kuliah, dan term terisi?}
    B -- tidak --> C[Dialog info: data belum lengkap]
    B -- ya --> D[EnrollmentRepository.Insert dengan SqlParameter]
    D --> E{SqlException?}
    E -- 2627 atau 2601 --> F[Dialog: KRS ganda]
    E -- 547 --> G[Dialog: melanggar constraint]
    E -- tidak --> H[LoadKrs: muat ulang KRS, total SKS, IPK]
    H --> I[Tampilkan pesan sukses]
```

## Fitur dan Cara Menjalankan

**Fitur**

1. Tab **Mahasiswa**: DataGrid hasil JOIN (ID, NIM, Nama, Program Studi, Tanggal Lahir `dd/MM/yyyy`, No. Telepon, Alamat, Dibuat), tombol Refresh, label Total Mahasiswa dari `SELECT COUNT(*)`, dan filter program studi (query `WHERE` berparameter).
2. Tab **Program Studi**: jumlah mahasiswa per program studi dari `GROUP BY`, ditampilkan sebagai bar horizontal.
3. Tab **KRS**: pilih mahasiswa, lihat mata kuliah, total SKS, dan IPK. Tambah KRS (`INSERT`) dan hapus KRS dengan konfirmasi (`DELETE`). Error KRS ganda dan pelanggaran constraint ditampilkan sebagai pesan yang ramah.
4. Jika koneksi gagal, banner merah muncul di atas window dengan tombol Coba Lagi, dan aplikasi tidak crash.
5. Status bar: server, database, jumlah baris dimuat, dan waktu refresh terakhir.

**Menjalankan**

```
export STUDENTDB_CONN="Server=localhost,1433;Database=StudentRegistrationDB;User Id=sa;Password=$MSSQL_SA_PASSWORD;TrustServerCertificate=True;Connect Timeout=5"
dotnet run --project StudentRegistration
```

Alternatif: salin `StudentRegistration/appsettings.example.json` menjadi `appsettings.json` lalu isi password.

**Membuat ulang bukti dan screenshot**

```
bash tools/run_sql_evidence.sh                  # bukti SQL (docs/sql-output dan docs/images/sql-*.png)
dotnet test tests/StudentRegistration.Tests     # screenshot aplikasi (docs/images/app-*.png)
```

`run_sql_evidence.sh` memerlukan Python dengan Pillow (`pip install pillow`).

## Pengujian Aplikasi

Pengujian memakai database terpisah `StudentRegistrationDB_Test` yang dibuat ulang dari script SQL yang sama pada setiap skenario. Karena itu status bar pada screenshot menampilkan nama database uji. Jam pada status bar dibuat tetap (14:30:15) agar gambar stabil. Selain gambar, setiap skenario meng-assert isi DataGrid, label, dan isi database.

| No | Skenario | Hasil yang Diharapkan | Hasil |
|---|---|---|---|
| 1 | Tampilan awal tab Mahasiswa | 8 baris, total 8, status terhubung. | Sesuai |
| 2 | Filter program studi | 3 baris, total tetap 8. | Sesuai |
| 3 | Refresh setelah data berubah | Baris baru muncul setelah Refresh. | Sesuai |
| 4 | Tab Program Studi | 5 bar, lebar sebanding. | Sesuai |
| 5 | Tab KRS | 4 baris, SKS 13, IPK 3,45. | Sesuai |
| 6 | Tambah KRS | Baris bertambah, data ada di database. | Sesuai |
| 7 | KRS ganda | Dialog error, data tidak bertambah. | Sesuai |
| 8 | Konfirmasi hapus KRS | Dialog konfirmasi tampil. | Sesuai |
| 9 | Setelah hapus KRS | Baris hilang, SKS 9, IPK 3,75. | Sesuai |
| 10 | Koneksi gagal | Banner error, aplikasi tetap hidup. | Sesuai |

**1. Tampilan awal tab Mahasiswa**

Data mahasiswa dari JOIN tampil di DataGrid. Label menunjukkan "Total Mahasiswa: 8" dari `SELECT COUNT(*)`. Status bar menunjukkan koneksi, jumlah baris, dan waktu refresh.

![Tampilan awal tab Mahasiswa](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/app-01-mahasiswa.png)

**2. Filter program studi**

Filter Teknik Informatika dipilih. Hanya 3 baris tampil lewat query `WHERE ProgramId = @programId`, sedangkan total tetap 8.

![Filter program studi](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/app-02-filter-prodi.png)

**3. Refresh setelah data berubah**

Satu mahasiswa baru disisipkan langsung lewat SQL. Tampilan belum berubah sampai tombol Refresh diklik, lalu baris ke-9 muncul dan total menjadi 9. ID barisnya 12 karena beberapa nomor IDENTITY terpakai oleh INSERT yang gagal pada uji constraint.

![Refresh setelah data berubah](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/app-03-refresh.png)

**4. Tab Program Studi**

Jumlah mahasiswa per program studi tampil sebagai bar horizontal. Lebar bar sebanding dengan jumlah, dan prodi tanpa mahasiswa (DKV) menampilkan bar minimal.

![Tab Program Studi](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/app-04-program-studi.png)

**5. Tab KRS**

Mahasiswa 20231001 dipilih. Empat mata kuliah tampil, total SKS 13, dan IPK 3,45 dari tiga nilai yang sudah ada (nilai kosong diabaikan).

![Tab KRS](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/app-05-krs.png)

**6. Tambah KRS**

Mata kuliah IF102 ditambahkan untuk mahasiswa 20231003 tanpa nilai. Baris baru muncul, total SKS menjadi 13, dan pesan sukses tampil.

![Tambah KRS](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/app-06-tambah-krs.png)

**7. KRS ganda**

IF101 pada term 2025/2026 Gasal sudah diambil mahasiswa 20231001. SQL Server menolak (error 2627) dan aplikasi menampilkan dialog dengan pesan yang ramah.

![KRS ganda](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/app-07-krs-ganda.png)

**8. Konfirmasi hapus KRS**

Tombol hapus pada baris IF201 diklik. Overlay konfirmasi muncul. Memilih Batal membiarkan data tetap.

![Konfirmasi hapus KRS](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/app-08-konfirmasi-hapus.png)

**9. Setelah hapus KRS**

Setelah memilih Ya, baris IF201 hilang dari tabel dan dari database. Total SKS menjadi 9 dan IPK menjadi 3,75.

![Setelah hapus KRS](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/app-09-setelah-hapus.png)

**10. Koneksi gagal**

Connection string dengan password salah. Aplikasi tidak crash: banner merah muncul di atas window dengan tombol Coba Lagi, dan status bar menyatakan tidak terhubung.

![Koneksi gagal](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-06-sqlserver-adonet/docs/images/app-10-koneksi-gagal.png)

## Checkpoint

**Lab 1**

- [x] SQL Server berjalan dan versinya tampil (`SELECT @@VERSION`).
- [x] Database `StudentRegistrationDB` dibuat.
- [x] Tabel Programs dan Students dibuat dengan constraint bernama (PK, UQ, DF, FK).
- [x] Seed 5 program studi dan 5 mahasiswa sesuai modul.
- [x] Mini Assignment: 3 mahasiswa baru (TI, SI, TE) dan query `ORDER BY`.
- [x] Query SELECT, JOIN, uji FK dan UNIQUE, Challenge 1 sampai 4.
- [x] Tabel tambahan Courses dan Enrollments, view, serta query SKS dan IPK.
- [x] Pelanggaran constraint diuji dan ditolak.
- [x] File `.sql` dapat dijalankan berulang.

**Lab 2**

- [x] Project aplikasi dengan folder Models dan Repositories.
- [x] Koneksi ke SQL Server dengan `SqlConnection`.
- [x] Data dibaca dengan `SqlCommand` dan `SqlDataReader` (`GetOrdinal`, `IsDBNull`).
- [x] Data ditampilkan di DataGrid dari hasil JOIN.
- [x] Tombol Refresh.
- [x] Mini Challenge: tanggal lahir `dd/MM/yyyy`, kolom tambahan, dan label total mahasiswa.
- [x] Input pengguna lewat `SqlParameter`.
- [x] Koneksi gagal ditangani tanpa crash.

## Kendala dan Solusi

| Kendala | Solusi |
|---|---|
| SQL Server Express, SSMS, dan WPF tidak tersedia di Linux | Memakai SQL Server 2022 di Docker, `sqlcmd`, dan Avalonia |
| Port 1433 sudah dipakai container Minggu 5 | Memakai container yang sama (`SQL_CONTAINER=studentdb-sql`); database tetap terpisah (`StudentRegistrationDB`), dan `docker-compose.yml` folder ini siap dipakai sendiri |
| Nama `Program` bentrok: kelas entry point `StudentRegistration.Program` dan model `StudentRegistration.Models.Program` | Model berada di namespace `Models`, dan repository memakai alias `using ProgramModel = StudentRegistration.Models.Program;` |
| Tidak ada SSMS untuk screenshot hasil query | Output asli `sqlcmd` disimpan sebagai teks lalu dirender menjadi PNG dengan Pillow (`tools/render_terminal.py`); isinya tidak diedit |
| Pillow belum terpasang | `pip install pillow` |
| Output `@@VERSION` berisi karakter tab | Renderer mengubah tab menjadi spasi agar teks tidak hilang saat digambar |
| `Credits` bertipe `TINYINT` | Dibaca dengan `GetByte`, bukan `GetInt32` |
| Nomor ID mahasiswa melompat (baris baru bernomor 12, bukan 9) | INSERT yang gagal pada uji constraint tetap memakai nomor `IDENTITY`. Ini perilaku normal SQL Server |
| Kolom DataGrid terpotong (telepon, tanggal, alamat) | Menyesuaikan lebar kolom, memakai font 12, dan menampilkan kolom Dibuat tanpa jam |
| Tombol hapus berada di dalam template baris DataGrid | Event `Click` ditangkap di level DataGrid, lalu tombol dan barisnya dicari dari `e.Source` |
| Dialog overlay perlu diuji | Dialog berupa `Task` dengan `TaskCompletionSource`; test membaca teks dialog dan mengklik tombolnya lewat kontrol bernama |

## Link GitHub

https://github.com/Sakuya133/PBKK/tree/master/minggu-06-sqlserver-adonet
