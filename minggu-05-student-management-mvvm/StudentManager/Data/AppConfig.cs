using System;
using System.IO;
using System.Text.Json;

namespace StudentManager.Data;

/// <summary>
/// Membaca connection string: environment variable STUDENTDB_CONN diutamakan,
/// jika tidak ada dibaca dari appsettings.json lokal.
/// </summary>
public static class AppConfig
{
    public const string NamaEnv = "STUDENTDB_CONN";

    public static string ConnectionString
    {
        get
        {
            var env = Environment.GetEnvironmentVariable(NamaEnv);
            if (!string.IsNullOrWhiteSpace(env)) return env;

            var jalur = Path.Combine(AppContext.BaseDirectory, "appsettings.json");
            if (File.Exists(jalur))
            {
                using var doc = JsonDocument.Parse(File.ReadAllText(jalur));
                if (doc.RootElement.TryGetProperty("ConnectionStrings", out var cs) &&
                    cs.TryGetProperty("StudentDb", out var nilai) &&
                    nilai.GetString() is { Length: > 0 } hasil)
                    return hasil;
            }

            throw new InvalidOperationException(
                $"Connection string tidak ditemukan. Set environment variable {NamaEnv} atau buat appsettings.json (lihat appsettings.example.json).");
        }
    }
}
