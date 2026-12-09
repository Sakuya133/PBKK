using System.Runtime.CompilerServices;
using Microsoft.Data.SqlClient;
using StudentManager.Data;

namespace StudentManager.Tests;

/// <summary>Database uji terpisah (StudentDB_Test): di-reset dan di-seed dari db/init.sql.</summary>
public static class TestDb
{
    public const string Nama = "StudentDB_Test";

    private static string Sumber([CallerFilePath] string p = "") => p;
    private static string FileInit => Path.GetFullPath(Path.Combine(Path.GetDirectoryName(Sumber())!, "..", "..", "db", "init.sql"));

    public static string ConnectionString => Dengan(Nama);

    private static string Dengan(string db)
        => new SqlConnectionStringBuilder(AppConfig.ConnectionString) { InitialCatalog = db }.ConnectionString;

    /// <summary>Menghapus lalu membuat ulang StudentDB_Test dengan data seed.</summary>
    public static void Reset()
    {
        Jalankan("master", $@"IF DB_ID('{Nama}') IS NOT NULL
BEGIN
    ALTER DATABASE [{Nama}] SET SINGLE_USER WITH ROLLBACK IMMEDIATE;
    DROP DATABASE [{Nama}];
END");

        // Memakai skrip yang sama dengan database utama; nama database diganti
        var skrip = File.ReadAllText(FileInit).Replace("StudentDB", Nama);
        var batch = System.Text.RegularExpressions.Regex.Split(skrip, @"^\s*GO\s*$", System.Text.RegularExpressions.RegexOptions.Multiline);
        foreach (var b in batch.Where(x => !string.IsNullOrWhiteSpace(x)))
            Jalankan(b.Contains("CREATE DATABASE") || b.Contains("USE ") ? "master" : Nama, b.Replace($"USE {Nama};", ""));
    }

    private static void Jalankan(string db, string sql)
    {
        using var conn = new SqlConnection(Dengan(db));
        conn.Open();
        using var cmd = new SqlCommand(sql, conn);
        cmd.ExecuteNonQuery();
    }
}
