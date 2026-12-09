/* ============================================================================
   db_student_registration.sql
   Hands-On Lab 1: database StudentRegistrationDB (SQL Server 2022)
   Programs dan Students mengikuti modul; Courses dan Enrollments adalah tambahan studi kasus (KRS).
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
CREATE TABLE Programs (
    ProgramId   INT IDENTITY(1,1) CONSTRAINT PK_Programs PRIMARY KEY,
    ProgramCode VARCHAR(20)  NOT NULL CONSTRAINT UQ_Programs_ProgramCode UNIQUE,
    ProgramName VARCHAR(100) NOT NULL,
    IsActive    BIT          NOT NULL CONSTRAINT DF_Programs_IsActive DEFAULT 1,
    CreatedAt   DATETIME2    NOT NULL CONSTRAINT DF_Programs_CreatedAt DEFAULT SYSDATETIME()
);
GO

CREATE TABLE Students (
    StudentId   INT IDENTITY(1,1) CONSTRAINT PK_Students PRIMARY KEY,
    NIM         VARCHAR(20)  NOT NULL CONSTRAINT UQ_Students_NIM UNIQUE,
    Name        VARCHAR(100) NOT NULL,
    ProgramId   INT          NOT NULL,
    BirthDate   DATE         NULL,
    Address     VARCHAR(250) NULL,
    PhoneNumber VARCHAR(20)  NULL,
    CreatedAt   DATETIME2    NOT NULL CONSTRAINT DF_Students_CreatedAt DEFAULT SYSDATETIME(),
    UpdatedAt   DATETIME2    NULL,
    CONSTRAINT FK_Students_Programs FOREIGN KEY (ProgramId) REFERENCES Programs(ProgramId)
);
GO

-- TAMBAHAN (bukan dari modul): NIM hanya boleh berisi angka
ALTER TABLE Students ADD CONSTRAINT CK_Students_NIM_Numeric CHECK (NIM NOT LIKE '%[^0-9]%');
GO

-- TAMBAHAN studi kasus: mata kuliah milik program studi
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

-- TAMBAHAN studi kasus: KRS, penghubung many-to-many Students dan Courses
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
INSERT INTO Programs (ProgramCode, ProgramName) VALUES
    ('TI',  'Teknik Informatika'),
    ('SI',  'Sistem Informasi'),
    ('MNJ', 'Manajemen'),
    ('TE',  'Teknik Elektro'),
    ('DKV', 'Desain Komunikasi Visual');
GO

-- 5 mahasiswa dari modul
INSERT INTO Students (NIM, Name, ProgramId, BirthDate, Address, PhoneNumber) VALUES
    ('20231001', 'Ahmad Rizki',   1, '2003-03-12', 'Jl. Merdeka No. 123, Surabaya',   '081234567890'),
    ('20231002', 'Siti Aisyah',   2, '2004-07-21', 'Jl. Diponegoro No. 45, Surabaya', '082233445566'),
    ('20231003', 'Budi Santoso',  1, '2003-11-05', 'Jl. Ahmad Yani No. 10, Surabaya', '081355667788'),
    ('20231004', 'Citra Lestari', 3, '2004-01-18', 'Jl. Darmo No. 20, Surabaya',      '089900112233'),
    ('20231005', 'Dimas Prayoga', 4, '2003-09-27', 'Jl. Raya ITS, Surabaya',          '081288776655');
GO

-- Mini Assignment: 3 mahasiswa baru (TI, SI, TE)
INSERT INTO Students (NIM, Name, ProgramId, BirthDate, Address, PhoneNumber) VALUES
    ('20231006', 'Eka Putra Wijaya',  1, '2004-05-09', 'Jl. Kertajaya No. 77, Surabaya',  '085711223344'),
    ('20231007', 'Fitri Handayani',   2, '2003-12-30', 'Jl. Raya Darmo No. 8, Surabaya',  '087855667700'),
    ('20231008', 'Gilang Ramadhan',   4, '2004-02-14', 'Jl. Manyar Kertoarjo No. 3, Surabaya', NULL);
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
    ('MN101', 'Pengantar Manajemen',              3, 'MNJ')
) AS v(Kode, Nama, Sks, KodeProdi)
JOIN Programs p ON p.ProgramCode = v.KodeProdi;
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
SELECT s.StudentId, s.NIM, s.Name, p.ProgramCode, p.ProgramName,
       s.BirthDate, s.Address, s.PhoneNumber, s.CreatedAt, s.UpdatedAt
FROM dbo.Students s
JOIN dbo.Programs p ON p.ProgramId = s.ProgramId;
GO

CREATE VIEW dbo.vw_EnrollmentDetail AS
SELECT e.EnrollmentId, e.StudentId, s.NIM, s.Name AS StudentName,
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
SELECT StudentId, NIM, StudentName,
       SUM(Credits) AS SksBernilai,
       CAST(SUM(Bobot * Credits) * 1.0 / SUM(Credits) AS DECIMAL(3, 2)) AS Ipk
FROM (
    SELECT StudentId, NIM, StudentName, Credits,
           CASE Grade WHEN 'A' THEN 4.0 WHEN 'AB' THEN 3.5 WHEN 'B' THEN 3.0
                      WHEN 'BC' THEN 2.5 WHEN 'C' THEN 2.0 WHEN 'D' THEN 1.0
                      WHEN 'E' THEN 0.0 END AS Bobot
    FROM dbo.vw_EnrollmentDetail
    WHERE Grade IS NOT NULL
) x
GROUP BY StudentId, NIM, StudentName;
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
SELECT StudentId, NIM, Name, ProgramId, BirthDate, PhoneNumber FROM Students;
-- [[/BUKTI]]

-- JOIN (modul)
-- [[BUKTI 05-join]]
SELECT s.StudentId, s.NIM, s.Name, p.ProgramCode, p.ProgramName, s.BirthDate, s.PhoneNumber
FROM Students s
INNER JOIN Programs p ON s.ProgramId = p.ProgramId;
-- [[/BUKTI]]

-- Uji FK dan UNIQUE (modul): kedua INSERT harus ditolak, dibungkus TRY/CATCH
-- [[BUKTI 06-uji-fk-unique]]
BEGIN TRY
    INSERT Students (NIM, Name, ProgramId) VALUES ('20231099', 'Test Student', 99);
END TRY
BEGIN CATCH
    PRINT 'Uji FK     (ProgramId = 99)      -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;

BEGIN TRY
    INSERT Students (NIM, Name, ProgramId) VALUES ('20231001', 'Mahasiswa Duplikat', 1);
END TRY
BEGIN CATCH
    PRINT 'Uji UNIQUE (NIM 20231001 ganda)  -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;
-- [[/BUKTI]]

-- Challenge 1
-- [[BUKTI 07a-challenge-1]]
SELECT * FROM Students;
-- [[/BUKTI]]

-- Challenge 2
-- [[BUKTI 07b-challenge-2]]
SELECT s.NIM, s.Name, p.ProgramName
FROM Students s
INNER JOIN Programs p ON s.ProgramId = p.ProgramId
WHERE p.ProgramCode = 'TI';
-- [[/BUKTI]]

-- Challenge 3
-- [[BUKTI 07c-challenge-3]]
SELECT COUNT(*) AS TotalMahasiswa FROM Students;
-- [[/BUKTI]]

-- Challenge 4
-- [[BUKTI 07d-challenge-4]]
SELECT p.ProgramName, COUNT(s.StudentId) AS JumlahMahasiswa
FROM Programs p
LEFT JOIN Students s ON p.ProgramId = s.ProgramId
GROUP BY p.ProgramId, p.ProgramName;
-- [[/BUKTI]]

-- Mini Assignment
-- [[BUKTI 08-mini-assignment]]
SELECT s.NIM, s.Name, p.ProgramName, s.BirthDate, s.PhoneNumber
FROM Students s
INNER JOIN Programs p ON s.ProgramId = p.ProgramId
ORDER BY s.Name;
-- [[/BUKTI]]

-- ---------------------------------------------------------------------------
-- 7. Query tambahan studi kasus
-- ---------------------------------------------------------------------------
-- [[BUKTI 09-courses]]
SELECT c.CourseCode, c.CourseName, c.Credits, p.ProgramCode
FROM Courses c
INNER JOIN Programs p ON p.ProgramId = c.ProgramId
ORDER BY c.CourseCode;
-- [[/BUKTI]]

-- [[BUKTI 10-enrollment-detail]]
SELECT EnrollmentId, NIM, CourseCode, Credits, AcademicTerm, Grade
FROM vw_EnrollmentDetail
ORDER BY NIM, AcademicTerm, CourseCode;
-- [[/BUKTI]]

-- [[BUKTI 11-sks-ipk]]
SELECT NIM, StudentName, AcademicTerm, SUM(Credits) AS TotalSks
FROM vw_EnrollmentDetail
GROUP BY NIM, StudentName, AcademicTerm
ORDER BY NIM, AcademicTerm;

SELECT NIM, StudentName, SksBernilai, Ipk
FROM vw_StudentGpa
ORDER BY NIM;
-- [[/BUKTI]]

-- ---------------------------------------------------------------------------
-- 8. Uji constraint tambahan (tiap blok terpisah supaya error tidak menghentikan script)
-- ---------------------------------------------------------------------------
-- [[BUKTI 12-uji-constraint-tambahan]]
BEGIN TRY
    INSERT INTO Students (NIM, Name, ProgramId) VALUES ('2023ABCD', 'Uji NIM Huruf', 1);
END TRY
BEGIN CATCH
    PRINT '1. NIM berhuruf 2023ABCD -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;

BEGIN TRY
    INSERT INTO Courses (CourseCode, CourseName, Credits, ProgramId)
    VALUES ('XX999', 'Uji SKS', 9, 1);
END TRY
BEGIN CATCH
    PRINT '2. Credits = 9          -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;

BEGIN TRY
    INSERT INTO Enrollments (StudentId, CourseId, AcademicTerm, Grade)
    VALUES (1, 1, '2026/2027 Genap', 'Z');
END TRY
BEGIN CATCH
    PRINT '3. Grade = Z            -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;

BEGIN TRY
    INSERT INTO Enrollments (StudentId, CourseId, AcademicTerm)
    SELECT StudentId, CourseId, AcademicTerm FROM Enrollments WHERE EnrollmentId = 1;
END TRY
BEGIN CATCH
    PRINT '4. KRS ganda            -> ERROR ' + CAST(ERROR_NUMBER() AS VARCHAR(10)) + ': ' + ERROR_MESSAGE();
END CATCH;
-- [[/BUKTI]]

-- [[BUKTI 13-struktur]]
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
