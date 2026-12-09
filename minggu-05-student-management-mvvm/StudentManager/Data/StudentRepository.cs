using System;
using System.Collections.Generic;
using System.Threading.Tasks;
using Microsoft.Data.SqlClient;
using StudentManager.Models;

namespace StudentManager.Data;

/// <summary>Akses data dengan ADO.NET. Semua query memakai parameter.</summary>
public class StudentRepository : IStudentRepository
{
    private readonly string _connectionString;

    public StudentRepository(string connectionString) => _connectionString = connectionString;

    private async Task<SqlConnection> BukaAsync()
    {
        var conn = new SqlConnection(_connectionString);
        await conn.OpenAsync();
        return conn;
    }

    public async Task<List<Student>> GetAllAsync(string? kataKunci = null)
    {
        const string sql = @"SELECT Id, NIM, Nama, Jurusan, Gender, Email FROM Students
                             WHERE @q = '' OR NIM LIKE @p OR Nama LIKE @p OR Jurusan LIKE @p OR Email LIKE @p
                             ORDER BY Id";
        var q = (kataKunci ?? "").Trim();

        await using var conn = await BukaAsync();
        await using var cmd = new SqlCommand(sql, conn);
        cmd.Parameters.AddWithValue("@q", q);
        cmd.Parameters.AddWithValue("@p", "%" + Escape(q) + "%");

        var hasil = new List<Student>();
        await using var reader = await cmd.ExecuteReaderAsync();
        int no = 1;
        while (await reader.ReadAsync())
        {
            hasil.Add(new Student
            {
                No = no++,
                Id = reader.GetInt32(0),
                NIM = reader.GetString(1),
                Nama = reader.GetString(2),
                Jurusan = reader.GetString(3),
                Gender = reader.GetString(4),
                Email = reader.IsDBNull(5) ? null : reader.GetString(5)
            });
        }
        return hasil;
    }

    // Karakter khusus LIKE dianggap teks biasa
    private static string Escape(string s) => s.Replace("[", "[[]").Replace("%", "[%]").Replace("_", "[_]");

    public async Task<bool> NimSudahAdaAsync(string nim, int? kecualiId = null)
    {
        const string sql = "SELECT COUNT(1) FROM Students WHERE NIM = @nim AND (@id IS NULL OR Id <> @id)";
        await using var conn = await BukaAsync();
        await using var cmd = new SqlCommand(sql, conn);
        cmd.Parameters.AddWithValue("@nim", nim);
        cmd.Parameters.AddWithValue("@id", (object?)kecualiId ?? DBNull.Value);
        return (int)(await cmd.ExecuteScalarAsync())! > 0;
    }

    public async Task InsertAsync(Student s)
    {
        const string sql = @"INSERT INTO Students (NIM, Nama, Jurusan, Gender, Email)
                             VALUES (@nim, @nama, @jurusan, @gender, @email)";
        await JalankanAsync(sql, s);
    }

    public async Task UpdateAsync(Student s)
    {
        const string sql = @"UPDATE Students SET NIM = @nim, Nama = @nama, Jurusan = @jurusan,
                             Gender = @gender, Email = @email WHERE Id = @id";
        await JalankanAsync(sql, s);
    }

    public async Task DeleteAsync(int id)
    {
        await using var conn = await BukaAsync();
        await using var cmd = new SqlCommand("DELETE FROM Students WHERE Id = @id", conn);
        cmd.Parameters.AddWithValue("@id", id);
        await cmd.ExecuteNonQueryAsync();
    }

    public async Task<StudentStats> GetStatsAsync()
    {
        const string sql = @"SELECT COUNT(*),
            ISNULL(SUM(CASE WHEN Jurusan = 'Informatika' THEN 1 ELSE 0 END), 0),
            ISNULL(SUM(CASE WHEN Jurusan = 'Sistem Informasi' THEN 1 ELSE 0 END), 0),
            ISNULL(SUM(CASE WHEN Gender = 'Laki-laki' THEN 1 ELSE 0 END), 0),
            ISNULL(SUM(CASE WHEN Gender = 'Perempuan' THEN 1 ELSE 0 END), 0)
            FROM Students";
        await using var conn = await BukaAsync();
        await using var cmd = new SqlCommand(sql, conn);
        await using var r = await cmd.ExecuteReaderAsync();
        await r.ReadAsync();
        return new StudentStats(r.GetInt32(0), r.GetInt32(1), r.GetInt32(2), r.GetInt32(3), r.GetInt32(4));
    }

    // Insert dan update memakai parameter yang sama
    private async Task JalankanAsync(string sql, Student s)
    {
        await using var conn = await BukaAsync();
        await using var cmd = new SqlCommand(sql, conn);
        cmd.Parameters.AddWithValue("@id", s.Id);
        cmd.Parameters.AddWithValue("@nim", s.NIM);
        cmd.Parameters.AddWithValue("@nama", s.Nama);
        cmd.Parameters.AddWithValue("@jurusan", s.Jurusan);
        cmd.Parameters.AddWithValue("@gender", s.Gender);
        cmd.Parameters.AddWithValue("@email", (object?)s.Email ?? DBNull.Value);
        try
        {
            await cmd.ExecuteNonQueryAsync();
        }
        catch (SqlException ex) when (ex.Number is 2627 or 2601) // pelanggaran UNIQUE
        {
            throw new NimDuplikatException(ex);
        }
    }
}
