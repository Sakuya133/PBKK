using System;

namespace StudentRegistration.Models;

/// <summary>Satu baris data mahasiswa beserta nama program studinya (hasil JOIN).</summary>
public class Student
{
    public int StudentId { get; set; }
    public string NIM { get; set; } = "";
    public string FullName { get; set; } = "";
    public string ProgramName { get; set; } = "";
    public DateTime DateOfBirth { get; set; }
    public string? PhoneNumber { get; set; }
    public string? Address { get; set; }
    public DateTime CreatedAt { get; set; }

    // Properti tampilan untuk DataGrid
    public string DateOfBirthText => DateOfBirth.ToString("dd/MM/yyyy");
    public string CreatedAtText => CreatedAt.ToString("dd/MM/yyyy");
    public string PhoneText => PhoneNumber ?? "-";
    public string AddressText => Address ?? "-";

    // Teks pada ComboBox pilihan mahasiswa
    public string Label => $"{NIM} - {FullName}";
}
