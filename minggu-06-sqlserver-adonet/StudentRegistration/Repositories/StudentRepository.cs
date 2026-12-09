using System;
using System.Collections.Generic;
using Microsoft.Data.SqlClient;
using StudentRegistration.Models;
// Alias: nama "Program" bentrok dengan kelas entry point StudentRegistration.Program
using ProgramModel = StudentRegistration.Models.Program;

namespace StudentRegistration.Repositories;

/// <summary>Akses data mahasiswa dan program studi dengan ADO.NET.</summary>
public class StudentRepository
{
    private const string SelectStudent = @"SELECT s.StudentId, s.NIM, s.FullName, p.ProgramName,
            s.DateOfBirth, s.PhoneNumber, s.Address, s.CreatedAt
        FROM Students s
        INNER JOIN Programs p ON p.ProgramId = s.ProgramId";

    private readonly string _connectionString;

    public StudentRepository(string connectionString) => _connectionString = connectionString;

    /// <summary>Semua mahasiswa; jika programId diisi, hanya program studi itu.</summary>
    public List<Student> GetAll(int? programId = null)
    {
        var sql = SelectStudent + (programId == null ? "" : " WHERE s.ProgramId = @programId") + " ORDER BY s.StudentId";
        var hasil = new List<Student>();

        using var conn = new SqlConnection(_connectionString);
        conn.Open();
        using var cmd = new SqlCommand(sql, conn);
        if (programId != null) cmd.Parameters.AddWithValue("@programId", programId.Value);

        using var reader = cmd.ExecuteReader();
        // GetOrdinal: ambil indeks kolom berdasarkan nama
        int iId = reader.GetOrdinal("StudentId"), iNim = reader.GetOrdinal("NIM"),
            iNama = reader.GetOrdinal("FullName"), iProdi = reader.GetOrdinal("ProgramName"),
            iLahir = reader.GetOrdinal("DateOfBirth"), iTelp = reader.GetOrdinal("PhoneNumber"),
            iAlamat = reader.GetOrdinal("Address"), iBuat = reader.GetOrdinal("CreatedAt");

        while (reader.Read())
        {
            hasil.Add(new Student
            {
                StudentId = reader.GetInt32(iId),
                NIM = reader.GetString(iNim),
                FullName = reader.GetString(iNama),
                ProgramName = reader.GetString(iProdi),
                DateOfBirth = reader.GetDateTime(iLahir),
                // Kolom yang boleh NULL dicek dengan IsDBNull
                PhoneNumber = reader.IsDBNull(iTelp) ? null : reader.GetString(iTelp),
                Address = reader.IsDBNull(iAlamat) ? null : reader.GetString(iAlamat),
                CreatedAt = reader.GetDateTime(iBuat)
            });
        }
        return hasil;
    }

    /// <summary>Jumlah seluruh mahasiswa (tidak terpengaruh filter).</summary>
    public int CountAll()
    {
        using var conn = new SqlConnection(_connectionString);
        conn.Open();
        using var cmd = new SqlCommand("SELECT COUNT(*) FROM Students", conn);
        return (int)cmd.ExecuteScalar()!;
    }

    public List<ProgramModel> GetPrograms()
    {
        var hasil = new List<ProgramModel>();
        using var conn = new SqlConnection(_connectionString);
        conn.Open();
        using var cmd = new SqlCommand("SELECT ProgramId, ProgramCode, ProgramName FROM Programs ORDER BY ProgramName", conn);
        using var reader = cmd.ExecuteReader();
        while (reader.Read())
        {
            hasil.Add(new ProgramModel
            {
                ProgramId = reader.GetInt32(reader.GetOrdinal("ProgramId")),
                ProgramCode = reader.GetString(reader.GetOrdinal("ProgramCode")),
                ProgramName = reader.GetString(reader.GetOrdinal("ProgramName"))
            });
        }
        return hasil;
    }

    /// <summary>Jumlah mahasiswa per program studi (LEFT JOIN agar prodi kosong tetap tampil).</summary>
    public List<ProgramSummary> GetProgramSummaries()
    {
        const string sql = @"SELECT p.ProgramCode, p.ProgramName, COUNT(s.StudentId) AS StudentCount
            FROM Programs p
            LEFT JOIN Students s ON s.ProgramId = p.ProgramId
            GROUP BY p.ProgramCode, p.ProgramName
            ORDER BY StudentCount DESC, p.ProgramName";
        var hasil = new List<ProgramSummary>();
        using var conn = new SqlConnection(_connectionString);
        conn.Open();
        using var cmd = new SqlCommand(sql, conn);
        using var reader = cmd.ExecuteReader();
        while (reader.Read())
        {
            hasil.Add(new ProgramSummary
            {
                ProgramCode = reader.GetString(reader.GetOrdinal("ProgramCode")),
                ProgramName = reader.GetString(reader.GetOrdinal("ProgramName")),
                StudentCount = reader.GetInt32(reader.GetOrdinal("StudentCount"))
            });
        }
        return hasil;
    }
}
