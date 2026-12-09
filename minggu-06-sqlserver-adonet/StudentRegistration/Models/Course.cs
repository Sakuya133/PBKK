namespace StudentRegistration.Models;

/// <summary>Mata kuliah (tabel Courses).</summary>
public class Course
{
    public int CourseId { get; set; }
    public string CourseCode { get; set; } = "";
    public string CourseName { get; set; } = "";
    public int Credits { get; set; }

    public string Label => $"{CourseCode} - {CourseName} ({Credits} SKS)";
}
