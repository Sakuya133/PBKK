using System.Collections.Generic;
using System.Threading.Tasks;
using StudentManager.Models;

namespace StudentManager.Data;

/// <summary>Dilempar repository saat NIM melanggar constraint UNIQUE.</summary>
public class NimDuplikatException : System.Exception
{
    public NimDuplikatException(System.Exception inner) : base("NIM sudah terdaftar.", inner) { }
}

public interface IStudentRepository
{
    /// <summary>Mengambil data; kata kunci kosong berarti semua data.</summary>
    Task<List<Student>> GetAllAsync(string? kataKunci = null);
    Task<bool> NimSudahAdaAsync(string nim, int? kecualiId = null);
    Task InsertAsync(Student s);
    Task UpdateAsync(Student s);
    Task DeleteAsync(int id);
    /// <summary>Statistik dari seluruh data (tidak terpengaruh pencarian).</summary>
    Task<StudentStats> GetStatsAsync();
}
