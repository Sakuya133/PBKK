namespace StudentRegistration.Models;

/// <summary>Model program studi (tabel Programs).</summary>
public class Program
{
    public int ProgramId { get; set; }
    public string ProgramCode { get; set; } = "";
    public string ProgramName { get; set; } = "";
    public bool IsActive { get; set; }
}
