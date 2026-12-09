/* ============================================================================
   db_student_registration.sql
   Hands-On Lab 1: database StudentRegistrationDB (SQL Server 2022)
   Studi kasus: Student Management dengan KRS (Courses dan Enrollments).
   Script idempoten: boleh dijalankan berulang kali.
   Menjalankan: sqlcmd -S localhost,1433 -U sa -P <password> -C -i db_student_registration.sql
   Penanda "[[BUKTI ...]]" dipakai tools/run_sql_evidence.sh untuk mengambil
   query bukti dari script ini.
   ============================================================================ */

-- ---------------------------------------------------------------------------
-- 1. Database
-- ---------------------------------------------------------------------------
IF DB_ID(N'StudentRegistrationDB') IS NULL
    CREATE DATABASE StudentRegistrationDB;
GO

USE StudentRegistrationDB;
GO

SELECT DB_NAME() AS DatabaseAktif;
GO

-- ---------------------------------------------------------------------------
-- 2. Hapus objek lama (urutan: view, lalu tabel anak ke tabel induk)
-- ---------------------------------------------------------------------------
DROP VIEW  IF EXISTS dbo.vw_StudentGpa;
DROP VIEW  IF EXISTS dbo.vw_EnrollmentDetail;
DROP VIEW  IF EXISTS dbo.vw_StudentDetail;
DROP TABLE IF EXISTS dbo.Enrollments;
DROP TABLE IF EXISTS dbo.Courses;
DROP TABLE IF EXISTS dbo.Students;
DROP TABLE IF EXISTS dbo.Programs;
GO

-- ---------------------------------------------------------------------------
-- 3. Tabel
-- ---------------------------------------------------------------------------
CREATE TABLE dbo.Programs (
    ProgramId   INT IDENTITY(1,1) NOT NULL,
    ProgramCode VARCHAR(10)  NOT NULL,
    ProgramName VARCHAR(100) NOT NULL,
    CONSTRAINT PK_Programs PRIMARY KEY (ProgramId),
    CONSTRAINT UQ_Programs_ProgramCode UNIQUE (ProgramCode)
);
GO

CREATE TABLE dbo.Students (
    StudentId   INT IDENTITY(1,1) NOT NULL,
    NIM         VARCHAR(20)  NOT NULL,
    FullName    VARCHAR(100) NOT NULL,
    ProgramId   INT          NOT NULL,
    DateOfBirth DATE         NOT NULL,
    PhoneNumber VARCHAR(20)  NULL,
    Address     VARCHAR(200) NULL,
    CreatedAt   DATETIME2(0) NOT NULL
        CONSTRAINT DF_Students_CreatedAt DEFAULT SYSDATETIME(),
    CONSTRAINT PK_Students PRIMARY KEY (StudentId),
    CONSTRAINT UQ_Students_NIM UNIQUE (NIM),
    CONSTRAINT FK_Students_Programs FOREIGN KEY (ProgramId)
        REFERENCES dbo.Programs (ProgramId),
    CONSTRAINT CK_Students_NIM_Numeric CHECK (NIM NOT LIKE '%[^0-9]%')
);
GO

-- Tambahan studi kasus: mata kuliah milik program studi
CREATE TABLE dbo.Courses (
    CourseId   INT IDENTITY(1,1) NOT NULL,
    CourseCode VARCHAR(10)  NOT NULL,
    CourseName VARCHAR(100) NOT NULL,
    Credits    TINYINT      NOT NULL,
    ProgramId  INT          NOT NULL,
    CreatedAt  DATETIME2(0) NOT NULL
        CONSTRAINT DF_Courses_CreatedAt DEFAULT SYSDATETIME(),
    CONSTRAINT PK_Courses PRIMARY KEY (CourseId),
    CONSTRAINT UQ_Courses_CourseCode UNIQUE (CourseCode),
    CONSTRAINT CK_Courses_Credits CHECK (Credits BETWEEN 1 AND 6),
    CONSTRAINT FK_Courses_Programs FOREIGN KEY (ProgramId)
        REFERENCES dbo.Programs (ProgramId)
);
GO

