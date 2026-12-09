using System;

namespace StudentRegistration.Models;

/// <summary>Satu baris data mahasiswa beserta nama program studinya (hasil JOIN).</summary>
public class Student
{
    public int StudentId { get; set; }
    public string NIM { get; set; } = "";
    public string Name { get; set; } = "";
    public int ProgramId { get; set; }
    public string ProgramName { get; set; } = "";   // dari JOIN dengan Programs
    public DateTime? BirthDate { get; set; }
    public string? Address { get; set; }
    public string? PhoneNumber { get; set; }
    public DateTime CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }

    // Properti tampilan untuk DataGrid
    public string BirthDateText => BirthDate?.ToString("dd/MM/yyyy") ?? "-";
    public string PhoneText => PhoneNumber ?? "-";
    public string AddressText => Address ?? "-";
    public string CreatedAtText => CreatedAt.ToString("dd/MM/yyyy");

    // Teks pada ComboBox pilihan mahasiswa
    public string Label => $"{NIM} - {Name}";
}
