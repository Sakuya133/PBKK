namespace StudentRegistration.Models;

/// <summary>Satu baris KRS dari view vw_EnrollmentDetail.</summary>
public class EnrollmentDetail
{
    public int EnrollmentId { get; set; }
    public string CourseCode { get; set; } = "";
    public string CourseName { get; set; } = "";
    public int Credits { get; set; }
    public string AcademicTerm { get; set; } = "";
    public string? Grade { get; set; }

    public string GradeText => Grade ?? "-";
}