-- Tambahan studi kasus: KRS, penghubung many-to-many Students dan Courses
CREATE TABLE dbo.Enrollments (
    EnrollmentId INT IDENTITY(1,1) NOT NULL,
    StudentId    INT          NOT NULL,
    CourseId     INT          NOT NULL,
    AcademicTerm VARCHAR(20)  NOT NULL,
    Grade        VARCHAR(2)   NULL,
    EnrolledAt   DATETIME2(0) NOT NULL
        CONSTRAINT DF_Enrollments_EnrolledAt DEFAULT SYSDATETIME(),
    CONSTRAINT PK_Enrollments PRIMARY KEY (EnrollmentId),
    CONSTRAINT FK_Enrollments_Students FOREIGN KEY (StudentId)
        REFERENCES dbo.Students (StudentId),
    CONSTRAINT FK_Enrollments_Courses FOREIGN KEY (CourseId)
        REFERENCES dbo.Courses (CourseId),
    CONSTRAINT CK_Enrollments_Grade
        CHECK (Grade IN ('A', 'AB', 'B', 'BC', 'C', 'D', 'E')),
    CONSTRAINT UQ_Enrollments_Student_Course_Term
        UNIQUE (StudentId, CourseId, AcademicTerm)
);
GO

-- ---------------------------------------------------------------------------
-- 4. Data awal (seed)
-- ---------------------------------------------------------------------------
INSERT INTO dbo.Programs (ProgramCode, ProgramName) VALUES
    ('TI', 'Teknik Informatika'),
    ('SI', 'Sistem Informasi'),
    ('TE', 'Teknik Elektro'),
    ('TS', 'Teknik Sipil'),
    ('MJ', 'Manajemen');
GO

-- 5 mahasiswa awal
INSERT INTO dbo.Students (NIM, FullName, ProgramId, DateOfBirth, PhoneNumber, Address)
VALUES
    ('20231001', 'Ahmad Fauzi',       (SELECT ProgramId FROM dbo.Programs WHERE ProgramCode = 'TI'), '2004-03-12', '081234560001', 'Jl. Kenanga No. 12, Surabaya'),
    ('20231002', 'Siti Nurhaliza',    (SELECT ProgramId FROM dbo.Programs WHERE ProgramCode = 'SI'), '2004-07-25', '081234560002', 'Jl. Melati No. 5, Sidoarjo'),
    ('20231003', 'Budi Santoso',      (SELECT ProgramId FROM dbo.Programs WHERE ProgramCode = 'TE'), '2003-11-02', '081234560003', 'Jl. Mawar No. 8, Gresik'),
    ('20231004', 'Putu Ayu Lestari',  (SELECT ProgramId FROM dbo.Programs WHERE ProgramCode = 'TI'), '2004-01-19', NULL,           'Jl. Anggrek No. 3, Denpasar'),
    ('20231005', 'Dewi Kartika Sari', (SELECT ProgramId FROM dbo.Programs WHERE ProgramCode = 'SI'), '2004-05-30', '081234560005', NULL);
GO

-- Mini Assignment: 3 mahasiswa baru (TI, SI, TE)
INSERT INTO dbo.Students (NIM, FullName, ProgramId, DateOfBirth, PhoneNumber, Address)
VALUES
    ('20231006', 'Rizky Pratama',   (SELECT ProgramId FROM dbo.Programs WHERE ProgramCode = 'TI'), '2004-09-08', '081234560006', 'Jl. Dahlia No. 21, Malang'),
    ('20231007', 'Maria Gabriella', (SELECT ProgramId FROM dbo.Programs WHERE ProgramCode = 'SI'), '2004-12-14', '081234560007', 'Jl. Cempaka No. 9, Surabaya'),
    ('20231008', 'Made Wirawan',    (SELECT ProgramId FROM dbo.Programs WHERE ProgramCode = 'TE'), '2003-08-27', '081234560008', 'Jl. Teratai No. 17, Singaraja');
