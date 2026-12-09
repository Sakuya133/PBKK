using System.Runtime.CompilerServices;
using Avalonia.Controls;
using Avalonia.Headless;
using Avalonia.Headless.XUnit;
using Avalonia.Interactivity;
using Avalonia.Threading;
using Avalonia.VisualTree;
using SkiaSharp;
using StudentRegistration.Models;
using ProgramModel = StudentRegistration.Models.Program;

namespace StudentRegistration.Tests;

public class AppTests
{
    private static readonly string FolderGambar = Path.GetFullPath(
        Path.Combine(Path.GetDirectoryName(Sumber())!, "..", "..", "docs", "images"));

    private static string Sumber([CallerFilePath] string p = "") => p;

    // ---------- Helper ----------

    /// <summary>Membuat ulang database uji lalu membuka jendela aplikasi.</summary>
    private static MainWindow Mulai(string? connectionString = null, bool reset = true)
    {
        if (reset) TestDb.Reset();
        MainWindow.Sekarang = () => new DateTime(2026, 12, 9, 14, 30, 15); // jam tetap agar gambar stabil
        var w = new MainWindow(connectionString ?? TestDb.ConnectionString) { Width = 1200, Height = 760 };
        w.Show();
        Dispatcher.UIThread.RunJobs();
        return w;
    }

    private static T Cari<T>(Window w, string nama) where T : Control => w.FindControl<T>(nama)!;

    private static void Klik(Button b)
    {
        b.RaiseEvent(new RoutedEventArgs(Button.ClickEvent));
        Dispatcher.UIThread.RunJobs();
    }

    private static void Render()
    {
        Dispatcher.UIThread.RunJobs();
        AvaloniaHeadlessPlatform.ForceRenderTimerTick();
        Dispatcher.UIThread.RunJobs();
    }

    private static void Foto(Window w, string nama)
    {
        Render();
        var frame = w.CaptureRenderedFrame()!;
        using var ms = new MemoryStream();
        frame.Save(ms);
        ms.Position = 0;
        using var bmp = SKBitmap.Decode(ms);
        Directory.CreateDirectory(FolderGambar);
        using var img = SKImage.FromBitmap(bmp);
        using var data = img.Encode(SKEncodedImageFormat.Png, 100);
        File.WriteAllBytes(Path.Combine(FolderGambar, nama + ".png"), data.ToArray());
    }

    private static string Teks(Window w, string nama) => Cari<TextBlock>(w, nama).Text!;

    private static List<T> Isi<T>(DataGrid g) => g.ItemsSource!.Cast<T>().ToList();

    private static void PilihTab(Window w, int indeks)
    {
        Cari<TabControl>(w, "tabUtama").SelectedIndex = indeks;
        Render();
    }

    private static void PilihMahasiswa(Window w, string nim)
    {
        var cmb = Cari<ComboBox>(w, "cmbMahasiswa");
        cmb.SelectedItem = cmb.ItemsSource!.Cast<Student>().First(s => s.NIM == nim);
        Render();
    }

    private static void PilihMatkul(Window w, string kode)
    {
        var cmb = Cari<ComboBox>(w, "cmbMatkul");
        cmb.SelectedItem = cmb.ItemsSource!.Cast<Course>().First(c => c.CourseCode == kode);
    }

    // Dialog overlay
    private static bool DialogTampil(Window w) => Cari<Grid>(w, "overlayDialog").IsVisible;

    private static T? Dlg<T>(Window w, string nama) where T : Control =>
        Cari<Grid>(w, "overlayDialog").GetVisualDescendants().OfType<T>().FirstOrDefault(x => x.Name == nama);

    private static void TutupDialog(Window w, string tombol)
    {
        Klik(Dlg<Button>(w, tombol)!);
        Assert.False(DialogTampil(w));
    }

    private static Button TombolHapus(Window w, string kodeMatkul)
    {
        Render();
        return Cari<DataGrid>(w, "dgKrs").GetVisualDescendants().OfType<Button>()
            .First(b => b.Classes.Contains("iconDelete") && b.DataContext is EnrollmentDetail d && d.CourseCode == kodeMatkul);
    }

    // ---------- Skenario ----------

    [AvaloniaFact]
    public void App01_Mahasiswa()
    {
        var w = Mulai();
        var data = Isi<Student>(Cari<DataGrid>(w, "dgStudents"));
        Assert.Equal(8, data.Count);
        Assert.Equal("Total Mahasiswa: 8", Teks(w, "txtTotal"));
        Assert.Equal("Menampilkan 8 baris", Teks(w, "txtTampil"));
        Assert.Equal("Teknik Informatika", data[0].ProgramName); // hasil JOIN
        Assert.Equal("12/03/2003", data[0].BirthDateText);
        Assert.Equal("-", data.Single(s => s.NIM == "20231008").PhoneText); // kolom NULL
        Assert.Equal("Ahmad Rizki", data[0].Name);
        Assert.Contains("Terhubung ke localhost,1433", Teks(w, "txtStatus"));
        Assert.Contains("8 baris dimuat", Teks(w, "txtStatus"));
        Assert.Contains("14:30:15", Teks(w, "txtStatus"));
        Assert.False(Cari<Border>(w, "bannerError").IsVisible);
        Foto(w, "app-01-mahasiswa");
        w.Close();
    }

