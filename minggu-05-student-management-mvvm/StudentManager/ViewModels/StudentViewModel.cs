using System;
using System.Collections.Generic;
using System.Collections.ObjectModel;
using System.Text.RegularExpressions;
using System.Threading;
using System.Threading.Tasks;
using StudentManager.Data;
using StudentManager.Models;
using StudentManager.Services;

namespace StudentManager.ViewModels;

public class StudentViewModel : ViewModelBase
{
    private readonly IStudentRepository _repo;
    private readonly IDialogService _dialog;
    private CancellationTokenSource? _debounce;

    // Pengaturan waktu (bisa diubah oleh pengujian)
    public int DebounceMs { get; set; } = 300;
    public int ToastMs { get; set; } = 2500;

    public StudentViewModel(IStudentRepository repo, IDialogService dialog)
    {
        _repo = repo;
        _dialog = dialog;

        SaveCommand = new RelayCommand(() => _ = SaveAsync(), () => !IsBusy);
        EditCommand = new RelayCommand<Student>(Edit, s => s != null);
        DeleteCommand = new RelayCommand<Student>(s => _ = DeleteAsync(s), s => s != null && !IsBusy);
        ResetCommand = new RelayCommand(ResetForm);
        SearchCommand = new RelayCommand(() => _ = SearchAsync());
        ClearSearchCommand = new RelayCommand(() => { SearchText = ""; _ = SearchAsync(); });
    }

    // ---------- Data untuk View ----------

    public ObservableCollection<Student> Students { get; } = new();
    public IReadOnlyList<string> JurusanList { get; } = new[] { "Informatika", "Sistem Informasi", "Teknologi Informasi", "Data Science" };
    public const string Laki = "Laki-laki", Perempuan = "Perempuan";

    public bool IsEmpty => Students.Count == 0;

    // ---------- Statistik (dari seluruh data di DB) ----------

    private StudentStats _stats = new(0, 0, 0, 0, 0);
    public int Total => _stats.Total;
    public int JumlahInformatika => _stats.Informatika;
    public int JumlahSistemInformasi => _stats.SistemInformasi;
    public int JumlahLaki => _stats.LakiLaki;
    public int JumlahPerempuan => _stats.Perempuan;

    private void SetStats(StudentStats s)
    {
        _stats = s;
        OnPropertyChanged(nameof(Total));
        OnPropertyChanged(nameof(JumlahInformatika));
        OnPropertyChanged(nameof(JumlahSistemInformasi));
        OnPropertyChanged(nameof(JumlahLaki));
        OnPropertyChanged(nameof(JumlahPerempuan));
    }

    // ---------- Pencarian ----------

    private string _searchText = "";
    public string SearchText
    {
        get => _searchText;
        set
        {
            if (SetProperty(ref _searchText, value)) PencarianTertunda();
        }
    }

    /// <summary>Tugas pencarian terakhir (agar pengujian bisa menunggu).</summary>
    public Task PendingSearch { get; private set; } = Task.CompletedTask;

    // Pencarian live: menunggu pengguna berhenti mengetik
    private void PencarianTertunda()
    {
        _debounce?.Cancel();
        var cts = _debounce = new CancellationTokenSource();
        PendingSearch = JalankanTertunda(cts.Token);
    }

    private async Task JalankanTertunda(CancellationToken token)
    {
        try
        {
            await Task.Delay(DebounceMs, token);
            await SearchAsync();
        }
        catch (OperationCanceledException) { }
    }

    // ---------- Form (terpisah dari baris tabel) ----------

    private string _formNim = "", _formNama = "", _formEmail = "";
    private string? _formJurusan, _formGender;
    private int? _editingId;

    public string FormNim { get => _formNim; set => SetProperty(ref _formNim, value); }
    public string FormNama { get => _formNama; set => SetProperty(ref _formNama, value); }
    public string FormEmail { get => _formEmail; set => SetProperty(ref _formEmail, value); }
    public string? FormJurusan { get => _formJurusan; set => SetProperty(ref _formJurusan, value); }

    public string? FormGender
    {
        get => _formGender;
        set
        {
            if (!SetProperty(ref _formGender, value)) return;
            OnPropertyChanged(nameof(IsLaki));
            OnPropertyChanged(nameof(IsPerempuan));
        }
    }