GO

-- 9 mata kuliah
INSERT INTO dbo.Courses (CourseCode, CourseName, Credits, ProgramId)
SELECT v.Kode, v.Nama, v.Sks, p.ProgramId
FROM (VALUES
    ('IF101', 'Pemrograman Dasar',                 3, 'TI'),
    ('IF102', 'Basis Data',                        3, 'TI'),
    ('IF201', 'Pemrograman Berorientasi Objek',    4, 'TI'),
    ('IS101', 'Pengantar Sistem Informasi',        3, 'SI'),
    ('IS102', 'Analisis dan Perancangan Sistem',   3, 'SI'),
    ('IS201', 'Manajemen Proyek TI',               2, 'SI'),
    ('EE101', 'Rangkaian Listrik',                 4, 'TE'),
    ('EE102', 'Elektronika Dasar',                 3, 'TE'),
    ('TS101', 'Statika',                           3, 'TS')
) AS v(Kode, Nama, Sks, KodeProdi)
JOIN dbo.Programs p ON p.ProgramCode = v.KodeProdi;
GO

-- 22 data KRS (sebagian Grade masih NULL)
INSERT INTO dbo.Enrollments (StudentId, CourseId, AcademicTerm, Grade)
SELECT s.StudentId, c.CourseId, v.Term, v.Grade
FROM (VALUES
    ('20231001', 'IF101', '2025/2026 Gasal', 'A'),
    ('20231001', 'IF102', '2025/2026 Gasal', 'AB'),
    ('20231001', 'IF201', '2025/2026 Genap', 'B'),
    ('20231001', 'IS101', '2026/2027 Gasal', NULL),
    ('20231002', 'IS101', '2025/2026 Gasal', 'A'),
    ('20231002', 'IS102', '2025/2026 Gasal', 'B'),
    ('20231002', 'IF101', '2025/2026 Genap', 'BC'),
    ('20231002', 'IS201', '2026/2027 Gasal', NULL),
    ('20231003', 'EE101', '2025/2026 Gasal', 'B'),
    ('20231003', 'EE102', '2025/2026 Gasal', 'C'),
    ('20231003', 'IF101', '2025/2026 Genap', 'AB'),
    ('20231004', 'IF101', '2025/2026 Gasal', 'A'),
    ('20231004', 'IF102', '2025/2026 Gasal', 'A'),
    ('20231004', 'IF201', '2026/2027 Gasal', NULL),
    ('20231005', 'IS101', '2025/2026 Gasal', 'BC'),
    ('20231005', 'IS102', '2025/2026 Genap', 'D'),
    ('20231005', 'IS201', '2026/2027 Gasal', NULL),
    ('20231006', 'IF101', '2026/2027 Gasal', NULL),
    ('20231006', 'IF102', '2026/2027 Gasal', NULL),
    ('20231007', 'IS101', '2026/2027 Gasal', NULL),
    ('20231008', 'EE101', '2026/2027 Gasal', 'B'),
    ('20231008', 'EE102', '2026/2027 Gasal', NULL)
) AS v(Nim, Kode, Term, Grade)
JOIN dbo.Students s ON s.NIM = v.Nim
JOIN dbo.Courses  c ON c.CourseCode = v.Kode;
GO

-- ---------------------------------------------------------------------------
-- 5. View
-- ---------------------------------------------------------------------------
CREATE VIEW dbo.vw_StudentDetail AS
SELECT s.StudentId, s.NIM, s.FullName, p.ProgramCode, p.ProgramName,
       s.DateOfBirth, s.PhoneNumber, s.Address, s.CreatedAt
FROM dbo.Students s
JOIN dbo.Programs p ON p.ProgramId = s.ProgramId;
GO

