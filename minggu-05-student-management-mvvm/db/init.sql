-- Skrip inisialisasi StudentDB (aman dijalankan berulang)
IF DB_ID('StudentDB') IS NULL
    CREATE DATABASE StudentDB;
GO

USE StudentDB;
GO

IF OBJECT_ID('dbo.Students', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.Students (
        Id      INT IDENTITY(1,1) PRIMARY KEY,
        NIM     VARCHAR(20)  NOT NULL UNIQUE,
        Nama    VARCHAR(100) NOT NULL,
        Jurusan VARCHAR(100) NOT NULL,
        Gender  VARCHAR(20)  NOT NULL,
        Email   VARCHAR(100) NULL
    );
END
GO

-- Data contoh: hanya disisipkan jika NIM belum ada
INSERT INTO dbo.Students (NIM, Nama, Jurusan, Gender, Email)
SELECT v.NIM, v.Nama, v.Jurusan, v.Gender, v.Email
FROM (VALUES
    ('5025241218', 'Ida Bagus Gde Dimas Sutha Maha', 'Informatika',        'Laki-laki', 'dimas@example.com'),
    ('5025241001', 'Budi Santoso',                   'Informatika',        'Laki-laki', 'budi.santoso@example.com'),
    ('5025241002', 'Siti Nurhaliza',                 'Sistem Informasi',   'Perempuan', 'siti.nurhaliza@example.com'),
    ('5025241003', 'Putu Ayu Lestari',               'Teknologi Informasi','Perempuan', 'putu.lestari@example.com'),
    ('5025241004', 'Ahmad Fauzi',                    'Data Science',       'Laki-laki', 'ahmad.fauzi@example.com'),
    ('5025241005', 'Dewi Kartika Sari',              'Sistem Informasi',   'Perempuan', NULL),
    ('5025241006', 'Rizky Pratama',                  'Informatika',        'Laki-laki', 'rizky.pratama@example.com'),
    ('5025241007', 'Maria Gabriella',                'Data Science',       'Perempuan', 'maria.g@example.com')
) AS v(NIM, Nama, Jurusan, Gender, Email)
WHERE NOT EXISTS (SELECT 1 FROM dbo.Students s WHERE s.NIM = v.NIM);
GO
