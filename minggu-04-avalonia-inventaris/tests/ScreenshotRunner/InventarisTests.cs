using System.Runtime.CompilerServices;
using Avalonia;
using Avalonia.Controls;
using Avalonia.Headless;
using Avalonia.Headless.XUnit;
using Avalonia.Interactivity;
using Avalonia.Threading;
using Avalonia.VisualTree;
using InventarisLab;
using SkiaSharp;

namespace ScreenshotRunner;

public class InventarisTests
{
    private const int Lebar = 1100, Tinggi = 720;

    // Folder keluaran: <proyek>/docs/images
    private static readonly string FolderGambar = Path.GetFullPath(
        Path.Combine(Path.GetDirectoryName(Sumber())!, "..", "..", "docs", "images"));

    private static string Sumber([CallerFilePath] string p = "") => p;

    // ---------- Helper ----------

    private static MainWindow BukaJendela()
    {
        var w = new MainWindow { Width = Lebar, Height = Tinggi };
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

    private static void Isi(Window w, string kode = "", string nama = "", string merek = "",
        int kategori = -1, string? kondisi = null)
    {
        Cari<TextBox>(w, "txtKode").Text = kode;
        Cari<TextBox>(w, "txtNama").Text = nama;
        Cari<TextBox>(w, "txtMerek").Text = merek;
        Cari<ComboBox>(w, "cmbKategori").SelectedIndex = kategori;
        Cari<RadioButton>(w, "rbBaik").IsChecked = kondisi == "Baik";
        Cari<RadioButton>(w, "rbRusak").IsChecked = kondisi == "Rusak";
        Dispatcher.UIThread.RunJobs();
    }

    private static void TambahData(Window w)
    {
        Isi(w, "BRG001", "Laptop Praktikum", "Lenovo", 0, "Baik");
        Klik(Cari<Button>(w, "btnTambah"));
        Isi(w, "BRG002", "Router Lab", "TP-Link", 1, "Baik");
        Klik(Cari<Button>(w, "btnTambah"));
        Isi(w, "BRG003", "Obeng Set", "Tekiro", 2, "Rusak");
        Klik(Cari<Button>(w, "btnTambah"));
    }

    private static string Jumlah(Window w) => Cari<TextBlock>(w, "txtJumlah").Text!;

    private static Grid Overlay(Window w) => Cari<Grid>(w, "overlayDialog");

    private static T? Dlg<T>(Window w, string nama) where T : Control =>
        Overlay(w).GetVisualDescendants().OfType<T>().FirstOrDefault(x => x.Name == nama);

    // Membaca judul dialog yang sedang tampil dan mengembalikan pesannya
    private static string Dialogaktif(Window w, out string pesan)
    {
        Assert.True(Overlay(w).IsVisible, "Dialog tidak tampil");
        pesan = Dlg<TextBlock>(w, "dlgPesan")!.Text!;
        return Dlg<TextBlock>(w, "dlgJudul")!.Text!;
    }

    private static void TutupDialog(Window w, string namaTombol)
    {
        Klik(Dlg<Button>(w, namaTombol)!);
        Assert.False(Overlay(w).IsVisible);
    }

    private static void AssertStat(Window w, int total, int baik, int rusak)
    {
        Assert.Equal(total.ToString(), Cari<TextBlock>(w, "txtTotal").Text);
        Assert.Equal(baik.ToString(), Cari<TextBlock>(w, "txtBaik").Text);
        Assert.Equal(rusak.ToString(), Cari<TextBlock>(w, "txtRusak").Text);
    }

    private static SKBitmap Ambil(Window w)
    {
        Dispatcher.UIThread.RunJobs();
        AvaloniaHeadlessPlatform.ForceRenderTimerTick();
        var frame = w.CaptureRenderedFrame()!;
        using var ms = new MemoryStream();
        frame.Save(ms);
        ms.Position = 0;
        return SKBitmap.Decode(ms);
    }

    private static void Simpan(SKBitmap bmp, string nama)
    {
        Directory.CreateDirectory(FolderGambar);
        using var img = SKImage.FromBitmap(bmp);
        using var data = img.Encode(SKEncodedImageFormat.Png, 100);
        File.WriteAllBytes(Path.Combine(FolderGambar, nama + ".png"), data.ToArray());
    }

    /// <summary>Simpan jendela utama saja.</summary>
    private static void SimpanJendela(Window w, string nama)
    {
        using var bmp = Ambil(w);
        Simpan(bmp, nama);
    }

    private static void CekDialog(Window w, string nama, string judulHarap, string pesanHarap)
    {
        var judul = Dialogaktif(w, out var pesan);
        Assert.Equal(judulHarap, judul);
        Assert.Equal(pesanHarap, pesan);
        SimpanJendela(w, nama); // dialog ada di dalam jendela, cukup satu capture
    }

    // ---------- Skenario ----------

    [AvaloniaFact]
    public void S01_SemuaKosong()
    {
        var w = BukaJendela();
        Klik(Cari<Button>(w, "btnTambah"));
        CekDialog(w, "01-semua-kosong", "Validasi", "Kode barang tidak boleh kosong.");
        TutupDialog(w, "btnDlgOk");
        Assert.Equal("Menampilkan 0 dari 0 barang", Jumlah(w));
        AssertStat(w, 0, 0, 0);
        Assert.True(Cari<TextBlock>(w, "txtKosong").IsVisible);
        Assert.Equal("Belum ada barang", Cari<TextBlock>(w, "txtKosong").Text);
        w.Close();
    }

    [AvaloniaFact]
    public void S02_NamaKosong()
    {
        var w = BukaJendela();
        Isi(w, kode: "BRG001");
        Klik(Cari<Button>(w, "btnTambah"));
        CekDialog(w, "02-nama-kosong", "Validasi", "Nama barang tidak boleh kosong.");
        TutupDialog(w, "btnDlgOk");
        w.Close();
    }

    [AvaloniaFact]
    public void S03_MerekKosong()
    {
        var w = BukaJendela();
        Isi(w, kode: "BRG001", nama: "Laptop Praktikum");
        Klik(Cari<Button>(w, "btnTambah"));
        CekDialog(w, "03-merek-kosong", "Validasi", "Merek tidak boleh kosong.");
        TutupDialog(w, "btnDlgOk");
        w.Close();
    }

    [AvaloniaFact]
    public void S04_KategoriKosong()
    {
        var w = BukaJendela();
        Isi(w, kode: "BRG001", nama: "Laptop Praktikum", merek: "Lenovo");
        Klik(Cari<Button>(w, "btnTambah"));
        CekDialog(w, "04-kategori-kosong", "Validasi", "Kategori harus dipilih.");
        TutupDialog(w, "btnDlgOk");
        w.Close();
    }

    [AvaloniaFact]
    public void S05_KondisiKosong()
    {
        var w = BukaJendela();
        Isi(w, "BRG001", "Laptop Praktikum", "Lenovo", kategori: 0);
        Klik(Cari<Button>(w, "btnTambah"));
        CekDialog(w, "05-kondisi-kosong", "Validasi", "Kondisi harus dipilih.");
        TutupDialog(w, "btnDlgOk");
        w.Close();
    }

    [AvaloniaFact]
    public void S06_DataValid()
    {
        var w = BukaJendela();
        TambahData(w);
        Assert.False(Overlay(w).IsVisible);
        AssertStat(w, 3, 2, 1);
        Assert.False(Cari<TextBlock>(w, "txtKosong").IsVisible);
        Assert.Equal("Menampilkan 3 dari 3 barang", Jumlah(w));
        Assert.Equal(3, Cari<DataGrid>(w, "dgBarang").ItemsSource!.Cast<object>().Count());
        Assert.Equal("", Cari<TextBox>(w, "txtKode").Text); // form direset
        SimpanJendela(w, "06-data-valid");
        w.Close();
    }

    [AvaloniaFact]
    public void S07_KodeDuplikat()
    {
        var w = BukaJendela();
        TambahData(w);
        Isi(w, " brg001 ", "Monitor", "Dell", 0, "Baik"); // beda huruf dan spasi
        Klik(Cari<Button>(w, "btnTambah"));
        CekDialog(w, "07-kode-duplikat", "Duplikat", "Kode barang \"brg001\" sudah terdaftar.");
        TutupDialog(w, "btnDlgOk");
        Assert.Equal("Menampilkan 3 dari 3 barang", Jumlah(w));
        w.Close();
    }

    [AvaloniaFact]
    public void S08_Reset()
    {
        var w = BukaJendela();
        Isi(w, "BRG009", "Kabel LAN", "Belden", 1, "Rusak");
        Cari<CalendarDatePicker>(w, "dpTanggal").SelectedDate = new DateTime(2024, 1, 15);
        Klik(Cari<Button>(w, "btnReset"));
        Assert.Equal("", Cari<TextBox>(w, "txtKode").Text);
        Assert.Equal("", Cari<TextBox>(w, "txtNama").Text);
        Assert.Equal("", Cari<TextBox>(w, "txtMerek").Text);
        Assert.Equal(-1, Cari<ComboBox>(w, "cmbKategori").SelectedIndex);
        Assert.Equal(DateTime.Today, Cari<CalendarDatePicker>(w, "dpTanggal").SelectedDate);
        Assert.False(Cari<RadioButton>(w, "rbBaik").IsChecked);
        Assert.False(Cari<RadioButton>(w, "rbRusak").IsChecked);
        Assert.True(Cari<TextBox>(w, "txtKode").IsFocused);
        SimpanJendela(w, "08-reset");
        w.Close();
    }

    [AvaloniaFact]
    public void S09_Cari()
    {
        var w = BukaJendela();
        TambahData(w);
        Cari<TextBox>(w, "txtCari").Text = "router";
        Dispatcher.UIThread.RunJobs();
        Assert.Equal("Menampilkan 1 dari 3 barang", Jumlah(w));
        AssertStat(w, 3, 2, 1); // statistik tidak terpengaruh filter
        SimpanJendela(w, "09-cari");
        w.Close();
    }

    [AvaloniaFact]
    public void S09b_FilterKategori()
    {
        var w = BukaJendela();
        TambahData(w);
        var filter = Cari<ComboBox>(w, "cmbFilterKategori");
        Assert.Equal(6, filter.ItemCount); // Semua + 5 kategori
        Assert.Equal(0, filter.SelectedIndex);

        filter.SelectedIndex = 3; // Perkakas
        Dispatcher.UIThread.RunJobs();
        Assert.Equal("Menampilkan 1 dari 3 barang", Jumlah(w));
        var tampil = Cari<DataGrid>(w, "dgBarang").ItemsSource!.Cast<Barang>().ToList();
        Assert.Equal("BRG003", Assert.Single(tampil).KodeBarang);

        // Gabungan dengan kata kunci: Perkakas + "router" tidak ada yang cocok
        Cari<TextBox>(w, "txtCari").Text = "router";
        Dispatcher.UIThread.RunJobs();
        Assert.Equal("Menampilkan 0 dari 3 barang", Jumlah(w));
        Cari<TextBox>(w, "txtCari").Text = "";
        Dispatcher.UIThread.RunJobs();

        SimpanJendela(w, "09b-filter-kategori");
        filter.SelectedIndex = 0;
        Dispatcher.UIThread.RunJobs();
        Assert.Equal("Menampilkan 3 dari 3 barang", Jumlah(w));
        w.Close();
    }

    [AvaloniaFact]
    public void S10_Hapus()
    {
        var w = BukaJendela();
        TambahData(w);

        // Tanpa baris terpilih: dialog informasi
        Klik(Cari<Button>(w, "btnHapus"));
        Dialogaktif(w, out var pesanInfo);
        Assert.Equal("Pilih barang yang akan dihapus terlebih dahulu.", pesanInfo);
        TutupDialog(w, "btnDlgOk");

        // Pilih BRG002 lalu hapus: dialog konfirmasi
        var dg = Cari<DataGrid>(w, "dgBarang");
        dg.SelectedIndex = 1;
        Dispatcher.UIThread.RunJobs();
        Klik(Cari<Button>(w, "btnHapus"));
        CekDialog(w, "10a-konfirmasi-hapus", "Konfirmasi", "Hapus barang \"Router Lab\" (BRG002)?");

        // Tidak: data tetap
        TutupDialog(w, "btnDlgTidak");
        Assert.Equal("Menampilkan 3 dari 3 barang", Jumlah(w));

        // Ya: data terhapus
        Klik(Cari<Button>(w, "btnHapus"));
        TutupDialog(w, "btnDlgYa");
        Assert.Equal("Menampilkan 2 dari 2 barang", Jumlah(w));
        AssertStat(w, 2, 1, 1);
        SimpanJendela(w, "10b-setelah-hapus");
        w.Close();
    }
}
