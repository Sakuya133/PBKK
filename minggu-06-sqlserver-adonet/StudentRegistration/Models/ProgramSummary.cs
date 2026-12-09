namespace StudentRegistration.Models;

/// <summary>Jumlah mahasiswa per program studi (hasil GROUP BY).</summary>
public class ProgramSummary
{
    public string ProgramCode { get; set; } = "";
    public string ProgramName { get; set; } = "";
    public int StudentCount { get; set; }
}
