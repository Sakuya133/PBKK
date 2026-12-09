using System.Runtime.CompilerServices;
using System.Text.RegularExpressions;
using Microsoft.Data.SqlClient;

namespace StudentRegistration.Tests;

/// <summary>Database uji StudentRegistrationDB_Test: dibuat ulang dari script yang sama dengan database utama.</summary>
public static class TestDb
{
    public const string Nama = "StudentRegistrationDB_Test";
    private const string NamaAsli = "StudentRegistrationDB";

    private static string Sumber([CallerFilePath] string p = "") => p;
    private static string FileSql => Path.GetFullPath(Path.Combine(
        Path.GetDirectoryName(Sumber())!, "..", "..", "db", "db_student_registration.sql"));

    public static string Dengan(string db) =>
        new SqlConnectionStringBuilder(AppConfig.ConnectionString) { InitialCatalog = db }.ConnectionString;

    public static string ConnectionString => Dengan(Nama);

    /// <summary>Menghapus database uji lalu menjalankan ulang script SQL (nama database diganti).</summary>
    public static void Reset()
    {
        using var conn = new SqlConnection(Dengan("master"));
        conn.Open();
        Jalankan(conn, $@"IF DB_ID('{Nama}') IS NOT NULL
BEGIN
    ALTER DATABASE [{Nama}] SET SINGLE_USER WITH ROLLBACK IMMEDIATE;
    DROP DATABASE [{Nama}];
END");

        var skrip = File.ReadAllText(FileSql).Replace(NamaAsli, Nama);
        foreach (var batch in Regex.Split(skrip, @"^\s*GO\s*$", RegexOptions.Multiline))
            if (!string.IsNullOrWhiteSpace(batch)) Jalankan(conn, batch); // satu koneksi agar USE berlaku
    }

    /// <summary>Menjalankan SQL langsung pada database uji (mis. menyisipkan data dari luar aplikasi).</summary>
    public static void Eksekusi(string sql)
    {
        using var conn = new SqlConnection(ConnectionString);
        conn.Open();
        Jalankan(conn, sql);
    }

    public static int Hitung(string sql)
    {
        using var conn = new SqlConnection(ConnectionString);
        conn.Open();
        using var cmd = new SqlCommand(sql, conn);
        return (int)cmd.ExecuteScalar()!;
    }

    private static void Jalankan(SqlConnection conn, string sql)
    {
        using var cmd = new SqlCommand(sql, conn);
        cmd.ExecuteNonQuery();
    }
}