    // Pembungkus untuk RadioButton
    public bool IsLaki { get => FormGender == Laki; set { if (value) FormGender = Laki; } }
    public bool IsPerempuan { get => FormGender == Perempuan; set { if (value) FormGender = Perempuan; } }

    public int? EditingId
    {
        get => _editingId;
        private set
        {
            if (!SetProperty(ref _editingId, value)) return;
            OnPropertyChanged(nameof(IsEditMode));
            OnPropertyChanged(nameof(FormTitle));
            OnPropertyChanged(nameof(SaveText));
        }
    }

    public bool IsEditMode => EditingId != null;
    public string FormTitle => IsEditMode ? "Edit Mahasiswa" : "Tambah Mahasiswa";
    public string SaveText => IsEditMode ? "Simpan Perubahan" : "Simpan";

    // ---------- Pesan validasi inline ----------

    private string _nimError = "", _namaError = "", _jurusanError = "", _genderError = "", _emailError = "";
    public string NimError { get => _nimError; private set => SetProperty(ref _nimError, value); }
    public string NamaError { get => _namaError; private set => SetProperty(ref _namaError, value); }
    public string JurusanError { get => _jurusanError; private set => SetProperty(ref _jurusanError, value); }
    public string GenderError { get => _genderError; private set => SetProperty(ref _genderError, value); }
    public string EmailError { get => _emailError; private set => SetProperty(ref _emailError, value); }

    // ---------- Toast ----------

    private string _toastMessage = "";
    private bool _isToastVisible;
    private int _toastVersion;
    public string ToastMessage { get => _toastMessage; private set => SetProperty(ref _toastMessage, value); }
    public bool IsToastVisible { get => _isToastVisible; private set => SetProperty(ref _isToastVisible, value); }

    private async void TampilkanToast(string pesan)
    {
        ToastMessage = pesan;
        IsToastVisible = true;
        var versi = ++_toastVersion;
        await Task.Delay(ToastMs);
        if (versi == _toastVersion) IsToastVisible = false; // abaikan jika ada toast yang lebih baru
    }

    // ---------- Status sibuk ----------

    private bool _isBusy;
    public bool IsBusy
    {
        get => _isBusy;
        private set
        {
            if (!SetProperty(ref _isBusy, value)) return;
            ((RelayCommand)SaveCommand).RaiseCanExecuteChanged();
            ((RelayCommand<Student>)DeleteCommand).RaiseCanExecuteChanged();
        }
    }

    // ---------- Command ----------

    public System.Windows.Input.ICommand SaveCommand { get; }
    public System.Windows.Input.ICommand EditCommand { get; }
    public System.Windows.Input.ICommand DeleteCommand { get; }
    public System.Windows.Input.ICommand ResetCommand { get; }
    public System.Windows.Input.ICommand SearchCommand { get; }
    public System.Windows.Input.ICommand ClearSearchCommand { get; }

    // ---------- Operasi ----------

    /// <summary>Memuat daftar dan statistik. Error koneksi ditampilkan sebagai dialog.</summary>
    public async Task LoadAsync()
    {
        await JalankanDb(async () =>
        {
            await MuatDaftarAsync();
            SetStats(await _repo.GetStatsAsync());
        });
    }

    public async Task SearchAsync()
        => await JalankanDb(MuatDaftarAsync);

    private async Task MuatDaftarAsync()
    {
        var data = await _repo.GetAllAsync(SearchText);
        Students.Clear();
        foreach (var s in data) Students.Add(s);
        OnPropertyChanged(nameof(IsEmpty));
    }

    public async Task SaveAsync()
    {
        if (!await ValidasiAsync()) return;

        var mahasiswa = new Student
        {
            Id = EditingId ?? 0,
            NIM = FormNim.Trim(),
            Nama = FormNama.Trim(),
            Jurusan = FormJurusan!,
            Gender = FormGender!,
            Email = string.IsNullOrWhiteSpace(FormEmail) ? null : FormEmail.Trim()
        };
        var edit = IsEditMode;

        var berhasil = await JalankanDb(async () =>
        {
            if (edit) await _repo.UpdateAsync(mahasiswa);
            else await _repo.InsertAsync(mahasiswa);
            await MuatDaftarAsync();
            SetStats(await _repo.GetStatsAsync());
        });
        if (!berhasil) return;

        ResetForm();
        TampilkanToast(edit ? "Data diperbarui" : "Data tersimpan");
    }

