using System;
using System.Linq;

namespace StudentManager.Models;

/// <summary>Model data mahasiswa (sesuai tabel Students).</summary>
public class Student
{
    public int Id { get; set; }
    public string NIM { get; set; } = "";
    public string Nama { get; set; } = "";
    public string Jurusan { get; set; } = "";
    public string Gender { get; set; } = "";
    public string? Email { get; set; }

    // Nomor urut di tabel (bukan kolom database)
    public int No { get; set; }

    // Properti bantu untuk tampilan (avatar dan badge jurusan)
    public string Inisial => string.Concat(
        Nama.Split(' ', StringSplitOptions.RemoveEmptyEntries).Take(2).Select(k => char.ToUpper(k[0])));
    public bool IsInformatika => Jurusan == "Informatika";
    public bool IsSistemInformasi => Jurusan == "Sistem Informasi";
    public bool IsTeknologiInformasi => Jurusan == "Teknologi Informasi";
    public bool IsDataScience => Jurusan == "Data Science";
}

/// <summary>Ringkasan statistik yang dihitung dari seluruh data di database.</summary>
public record StudentStats(int Total, int Informatika, int SistemInformasi, int LakiLaki, int Perempuan);