CREATE VIEW dbo.vw_EnrollmentDetail AS
SELECT e.EnrollmentId, e.StudentId, s.NIM, s.FullName,
       c.CourseId, c.CourseCode, c.CourseName, c.Credits,
       p.ProgramName AS CourseProgram,
       e.AcademicTerm, e.Grade, e.EnrolledAt
FROM dbo.Enrollments e
JOIN dbo.Students s ON s.StudentId = e.StudentId
JOIN dbo.Courses  c ON c.CourseId  = e.CourseId
JOIN dbo.Programs p ON p.ProgramId = c.ProgramId;
GO

-- IPK sederhana: A=4, AB=3.5, B=3, BC=2.5, C=2, D=1, E=0, dibobot SKS, Grade NULL diabaikan
CREATE VIEW dbo.vw_StudentGpa AS
SELECT StudentId, NIM, FullName,
       SUM(Credits) AS SksBernilai,
       CAST(SUM(Bobot * Credits) * 1.0 / SUM(Credits) AS DECIMAL(3, 2)) AS Ipk
FROM (
    SELECT StudentId, NIM, FullName, Credits,
           CASE Grade WHEN 'A' THEN 4.0 WHEN 'AB' THEN 3.5 WHEN 'B' THEN 3.0
                      WHEN 'BC' THEN 2.5 WHEN 'C' THEN 2.0 WHEN 'D' THEN 1.0
                      WHEN 'E' THEN 0.0 END AS Bobot
    FROM dbo.vw_EnrollmentDetail
    WHERE Grade IS NOT NULL
) x
GROUP BY StudentId, NIM, FullName;
GO

-- ---------------------------------------------------------------------------
-- 6. Query modul
-- ---------------------------------------------------------------------------
-- [[BUKTI 01-version-koneksi]]
SELECT @@VERSION AS VersiSqlServer;
SELECT DB_NAME() AS DatabaseAktif, SUSER_SNAME() AS LoginAktif;
-- [[/BUKTI]]

-- [[BUKTI 02-database]]
SELECT name AS NamaDatabase FROM sys.databases ORDER BY name;
-- [[/BUKTI]]

-- [[BUKTI 03-programs]]
SELECT * FROM Programs;
-- [[/BUKTI]]

-- [[BUKTI 04-students]]
SELECT StudentId, NIM, FullName, ProgramId, DateOfBirth, PhoneNumber FROM Students;
-- [[/BUKTI]]

-- [[BUKTI 05-join]]
SELECT s.StudentId, s.NIM, s.FullName, p.ProgramName
FROM Students s
INNER JOIN Programs p ON p.ProgramId = s.ProgramId
ORDER BY s.StudentId;
-- [[/BUKTI]]

-- Challenge 1: tampilkan NIM, nama, dan kode program studi dengan alias kolom
SELECT s.NIM AS [Nomor Induk], s.FullName AS [Nama Lengkap], p.ProgramCode AS [Kode Prodi]
FROM Students s INNER JOIN Programs p ON p.ProgramId = s.ProgramId;

-- Challenge 2: mahasiswa program studi Teknik Informatika saja
SELECT s.NIM, s.FullName, p.ProgramName
FROM Students s INNER JOIN Programs p ON p.ProgramId = s.ProgramId
WHERE p.ProgramCode = 'TI';

-- Challenge 3: total mahasiswa
SELECT COUNT(*) AS TotalMahasiswa FROM Students;

-- Challenge 4: jumlah mahasiswa per program studi (termasuk prodi tanpa mahasiswa)
-- (hasilnya ada di bukti 07)

-- [[BUKTI 06-mini-assignment]]
SELECT s.NIM, s.FullName, p.ProgramCode, p.ProgramName
FROM Students s
INNER JOIN Programs p ON p.ProgramId = s.ProgramId
WHERE s.NIM IN ('20231006', '20231007', '20231008')
ORDER BY s.FullName;
-- [[/BUKTI]]

