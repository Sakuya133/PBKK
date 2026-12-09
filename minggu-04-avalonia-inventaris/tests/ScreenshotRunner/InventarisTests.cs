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
    private const int Lebar = 1100, Tinggi = 650;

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

    private static string Dialogaktif(out string pesan)
    {
        var d = Dialog.Aktif;
        Assert.NotNull(d);
        var teks = d!.GetVisualDescendants().OfType<TextBlock>().Select(t => t.Text ?? "").ToList();
        pesan = teks.Count > 1 ? teks[1] : "";
        return teks[0];
    }

    private static void TutupDialog(string tombol)
    {
        var b = Dialog.Aktif!.GetVisualDescendants().OfType<Button>().First(x => (string?)x.Content == tombol);
        Klik(b);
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

    /// <summary>Simpan jendela utama dengan dialog aktif ditempel di tengah (latar digelapkan).</summary>
    private static void SimpanDenganDialog(Window w, string nama)
    {
        using var utama = Ambil(w);
        using var dialog = Ambil(Dialog.Aktif!);
        using var hasil = new SKBitmap(utama.Width, utama.Height);
        using var canvas = new SKCanvas(hasil);
        canvas.DrawBitmap(utama, 0, 0);
        canvas.DrawRect(0, 0, utama.Width, utama.Height, new SKPaint { Color = new SKColor(0, 0, 0, 90) });
        float x = (utama.Width - dialog.Width) / 2f, y = (utama.Height - dialog.Height) / 2f;
        canvas.DrawRect(x - 1, y - 1, dialog.Width + 2, dialog.Height + 2,
            new SKPaint { Color = new SKColor(120, 120, 120), Style = SKPaintStyle.Stroke });
        canvas.DrawBitmap(dialog, x, y);
        Simpan(hasil, nama);
    }

    private static string DialogBaru(Window w, string nama, string judulHarap, string pesanHarap)
    {
        var judul = Dialogaktif(out var pesan);
        Assert.Equal(judulHarap, judul);
        Assert.Equal(pesanHarap, pesan);
        SimpanDenganDialog(w, nama);
        return pesan;
    }

    // ---------- Skenario ----------

    [AvaloniaFact]
    public void S01_SemuaKosong()
    {
        var w = BukaJendela();
        Klik(Cari<Button>(w, "btnTambah"));
        DialogBaru(w, "01-semua-kosong", "Validasi", "Kode barang tidak boleh kosong.");
        TutupDialog("OK");
        Assert.Equal("Menampilkan 0 dari 0 barang", Jumlah(w));
        w.Close();
    }

    [AvaloniaFact]
    public void S02_NamaKosong()
    {
        var w = BukaJendela();
        Isi(w, kode: "BRG001");
        Klik(Cari<Button>(w, "btnTambah"));
        DialogBaru(w, "02-nama-kosong", "Validasi", "Nama barang tidak boleh kosong.");
        TutupDialog("OK");
        w.Close();
    }

    [AvaloniaFact]
    public void S03_MerekKosong()
    {
        var w = BukaJendela();
        Isi(w, kode: "BRG001", nama: "Laptop Praktikum");
        Klik(Cari<Button>(w, "btnTambah"));
        DialogBaru(w, "03-merek-kosong", "Validasi", "Merek tidak boleh kosong.");
        TutupDialog("OK");
        w.Close();
    }

    [AvaloniaFact]
    public void S04_KategoriKosong()
    {
        var w = BukaJendela();
        Isi(w, kode: "BRG001", nama: "Laptop Praktikum", merek: "Lenovo");
        Klik(Cari<Button>(w, "btnTambah"));
        DialogBaru(w, "04-kategori-kosong", "Validasi", "Kategori harus dipilih.");
        TutupDialog("OK");
        w.Close();
    }

    [AvaloniaFact]
    public void S05_KondisiKosong()
    {
        var w = BukaJendela();
        Isi(w, "BRG001", "Laptop Praktikum", "Lenovo", kategori: 0);
        Klik(Cari<Button>(w, "btnTambah"));
        DialogBaru(w, "05-kondisi-kosong", "Validasi", "Kondisi harus dipilih.");
        TutupDialog("OK");
        w.Close();
    }

    [AvaloniaFact]
    public void S06_DataValid()
    {
        var w = BukaJendela();
        TambahData(w);
        Assert.Null(Dialog.Aktif);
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
        DialogBaru(w, "07-kode-duplikat", "Duplikat", "Kode barang \"brg001\" sudah terdaftar.");
        TutupDialog("OK");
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
        SimpanJendela(w, "09-cari");
        w.Close();
    }

    [AvaloniaFact]
    public void S10_Hapus()
    {
        var w = BukaJendela();
        TambahData(w);

        // Tanpa baris terpilih: dialog informasi
        Klik(Cari<Button>(w, "btnHapus"));
        Dialogaktif(out var pesanInfo);
        Assert.Equal("Pilih barang yang akan dihapus terlebih dahulu.", pesanInfo);
        TutupDialog("OK");

        // Pilih BRG002 lalu hapus: dialog konfirmasi
        var dg = Cari<DataGrid>(w, "dgBarang");
        dg.SelectedIndex = 1;
        Dispatcher.UIThread.RunJobs();
        Klik(Cari<Button>(w, "btnHapus"));
        DialogBaru(w, "10a-konfirmasi-hapus", "Konfirmasi", "Hapus barang \"Router Lab\" (BRG002)?");

        // Tidak: data tetap
        TutupDialog("Tidak");
        Assert.Equal("Menampilkan 3 dari 3 barang", Jumlah(w));

        // Ya: data terhapus
        Klik(Cari<Button>(w, "btnHapus"));
        TutupDialog("Ya");
        Assert.Equal("Menampilkan 2 dari 2 barang", Jumlah(w));
        SimpanJendela(w, "10b-setelah-hapus");
        w.Close();
    }
}