    [AvaloniaFact]
    public void App02_FilterProdi()
    {
        var w = Mulai();
        var filter = Cari<ComboBox>(w, "cmbProgramFilter");
        Assert.Equal(6, filter.ItemCount); // Semua + 5 prodi
        filter.SelectedItem = filter.ItemsSource!.Cast<object>().First(o => o is ProgramModel p && p.ProgramCode == "TI");
        Render();

        var data = Isi<Student>(Cari<DataGrid>(w, "dgStudents"));
        Assert.Equal(3, data.Count);
        Assert.All(data, s => Assert.Equal("Teknik Informatika", s.ProgramName));
        Assert.Equal("Menampilkan 3 baris", Teks(w, "txtTampil"));
        Assert.Equal("Total Mahasiswa: 8", Teks(w, "txtTotal")); // total dari COUNT(*) seluruh data
        Assert.Contains("3 baris dimuat", Teks(w, "txtStatus"));
        Foto(w, "app-02-filter-prodi");

        filter.SelectedIndex = 0; // kembali ke semua
        Assert.Equal(8, Isi<Student>(Cari<DataGrid>(w, "dgStudents")).Count);
        w.Close();
    }

    [AvaloniaFact]
    public void App03_Refresh()
    {
        var w = Mulai();
        TestDb.Eksekusi(@"INSERT INTO Students (NIM, Name, ProgramId, BirthDate, Address, PhoneNumber)
            SELECT '20231009', 'Komang Ayu Pratiwi', ProgramId, '2004-02-21', 'Jl. Seruni No. 4, Bangli', '081234560009'
            FROM Programs WHERE ProgramCode = 'TE'");

        // Sebelum Refresh, tampilan belum berubah
        Assert.Equal(8, Isi<Student>(Cari<DataGrid>(w, "dgStudents")).Count);
        Klik(Cari<Button>(w, "btnRefresh"));

        var data = Isi<Student>(Cari<DataGrid>(w, "dgStudents"));
        Assert.Equal(9, data.Count);
        Assert.Contains(data, s => s.Name == "Komang Ayu Pratiwi");
        Assert.Equal("Total Mahasiswa: 9", Teks(w, "txtTotal"));
        Foto(w, "app-03-refresh");
        w.Close();
    }

    [AvaloniaFact]
    public void App04_ProgramStudi()
    {
        var w = Mulai();
        PilihTab(w, 1);
        var panel = Cari<StackPanel>(w, "panelProgram");
        Assert.Equal(5, panel.Children.Count);

        double Lebar(string kode) => panel.GetVisualDescendants().OfType<Border>().First(b => b.Name == "bar" + kode).Width;
        Assert.Equal(560, Lebar("TI"), 3);              // 3 mahasiswa = maksimum
        Assert.Equal(560.0 * 2 / 3, Lebar("SI"), 3);    // 2 dari maksimum 3
        Assert.Equal(560.0 * 2 / 3, Lebar("TE"), 3);
        Assert.Equal(560.0 / 3, Lebar("MNJ"), 3);       // 1 dari maksimum 3
        Assert.Equal(4, Lebar("DKV"));                  // prodi tanpa mahasiswa
        Foto(w, "app-04-program-studi");
        w.Close();
    }

    [AvaloniaFact]
    public void App05_Krs()
    {
        var w = Mulai();
        PilihTab(w, 2);
        PilihMahasiswa(w, "20231001");

        var krs = Isi<EnrollmentDetail>(Cari<DataGrid>(w, "dgKrs"));
        Assert.Equal(4, krs.Count);
        Assert.Equal("13", Teks(w, "txtTotalSks")); // 3 + 3 + 4 + 3
        Assert.Equal("3.45", Teks(w, "txtIpk"));    // (4*3 + 3.5*3 + 3*4) / 10
        Assert.Equal("-", krs.Single(k => k.CourseCode == "IS101").GradeText);
        Foto(w, "app-05-krs");
        w.Close();
    }

    [AvaloniaFact]
    public void App06_TambahKrs()
    {
        var w = Mulai();
        PilihTab(w, 2);
        PilihMahasiswa(w, "20231003");
        Assert.Equal(3, Isi<EnrollmentDetail>(Cari<DataGrid>(w, "dgKrs")).Count);

        PilihMatkul(w, "IF102");
        Cari<TextBox>(w, "txtTerm").Text = "2026/2027 Gasal";
        Klik(Cari<Button>(w, "btnTambahKrs"));

        Assert.False(DialogTampil(w));
        Assert.Equal(4, Isi<EnrollmentDetail>(Cari<DataGrid>(w, "dgKrs")).Count);
        Assert.Equal("13", Teks(w, "txtTotalSks")); // 4 + 3 + 3 + 3
        Assert.True(Cari<TextBlock>(w, "txtInfoKrs").IsVisible);
        Assert.Contains("IF102", Teks(w, "txtInfoKrs"));
        Assert.Equal(1, TestDb.Hitung(@"SELECT COUNT(*) FROM Enrollments e
            JOIN Students s ON s.StudentId = e.StudentId JOIN Courses c ON c.CourseId = e.CourseId
            WHERE s.NIM = '20231003' AND c.CourseCode = 'IF102' AND e.Grade IS NULL"));
        Foto(w, "app-06-tambah-krs");
        w.Close();
    }

    [AvaloniaFact]
    public void App07_KrsGanda()
    {
        var w = Mulai();
        PilihTab(w, 2);
        PilihMahasiswa(w, "20231001");

        PilihMatkul(w, "IF101"); // sudah diambil pada 2025/2026 Gasal
        Cari<TextBox>(w, "txtTerm").Text = "2025/2026 Gasal";
        Klik(Cari<Button>(w, "btnTambahKrs"));

        Assert.True(DialogTampil(w));
        Assert.Equal("Gagal Menyimpan KRS", Dlg<TextBlock>(w, "dlgJudul")!.Text);
        Assert.Contains("KRS ganda", Dlg<TextBlock>(w, "dlgPesan")!.Text);
        Foto(w, "app-07-krs-ganda");

        TutupDialog(w, "btnDlgOk");
        Assert.Equal(4, Isi<EnrollmentDetail>(Cari<DataGrid>(w, "dgKrs")).Count); // tidak bertambah
        Assert.Equal(1, TestDb.Hitung(@"SELECT COUNT(*) FROM Enrollments e
            JOIN Students s ON s.StudentId = e.StudentId JOIN Courses c ON c.CourseId = e.CourseId
            WHERE s.NIM = '20231001' AND c.CourseCode = 'IF101'"));
        w.Close();
    }

    [AvaloniaFact]
    public void App08_App09_Hapus()
    {
        var w = Mulai();
        PilihTab(w, 2);
        PilihMahasiswa(w, "20231001");

        // Batal: data tetap
        Klik(TombolHapus(w, "IF201"));
        Assert.True(DialogTampil(w));
        TutupDialog(w, "btnDlgTidak");
        Assert.Equal(4, Isi<EnrollmentDetail>(Cari<DataGrid>(w, "dgKrs")).Count);

        // Ya: data terhapus
        Klik(TombolHapus(w, "IF201"));
        Assert.Equal("Hapus dari KRS", Dlg<TextBlock>(w, "dlgJudul")!.Text);
        Assert.Contains("IF201", Dlg<TextBlock>(w, "dlgPesan")!.Text);
        Foto(w, "app-08-konfirmasi-hapus");
        TutupDialog(w, "btnDlgYa");

        var krs = Isi<EnrollmentDetail>(Cari<DataGrid>(w, "dgKrs"));
        Assert.Equal(3, krs.Count);
        Assert.DoesNotContain(krs, k => k.CourseCode == "IF201");
        Assert.Equal("9", Teks(w, "txtTotalSks"));
        Assert.Equal(0, TestDb.Hitung(@"SELECT COUNT(*) FROM Enrollments e
            JOIN Courses c ON c.CourseId = e.CourseId JOIN Students s ON s.StudentId = e.StudentId
            WHERE s.NIM = '20231001' AND c.CourseCode = 'IF201'"));
        Foto(w, "app-09-setelah-hapus");
        w.Close();
    }

    [AvaloniaFact]
    public void App10_KoneksiGagal()
    {
        TestDb.Reset(); // pastikan database uji ada; yang salah hanya password
        var salah = TestDb.ConnectionString.Replace("Password=", "Password=salah-");
        var w = Mulai(salah, reset: false); // tidak boleh melempar exception

        var banner = Cari<Border>(w, "bannerError");
        Assert.True(banner.IsVisible);
        Assert.Contains("Tidak dapat terhubung ke database", Teks(w, "txtBanner"));
        Assert.True(Cari<Button>(w, "btnCobaLagi").IsVisible);
        Assert.StartsWith("Tidak terhubung ke localhost,1433", Teks(w, "txtStatus"));
        Foto(w, "app-10-koneksi-gagal");

        // Coba Lagi dengan koneksi yang masih salah: banner tetap, tidak crash
        Klik(Cari<Button>(w, "btnCobaLagi"));
        Assert.True(banner.IsVisible);
        w.Close();
    }
}