-- [[BUKTI 07-count-groupby]]
SELECT COUNT(*) AS TotalMahasiswa FROM Students;
SELECT p.ProgramName, COUNT(s.StudentId) AS JumlahMahasiswa
FROM Programs p
LEFT JOIN Students s ON s.ProgramId = p.ProgramId
GROUP BY p.ProgramName
ORDER BY JumlahMahasiswa DESC, p.ProgramName;
-- [[/BUKTI]]

-- ---------------------------------------------------------------------------
-- 7. Query tambahan studi kasus
-- ---------------------------------------------------------------------------
-- [[BUKTI 08-courses]]
SELECT c.CourseCode, c.CourseName, c.Credits, p.ProgramCode
FROM Courses c
INNER JOIN Programs p ON p.ProgramId = c.ProgramId
ORDER BY c.CourseCode;
-- [[/BUKTI]]

-- [[BUKTI 09-enrollment-detail]]
SELECT EnrollmentId, NIM, CourseCode, Credits, AcademicTerm, Grade
FROM vw_EnrollmentDetail
ORDER BY NIM, AcademicTerm, CourseCode;
-- [[/BUKTI]]

-- [[BUKTI 10-sks-ipk]]
SELECT NIM, FullName, AcademicTerm, SUM(Credits) AS TotalSks
FROM vw_EnrollmentDetail
GROUP BY NIM, FullName, AcademicTerm
ORDER BY NIM, AcademicTerm;

SELECT NIM, FullName, SksBernilai, Ipk
FROM vw_StudentGpa
ORDER BY NIM;
-- [[/BUKTI]]

-- ---------------------------------------------------------------------------
-- 8. Uji constraint (tiap blok terpisah supaya error tidak menghentikan script)
-- ---------------------------------------------------------------------------
-- [[BUKTI 11-uji-constraint]]
BEGIN TRY
    INSERT INTO Students (NIM, FullName, ProgramId, DateOfBirth)
    VALUES ('20239001', 'Uji FK', 99, '2004-01-01');
END TRY
BEGIN CATCH
    PRINT '1. FK ProgramId = 99     -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;

BEGIN TRY
    INSERT INTO Students (NIM, FullName, ProgramId, DateOfBirth)
    VALUES ('20231001', 'Uji NIM Duplikat', 1, '2004-01-01');
END TRY
BEGIN CATCH
    PRINT '2. NIM duplikat 20231001 -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;

BEGIN TRY
    INSERT INTO Students (NIM, FullName, ProgramId, DateOfBirth)
    VALUES ('2023ABCD', 'Uji NIM Huruf', 1, '2004-01-01');
END TRY
BEGIN CATCH
    PRINT '3. NIM berhuruf 2023ABCD -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;

BEGIN TRY
    INSERT INTO Courses (CourseCode, CourseName, Credits, ProgramId)
    VALUES ('XX999', 'Uji SKS', 9, 1);
END TRY
BEGIN CATCH
    PRINT '4. Credits = 9          -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;

BEGIN TRY
    INSERT INTO Enrollments (StudentId, CourseId, AcademicTerm, Grade)
    VALUES (1, 1, '2026/2027 Genap', 'Z');
END TRY
BEGIN CATCH
    PRINT '5. Grade = Z            -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;

BEGIN TRY
    INSERT INTO Enrollments (StudentId, CourseId, AcademicTerm)
    SELECT StudentId, CourseId, AcademicTerm FROM Enrollments WHERE EnrollmentId = 1;
END TRY
BEGIN CATCH
    PRINT '6. KRS ganda            -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;
-- [[/BUKTI]]

-- [[BUKTI 12-struktur]]
SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, IS_NULLABLE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'dbo' AND TABLE_NAME IN ('Programs', 'Students', 'Courses', 'Enrollments')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT fk.name AS NamaFK,
       OBJECT_NAME(fk.parent_object_id) AS TabelAnak,
       OBJECT_NAME(fk.referenced_object_id) AS TabelInduk
FROM sys.foreign_keys fk
ORDER BY fk.name;
-- [[/BUKTI]]
GO