    public void Edit(Student? s)
    {
        if (s == null) return;
        // Salin ke form; baris di tabel tidak berubah sebelum Simpan
        ResetErrors();
        EditingId = s.Id;
        FormNim = s.NIM;
        FormNama = s.Nama;
        FormJurusan = s.Jurusan;
        FormGender = s.Gender;
        FormEmail = s.Email ?? "";
    }

    public async Task DeleteAsync(Student? s)
    {
        if (s == null) return;
        var ya = await _dialog.ConfirmAsync("Hapus Mahasiswa", $"Hapus data \"{s.Nama}\" ({s.NIM})? Tindakan ini tidak dapat dibatalkan.");
        if (!ya) return;

        var berhasil = await JalankanDb(async () =>
        {
            await _repo.DeleteAsync(s.Id);
            await MuatDaftarAsync();
            SetStats(await _repo.GetStatsAsync());
        });
        if (!berhasil) return;

        if (EditingId == s.Id) ResetForm();
        TampilkanToast("Data dihapus");
    }

    public void ResetForm()
    {
        ResetErrors();
        EditingId = null;
        FormNim = FormNama = FormEmail = "";
        FormJurusan = null;
        FormGender = null;
    }

    private void ResetErrors()
        => NimError = NamaError = JurusanError = GenderError = EmailError = "";

    // ---------- Validasi ----------

    private static readonly Regex PolaNim = new(@"^\d{5,15}$");
    private static readonly Regex PolaEmail = new(@"^[^@\s]+@[^@\s]+\.[^@\s]+$");

    private async Task<bool> ValidasiAsync()
    {
        ResetErrors();
        var nim = FormNim.Trim();

        if (nim == "") NimError = "NIM wajib diisi.";
        else if (!PolaNim.IsMatch(nim)) NimError = "NIM harus berupa angka, 5 sampai 15 digit.";

        if (string.IsNullOrWhiteSpace(FormNama)) NamaError = "Nama wajib diisi.";
        if (string.IsNullOrEmpty(FormJurusan)) JurusanError = "Jurusan wajib dipilih.";
        if (string.IsNullOrEmpty(FormGender)) GenderError = "Gender wajib dipilih.";

        var email = FormEmail.Trim();
        if (email != "" && !PolaEmail.IsMatch(email)) EmailError = "Format email tidak valid.";

        if (NimError != "" || NamaError != "" || JurusanError != "" || GenderError != "" || EmailError != "")
            return false;

        // Cek NIM duplikat ke database (kecuali data yang sedang diedit)
        var duplikat = false;
        var ok = await JalankanDb(async () => duplikat = await _repo.NimSudahAdaAsync(nim, EditingId));
        if (!ok) return false;
        if (duplikat) return await TolakDuplikat();
        return true;
    }

    private async Task<bool> TolakDuplikat()
    {
        NimError = "NIM sudah terdaftar.";
        await _dialog.ShowMessageAsync("NIM Duplikat", $"NIM {FormNim.Trim()} sudah dipakai mahasiswa lain.");
        return false;
    }

    // ---------- Penanganan error database ----------

    /// <summary>Menjalankan operasi DB; error ditampilkan sebagai dialog dan aplikasi tidak crash.</summary>
    private async Task<bool> JalankanDb(Func<Task> aksi)
    {
        IsBusy = true;
        try
        {
            await aksi();
            return true;
        }
        catch (NimDuplikatException)
        {
            // Race: NIM diambil pihak lain di antara pengecekan dan penyimpanan
            NimError = "NIM sudah terdaftar.";
            await _dialog.ShowMessageAsync("NIM Duplikat", $"NIM {FormNim.Trim()} sudah dipakai mahasiswa lain.");
            return false;
        }
        catch (Exception ex)
        {
            await _dialog.ShowMessageAsync("Kesalahan Database", "Operasi database gagal: " + ex.Message);
            return false;
        }
        finally
        {
            IsBusy = false;
        }
    }
}
