using System;
using System.Collections.Generic;
using System.Linq;
using Avalonia;
using Avalonia.Controls;
using Avalonia.Interactivity;
using Avalonia.Layout;
using Avalonia.Media;
using Avalonia.VisualTree;
using Microsoft.Data.SqlClient;
using StudentRegistration.Models;
using StudentRegistration.Repositories;
using ProgramModel = StudentRegistration.Models.Program;

namespace StudentRegistration;

public partial class MainWindow : Window
{
    /// <summary>Sumber waktu untuk status bar (bisa diganti oleh pengujian).</summary>
    public static Func<DateTime> Sekarang { get; set; } = () => DateTime.Now;

    private const double LebarTrack = 560; // lebar penuh bar horizontal

    private readonly string _connectionString;
    private readonly StudentRepository _studentRepo;
    private readonly EnrollmentRepository _enrollmentRepo;

    private List<ProgramModel> _programs = new();
    private List<Student> _mahasiswa = new();
    private List<Course> _matkul = new();
    private bool _memuat;          // true saat mengisi ComboBox lewat kode (abaikan event pilihan)
    private bool _terhubung;
    private int _barisDimuat;
    private DateTime? _terakhirRefresh;

    public MainWindow() : this(BacaConnectionString())
    {
    }

    public MainWindow(string connectionString)
    {
        InitializeComponent();
        _connectionString = connectionString;
        _studentRepo = new StudentRepository(connectionString);
        _enrollmentRepo = new EnrollmentRepository(connectionString);

        // Baris selang-seling pada kedua DataGrid
        dgStudents.LoadingRow += (_, e) => e.Row.Background = e.Row.Index % 2 == 1 ? Brush.Parse("#F7FBF8") : Brushes.White;
        dgKrs.LoadingRow += (_, e) => e.Row.Background = e.Row.Index % 2 == 1 ? Brush.Parse("#F7FBF8") : Brushes.White;
        // Tombol hapus ada di dalam template baris, jadi event Click ditangkap di DataGrid
        dgKrs.AddHandler(Button.ClickEvent, HapusKrsDiklik);

        cmbNilai.ItemsSource = new[] { "(belum ada nilai)", "A", "AB", "B", "BC", "C", "D", "E" };
        cmbNilai.SelectedIndex = 0;

        LoadAll();
    }

    // Connection string dibaca dari environment/appsettings; kegagalan ditampilkan di banner
    private static string BacaConnectionString()
    {
        try { return AppConfig.ConnectionString; }
        catch (Exception ex) { _kesalahanKonfigurasi = ex.Message; return ""; }
    }
    private static string? _kesalahanKonfigurasi;

    // ---------- Memuat data ----------

    /// <summary>Memuat ulang semua data dari database. Kegagalan koneksi ditampilkan di banner.</summary>
    private void LoadAll()
    {
        _memuat = true;
        try
        {
            if (_kesalahanKonfigurasi != null) throw new InvalidOperationException(_kesalahanKonfigurasi);

            // Filter program studi (pertahankan pilihan sebelumnya)
            var idFilter = (cmbProgramFilter.SelectedItem as ProgramModel)?.ProgramId;
            _programs = _studentRepo.GetPrograms();
            var daftarFilter = new List<object> { "Semua Program Studi" };
            daftarFilter.AddRange(_programs);
            cmbProgramFilter.ItemsSource = daftarFilter;
            cmbProgramFilter.ItemTemplate = new Avalonia.Controls.Templates.FuncDataTemplate<object>(
                (o, _) => new TextBlock { Text = o is ProgramModel p ? p.ProgramName : o?.ToString() });
            cmbProgramFilter.SelectedIndex = idFilter == null ? 0 : Math.Max(0, _programs.FindIndex(p => p.ProgramId == idFilter) + 1);

            // Pilihan mahasiswa dan mata kuliah untuk tab KRS
            var idMhs = (cmbMahasiswa.SelectedItem as Student)?.StudentId;
            _mahasiswa = _studentRepo.GetAll();
            cmbMahasiswa.ItemsSource = _mahasiswa;
            cmbMahasiswa.ItemTemplate = new Avalonia.Controls.Templates.FuncDataTemplate<Student>((s, _) => new TextBlock { Text = s?.Label });
            if (idMhs != null) cmbMahasiswa.SelectedIndex = _mahasiswa.FindIndex(s => s.StudentId == idMhs);

            _matkul = _enrollmentRepo.GetCourses();
            cmbMatkul.ItemsSource = _matkul;
            cmbMatkul.ItemTemplate = new Avalonia.Controls.Templates.FuncDataTemplate<Course>((c, _) => new TextBlock { Text = c?.Label });

            LoadStudents();
            LoadProgramSummaries();
            if (cmbMahasiswa.SelectedItem != null) LoadKrs();

            _terhubung = true;
            _terakhirRefresh = Sekarang();
            SembunyikanBanner();
        }
        catch (Exception ex)
        {
            _terhubung = false;
            TampilkanBanner("Tidak dapat terhubung ke database: " + ex.Message);
        }
        finally
        {
            _memuat = false;
            UpdateStatus();
        }
    }

