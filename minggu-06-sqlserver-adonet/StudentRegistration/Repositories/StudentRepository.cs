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
    private const string SelectStudent = @"SELECT s.StudentId, s.NIM, s.Name, s.ProgramId, p.ProgramName,
            s.BirthDate, s.Address, s.PhoneNumber, s.CreatedAt, s.UpdatedAt
        FROM Students s
        INNER JOIN Programs p ON s.ProgramId = p.ProgramId";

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
            iNama = reader.GetOrdinal("Name"), iProgId = reader.GetOrdinal("ProgramId"),
            iProdi = reader.GetOrdinal("ProgramName"), iLahir = reader.GetOrdinal("BirthDate"),
            iAlamat = reader.GetOrdinal("Address"), iTelp = reader.GetOrdinal("PhoneNumber"),
            iBuat = reader.GetOrdinal("CreatedAt"), iUbah = reader.GetOrdinal("UpdatedAt");

        while (reader.Read())
        {
            hasil.Add(new Student
            {
                StudentId = reader.GetInt32(iId),
                NIM = reader.GetString(iNim),
                Name = reader.GetString(iNama),
                ProgramId = reader.GetInt32(iProgId),
                ProgramName = reader.GetString(iProdi),
                // Kolom yang boleh NULL dicek dengan IsDBNull
                BirthDate = reader.IsDBNull(iLahir) ? null : reader.GetDateTime(iLahir),
                Address = reader.IsDBNull(iAlamat) ? null : reader.GetString(iAlamat),
                PhoneNumber = reader.IsDBNull(iTelp) ? null : reader.GetString(iTelp),
                CreatedAt = reader.GetDateTime(iBuat),
                UpdatedAt = reader.IsDBNull(iUbah) ? null : reader.GetDateTime(iUbah)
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
        using var cmd = new SqlCommand("SELECT ProgramId, ProgramCode, ProgramName, IsActive FROM Programs ORDER BY ProgramName", conn);
        using var reader = cmd.ExecuteReader();
        while (reader.Read())
        {
            hasil.Add(new ProgramModel
            {
                ProgramId = reader.GetInt32(reader.GetOrdinal("ProgramId")),
                ProgramCode = reader.GetString(reader.GetOrdinal("ProgramCode")),
                ProgramName = reader.GetString(reader.GetOrdinal("ProgramName")),
                IsActive = reader.GetBoolean(reader.GetOrdinal("IsActive"))
            });
        }
        return hasil;
    }

    /// <summary>Jumlah mahasiswa per program studi (LEFT JOIN agar prodi kosong tetap tampil).</summary>
    public List<ProgramSummary> GetProgramSummaries()
    {
        const string sql = @"SELECT p.ProgramCode, p.ProgramName, COUNT(s.StudentId) AS StudentCount
            FROM Programs p
            LEFT JOIN Students s ON p.ProgramId = s.ProgramId
            GROUP BY p.ProgramId, p.ProgramCode, p.ProgramName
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
