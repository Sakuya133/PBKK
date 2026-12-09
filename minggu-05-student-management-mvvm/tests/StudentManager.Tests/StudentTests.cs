using System.Runtime.CompilerServices;
using Avalonia.Controls;
using Avalonia.Headless;
using Avalonia.Headless.XUnit;
using Avalonia.Threading;
using SkiaSharp;
using StudentManager.Data;
using StudentManager.Models;
using StudentManager.ViewModels;
using StudentManager.Views;

namespace StudentManager.Tests;

public class StudentTests
{
    private static readonly string FolderGambar = Path.GetFullPath(
        Path.Combine(Path.GetDirectoryName(Sumber())!, "..", "..", "docs", "images"));

    private static string Sumber([CallerFilePath] string p = "") => p;

    // ---------- Helper ----------

    private record Ctx(MainWindow W, StudentViewModel Vm, TestDialogService Dlg);

    /// <summary>Reset database uji, buka jendela, tunggu data awal dimuat.</summary>
    private static async Task<Ctx> Mulai()
    {
        TestDb.Reset();
        StudentViewModel? vm = null;
        TestDialogService? dlg = null;
        var w = new MainWindow(d =>
        {
            dlg = new TestDialogService((StudentManager.Services.OverlayDialogService)d);
            vm = new StudentViewModel(new StudentRepository(TestDb.ConnectionString), dlg)
            {
                DebounceMs = 20,
                ToastMs = 1500
            };
            return vm;
        })
        { Width = 1280, Height = 800 };
        w.Show();
        await w.Dimuat;
        Dispatcher.UIThread.RunJobs();
        return new Ctx(w, vm!, dlg!);
    }

    private static void Isi(StudentViewModel vm, string nim = "", string nama = "", string? jurusan = null,
        string? gender = null, string email = "")
    {
        vm.FormNim = nim;
        vm.FormNama = nama;
        vm.FormJurusan = jurusan;
        vm.FormGender = gender;
        vm.FormEmail = email;
    }