    /// <summary>Mengisi DataGrid mahasiswa (sesuai filter) dan label total.</summary>
    private void LoadStudents()
    {
        int? programId = (cmbProgramFilter.SelectedItem as ProgramModel)?.ProgramId;
        var data = _studentRepo.GetAll(programId);
        dgStudents.ItemsSource = data;
        _barisDimuat = data.Count;

        txtTotal.Text = $"Total Mahasiswa: {_studentRepo.CountAll()}";
        txtTampil.Text = $"Menampilkan {data.Count} baris";
    }

    // Bar horizontal sederhana: lebar bar sebanding dengan jumlah mahasiswa
    private void LoadProgramSummaries()
    {
        var ringkasan = _studentRepo.GetProgramSummaries();
        var maks = Math.Max(1, ringkasan.Max(r => r.StudentCount));
        panelProgram.Children.Clear();

        foreach (var r in ringkasan)
        {
            var lebar = r.StudentCount == 0 ? 4 : LebarTrack * r.StudentCount / maks;
            var bar = new Border
            {
                Name = "bar" + r.ProgramCode,
                Width = lebar,
                Height = 22,
                CornerRadius = new CornerRadius(11),
                HorizontalAlignment = HorizontalAlignment.Left,
                Background = r.StudentCount == 0 ? Brush.Parse("#D1D5DB") : Brush.Parse("#166534")
            };
            var track = new Border
            {
                Width = LebarTrack,
                Height = 22,
                CornerRadius = new CornerRadius(11),
                Background = Brush.Parse("#EEF3EF"),
                Child = bar
            };
            var baris = new StackPanel { Orientation = Orientation.Horizontal, Spacing = 14 };
            baris.Children.Add(new TextBlock { Text = r.ProgramName, Width = 190, VerticalAlignment = VerticalAlignment.Center });
            baris.Children.Add(track);
            baris.Children.Add(new TextBlock { Text = r.StudentCount + " mahasiswa", FontWeight = FontWeight.SemiBold, VerticalAlignment = VerticalAlignment.Center });
            panelProgram.Children.Add(baris);
        }
    }

    /// <summary>Mengisi KRS, total SKS, dan IPK untuk mahasiswa terpilih.</summary>
    private void LoadKrs()
    {
        if (cmbMahasiswa.SelectedItem is not Student mhs)
        {
            dgKrs.ItemsSource = null;
            txtTotalSks.Text = "-";
            txtIpk.Text = "-";
            return;
        }

        var krs = _enrollmentRepo.GetByStudent(mhs.StudentId);
        dgKrs.ItemsSource = krs;
        _barisDimuat = krs.Count;
        txtTotalSks.Text = krs.Sum(k => k.Credits).ToString();
        var ipk = _enrollmentRepo.GetGpa(mhs.StudentId);
        txtIpk.Text = ipk == null ? "-" : ipk.Value.ToString("0.00");
    }

    // ---------- Event ----------

    private void RefreshButton_Click(object? sender, RoutedEventArgs e) => LoadAll();

    private void BtnCobaLagi_Click(object? sender, RoutedEventArgs e) => LoadAll();

    private void CmbProgramFilter_SelectionChanged(object? sender, SelectionChangedEventArgs e)
    {
        if (_memuat) return;
        Jalankan(() => { LoadStudents(); _terakhirRefresh = Sekarang(); });
    }

    private void CmbMahasiswa_SelectionChanged(object? sender, SelectionChangedEventArgs e)
    {
        if (_memuat) return;
        txtInfoKrs.IsVisible = false;
        Jalankan(() => { LoadKrs(); _terakhirRefresh = Sekarang(); });
    }

