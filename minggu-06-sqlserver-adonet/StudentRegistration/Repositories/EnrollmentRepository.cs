using System;
using System.Collections.Generic;
using Microsoft.Data.SqlClient;
using StudentRegistration.Models;

namespace StudentRegistration.Repositories;

/// <summary>Akses data KRS (Enrollments) dan mata kuliah dengan ADO.NET.</summary>
public class EnrollmentRepository
{
    private readonly string _connectionString;

    public EnrollmentRepository(string connectionString) => _connectionString = connectionString;

    public List<Course> GetCourses()
    {
        var hasil = new List<Course>();
        using var conn = new SqlConnection(_connectionString);
        conn.Open();
        using var cmd = new SqlCommand("SELECT CourseId, CourseCode, CourseName, Credits FROM Courses ORDER BY CourseCode", conn);
        using var reader = cmd.ExecuteReader();
        while (reader.Read())
        {
            hasil.Add(new Course
            {
                CourseId = reader.GetInt32(reader.GetOrdinal("CourseId")),
                CourseCode = reader.GetString(reader.GetOrdinal("CourseCode")),
                CourseName = reader.GetString(reader.GetOrdinal("CourseName")),
                Credits = reader.GetByte(reader.GetOrdinal("Credits")) // TINYINT -> byte
            });
        }
        return hasil;
    }

    /// <summary>KRS seorang mahasiswa dari view vw_EnrollmentDetail.</summary>
    public List<EnrollmentDetail> GetByStudent(int studentId)
    {
        const string sql = @"SELECT EnrollmentId, CourseCode, CourseName, Credits, AcademicTerm, Grade
            FROM vw_EnrollmentDetail
            WHERE StudentId = @studentId
            ORDER BY AcademicTerm, CourseCode";
        var hasil = new List<EnrollmentDetail>();
        using var conn = new SqlConnection(_connectionString);
        conn.Open();
        using var cmd = new SqlCommand(sql, conn);
        cmd.Parameters.AddWithValue("@studentId", studentId);
        using var reader = cmd.ExecuteReader();
        int iGrade = reader.GetOrdinal("Grade");
        while (reader.Read())
        {
            hasil.Add(new EnrollmentDetail
            {
                EnrollmentId = reader.GetInt32(reader.GetOrdinal("EnrollmentId")),
                CourseCode = reader.GetString(reader.GetOrdinal("CourseCode")),
                CourseName = reader.GetString(reader.GetOrdinal("CourseName")),
                Credits = reader.GetByte(reader.GetOrdinal("Credits")),
                AcademicTerm = reader.GetString(reader.GetOrdinal("AcademicTerm")),
                Grade = reader.IsDBNull(iGrade) ? null : reader.GetString(iGrade)
            });
        }
        return hasil;
    }

    /// <summary>IPK mahasiswa dari view vw_StudentGpa; null jika belum ada nilai.</summary>
    public decimal? GetGpa(int studentId)
    {
        using var conn = new SqlConnection(_connectionString);
        conn.Open();
        using var cmd = new SqlCommand("SELECT Ipk FROM vw_StudentGpa WHERE StudentId = @studentId", conn);
        cmd.Parameters.AddWithValue("@studentId", studentId);
        var nilai = cmd.ExecuteScalar();
        return nilai is decimal d ? d : null;
    }

    /// <summary>Menambah KRS. Grade boleh null (belum ada nilai).</summary>
    public void Insert(int studentId, int courseId, string academicTerm, string? grade)
    {
        const string sql = @"INSERT INTO Enrollments (StudentId, CourseId, AcademicTerm, Grade)
            VALUES (@studentId, @courseId, @term, @grade)";
        using var conn = new SqlConnection(_connectionString);
        conn.Open();
        using var cmd = new SqlCommand(sql, conn);
        cmd.Parameters.AddWithValue("@studentId", studentId);
        cmd.Parameters.AddWithValue("@courseId", courseId);
        cmd.Parameters.AddWithValue("@term", academicTerm);
        cmd.Parameters.AddWithValue("@grade", (object?)grade ?? DBNull.Value);
        cmd.ExecuteNonQuery();
    }

    public void Delete(int enrollmentId)
    {
        using var conn = new SqlConnection(_connectionString);
        conn.Open();
        using var cmd = new SqlCommand("DELETE FROM Enrollments WHERE EnrollmentId = @id", conn);
        cmd.Parameters.AddWithValue("@id", enrollmentId);
        cmd.ExecuteNonQuery();
    }
}