    private static void Foto(Window w, string nama)
    {
        Dispatcher.UIThread.RunJobs();
        AvaloniaHeadlessPlatform.ForceRenderTimerTick();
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

    private static string Teks(Window w, string nama) => w.FindControl<TextBlock>(nama)!.Text!;

    private static void AssertStat(StudentViewModel vm, int total, int inf, int si, int laki, int perempuan)
    {
        Assert.Equal(total, vm.Total);
        Assert.Equal(inf, vm.JumlahInformatika);
        Assert.Equal(si, vm.JumlahSistemInformasi);
        Assert.Equal(laki, vm.JumlahLaki);
        Assert.Equal(perempuan, vm.JumlahPerempuan);
    }

    private static async Task<List<Student>> DariDb()
        => await new StudentRepository(TestDb.ConnectionString).GetAllAsync();

    // ---------- Skenario ----------

    [AvaloniaFact]
    public async Task S01_Read()
    {
        var c = await Mulai();
        Assert.Equal(8, c.Vm.Students.Count);
        Assert.False(c.Vm.IsEmpty);
        AssertStat(c.Vm, 8, 3, 2, 4, 4);
        Foto(c.W, "01-read");
        c.W.Close();
    }

    [AvaloniaFact]
    public async Task S02_ValidasiKosong()
    {
        var c = await Mulai();
        await c.Vm.SaveAsync();
        Assert.Equal("NIM wajib diisi.", c.Vm.NimError);
        Assert.Equal("Nama wajib diisi.", c.Vm.NamaError);
        Assert.Equal("Jurusan wajib dipilih.", c.Vm.JurusanError);
        Assert.Equal("Gender wajib dipilih.", c.Vm.GenderError);
        Assert.Equal("", c.Vm.EmailError); // email opsional
        Assert.Equal(8, (await DariDb()).Count);
        Foto(c.W, "02-validasi-kosong");
        c.W.Close();
    }

    [AvaloniaFact]
    public async Task S03_ValidasiNimHuruf()
    {
        var c = await Mulai();
        Isi(c.Vm, "ABC123", "Nadia Putri", "Data Science", "Perempuan");
        await c.Vm.SaveAsync();
        Assert.Equal("NIM harus berupa angka, 5 sampai 15 digit.", c.Vm.NimError);
        Assert.Equal("", c.Vm.NamaError);
        Assert.Equal(8, (await DariDb()).Count);
        Foto(c.W, "03-validasi-nim-huruf");
        c.W.Close();
    }

    [AvaloniaFact]
    public async Task S04_ValidasiEmail()
    {
        var c = await Mulai();
        Isi(c.Vm, "5025241100", "Nadia Putri", "Data Science", "Perempuan", "nadia@");
        await c.Vm.SaveAsync();
        Assert.Equal("Format email tidak valid.", c.Vm.EmailError);
        Assert.Equal("", c.Vm.NimError);
        Assert.Equal(8, (await DariDb()).Count);
        Foto(c.W, "04-validasi-email");
        c.W.Close();
    }

    [AvaloniaFact]
    public async Task S05_Create()
    {
        var c = await Mulai();
        Isi(c.Vm, "5025241100", "Nadia Putri", "Data Science", "Perempuan", "nadia.putri@example.com");
        await c.Vm.SaveAsync();

        Assert.Equal(9, c.Vm.Students.Count);
        AssertStat(c.Vm, 9, 3, 2, 4, 5);
        Assert.True(c.Vm.IsToastVisible);
        Assert.Equal("Data tersimpan", c.Vm.ToastMessage);
        Assert.Equal("", c.Vm.FormNim); // form direset
        var baru = (await DariDb()).Single(s => s.NIM == "5025241100");
        Assert.Equal("Nadia Putri", baru.Nama);
        Assert.Equal("Data tersimpan", Teks(c.W, "txtToast"));
        Foto(c.W, "05-create");
        c.W.Close();
    }

    [AvaloniaFact]
    public async Task S06_NimDuplikat()
    {
        var c = await Mulai();
        c.Dlg.SaatTampil = (_, _) => Foto(c.W, "06-nim-duplikat");
        Isi(c.Vm, "5025241001", "Orang Lain", "Informatika", "Laki-laki");
        await c.Vm.SaveAsync();

        Assert.Equal("NIM sudah terdaftar.", c.Vm.NimError);
        var dialog = Assert.Single(c.Dlg.Riwayat);
        Assert.Equal("NIM Duplikat", dialog.Judul);
        Assert.Contains("5025241001", dialog.Pesan);
        Assert.Equal(8, (await DariDb()).Count);
        c.W.Close();
    }

    [AvaloniaFact]
    public async Task S07_EditMode()
    {
        var c = await Mulai();
        var siti = c.Vm.Students.Single(s => s.NIM == "5025241002");
        c.W.FindControl<DataGrid>("dgMahasiswa")!.SelectedItem = siti;
        c.Vm.EditCommand.Execute(siti);
        Dispatcher.UIThread.RunJobs();

        Assert.True(c.Vm.IsEditMode);
        Assert.Equal("Edit Mahasiswa", Teks(c.W, "txtJudulForm"));
        Assert.Equal("Siti Nurhaliza", c.Vm.FormNama);
        Assert.Equal("Sistem Informasi", c.Vm.FormJurusan);
        Assert.Equal("Perempuan", c.Vm.FormGender);
        Assert.True(c.W.FindControl<RadioButton>("rbPerempuan")!.IsChecked);

        // Mengubah form tidak mengubah baris di tabel sebelum Simpan
        c.Vm.FormNama = "Nama Sementara";
        Assert.Equal("Siti Nurhaliza", siti.Nama);
        c.Vm.FormNama = "Siti Nurhaliza";
        Foto(c.W, "07-edit-mode");
        c.W.Close();
    }

    [AvaloniaFact]
    public async Task S08_Update()
    {
        var c = await Mulai();
        var siti = c.Vm.Students.Single(s => s.NIM == "5025241002");
        c.Vm.Edit(siti);
        c.Vm.FormNama = "Siti Nurhaliza Putri";
        c.Vm.FormJurusan = "Informatika"; // pindah jurusan
        await c.Vm.SaveAsync();

        Assert.Equal(8, c.Vm.Students.Count);
        AssertStat(c.Vm, 8, 4, 1, 4, 4); // Informatika +1, Sistem Informasi -1
        Assert.False(c.Vm.IsEditMode);
        Assert.Equal("Data diperbarui", c.Vm.ToastMessage);
        var dariDb = (await DariDb()).Single(s => s.NIM == "5025241002");
        Assert.Equal("Siti Nurhaliza Putri", dariDb.Nama);
        Assert.Equal("Informatika", dariDb.Jurusan);
        Assert.Contains(c.Vm.Students, s => s.Nama == "Siti Nurhaliza Putri");
        Foto(c.W, "08-update");
        c.W.Close();
    }

    [AvaloniaFact]
    public async Task S09_S10_Hapus()
    {
        var c = await Mulai();
        var budi = c.Vm.Students.Single(s => s.NIM == "5025241001");

        // Batal: data tetap
        c.Dlg.JawabanKonfirmasi = false;
        await c.Vm.DeleteAsync(budi);
        Assert.Equal(8, (await DariDb()).Count);

        // Ya: data terhapus
        c.Dlg.JawabanKonfirmasi = true;
        c.Dlg.SaatTampil = (_, _) => Foto(c.W, "09-konfirmasi-hapus");
        await c.Vm.DeleteAsync(budi);
        var konfirmasi = c.Dlg.Riwayat.Last();
        Assert.Equal("Hapus Mahasiswa", konfirmasi.Judul);
        Assert.Contains("Budi Santoso", konfirmasi.Pesan);

        Assert.Equal(7, c.Vm.Students.Count);
        AssertStat(c.Vm, 7, 2, 2, 3, 4);
        Assert.DoesNotContain(await DariDb(), s => s.NIM == "5025241001");
        Assert.Equal("Data dihapus", c.Vm.ToastMessage);
        Foto(c.W, "10-setelah-hapus");
        c.W.Close();
    }

    [AvaloniaFact]
    public async Task S11_Search()
    {
        var c = await Mulai();
        c.Vm.SearchText = "Budi";
        await c.Vm.PendingSearch;
        Assert.Equal("Budi Santoso", Assert.Single(c.Vm.Students).Nama);
        AssertStat(c.Vm, 8, 3, 2, 4, 4); // statistik tetap dari seluruh data
        Foto(c.W, "11-search");

        // Pencarian juga mencakup jurusan dan email
        c.Vm.SearchText = "data science";
        await c.Vm.PendingSearch;
        Assert.Equal(2, c.Vm.Students.Count);
        c.Vm.SearchText = "dewi";
        await c.Vm.PendingSearch;
        Assert.Single(c.Vm.Students);

        // Tidak ada hasil: placeholder tampil
        c.Vm.SearchText = "zzzz";
        await c.Vm.PendingSearch;
        Assert.True(c.Vm.IsEmpty);

        // Tombol clear mengembalikan semua data
        c.Vm.ClearSearchCommand.Execute(null);
        await c.Vm.SearchAsync();
        Assert.Equal(8, c.Vm.Students.Count);
        c.W.Close();
    }

    [AvaloniaFact]
    public async Task S12_Reset()
    {
        var c = await Mulai();
        c.Vm.Edit(c.Vm.Students[1]);
        c.Vm.FormNama = "";
        await c.Vm.SaveAsync(); // memunculkan pesan validasi
        Assert.NotEqual("", c.Vm.NamaError);

        c.Vm.ResetCommand.Execute(null);
        Dispatcher.UIThread.RunJobs();
        Assert.False(c.Vm.IsEditMode);
        Assert.Equal("Tambah Mahasiswa", Teks(c.W, "txtJudulForm"));
        Assert.Equal("", c.Vm.FormNim);
        Assert.Equal("", c.Vm.FormNama);
        Assert.Null(c.Vm.FormJurusan);
        Assert.Null(c.Vm.FormGender);
        Assert.Equal("", c.Vm.NamaError);
        Foto(c.W, "12-reset");
        c.W.Close();
    }
}