    private async void BtnTambahKrs_Click(object? sender, RoutedEventArgs e)
    {
        if (cmbMahasiswa.SelectedItem is not Student mhs)
        {
            await Dialog.ShowMessage(this, "Data Belum Lengkap", "Pilih mahasiswa terlebih dahulu.", JenisDialog.Info);
            return;
        }
        if (cmbMatkul.SelectedItem is not Course mk)
        {
            await Dialog.ShowMessage(this, "Data Belum Lengkap", "Pilih mata kuliah terlebih dahulu.", JenisDialog.Info);
            return;
        }
        var term = (txtTerm.Text ?? "").Trim();
        if (term == "")
        {
            await Dialog.ShowMessage(this, "Data Belum Lengkap", "Term akademik tidak boleh kosong.", JenisDialog.Info);
            return;
        }
        var nilai = cmbNilai.SelectedIndex <= 0 ? null : cmbNilai.SelectedItem?.ToString();

        try
        {
            _enrollmentRepo.Insert(mhs.StudentId, mk.CourseId, term, nilai);
        }
        catch (Exception ex)
        {
            await Dialog.ShowMessage(this, "Gagal Menyimpan KRS", PesanRamah(ex));
            return;
        }

        Jalankan(() => { LoadKrs(); _terakhirRefresh = Sekarang(); });
        txtInfoKrs.Text = $"KRS berhasil ditambahkan: {mk.CourseCode} pada {term}.";
        txtInfoKrs.IsVisible = true;
    }

    private async void HapusKrsDiklik(object? sender, RoutedEventArgs e)
    {
        var tombol = (e.Source as Visual)?.GetSelfAndVisualAncestors().OfType<Button>()
            .FirstOrDefault(b => b.Classes.Contains("iconDelete"));
        if (tombol?.DataContext is not EnrollmentDetail krs) return;
        e.Handled = true;

        var ya = await Dialog.Confirm(this, "Hapus dari KRS",
            $"Hapus {krs.CourseCode} - {krs.CourseName} ({krs.AcademicTerm}) dari KRS? Tindakan ini tidak dapat dibatalkan.");
        if (!ya) return;

        try
        {
            _enrollmentRepo.Delete(krs.EnrollmentId);
        }
        catch (Exception ex)
        {
            await Dialog.ShowMessage(this, "Gagal Menghapus KRS", PesanRamah(ex));
            return;
        }
        Jalankan(() => { LoadKrs(); _terakhirRefresh = Sekarang(); });
        txtInfoKrs.Text = $"{krs.CourseCode} dihapus dari KRS.";
        txtInfoKrs.IsVisible = true;
    }

    // ---------- Pembantu ----------

    // Menjalankan operasi baca; kegagalan koneksi menampilkan banner (aplikasi tidak crash)
    private void Jalankan(Action aksi)
    {
        try
        {
            aksi();
            _terhubung = true;
            SembunyikanBanner();
        }
        catch (Exception ex)
        {
            _terhubung = false;
            TampilkanBanner("Koneksi ke database terputus: " + ex.Message);
        }
        UpdateStatus();
    }

    // Pesan ramah untuk kesalahan umum SQL Server
    private static string PesanRamah(Exception ex) => ex is SqlException s
        ? s.Number switch
        {
            2627 or 2601 => "Mahasiswa sudah mengambil mata kuliah ini pada term yang sama (KRS ganda).",
            547 => "Data melanggar aturan database (constraint). Periksa nilai yang dimasukkan.",
            _ => "Kesalahan database: " + s.Message
        }
        : ex.Message;

    private void TampilkanBanner(string pesan)
    {
        txtBanner.Text = pesan;
        bannerError.IsVisible = true;
    }

    private void SembunyikanBanner() => bannerError.IsVisible = false;

    private void UpdateStatus()
    {
        string server = "-", db = "-";
        try
        {
            var b = new SqlConnectionStringBuilder(_connectionString);
            server = b.DataSource;
            db = b.InitialCatalog;
        }
        catch { }

        txtStatus.Text = _terhubung
            ? $"Terhubung ke {server} · {db} · {_barisDimuat} baris dimuat · terakhir refresh {(_terakhirRefresh ?? Sekarang()):HH:mm:ss}"
            : $"Tidak terhubung ke {server} · {db}";
    }
}
