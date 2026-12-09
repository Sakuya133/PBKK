using StudentManager.Services;

namespace StudentManager.Tests;

/// <summary>
/// Dialog untuk pengujian: overlay tetap dirender (agar terlihat di screenshot),
/// lalu dijawab otomatis.
/// </summary>
public class TestDialogService : IDialogService
{
    private readonly OverlayDialogService _inner;

    public TestDialogService(OverlayDialogService inner) => _inner = inner;

    public bool JawabanKonfirmasi { get; set; } = true;
    public Action<string, string>? SaatTampil { get; set; }
    public List<(string Judul, string Pesan)> Riwayat { get; } = new();

    public async Task ShowMessageAsync(string judul, string pesan, DialogKind jenis = DialogKind.Error)
    {
        Riwayat.Add((judul, pesan));
        var tugas = _inner.ShowMessageAsync(judul, pesan, jenis);
        SaatTampil?.Invoke(judul, pesan);
        _inner.Tutup(true);
        await tugas;
    }

    public async Task<bool> ConfirmAsync(string judul, string pesan)
    {
        Riwayat.Add((judul, pesan));
        var tugas = _inner.ConfirmAsync(judul, pesan);
        SaatTampil?.Invoke(judul, pesan);
        _inner.Tutup(JawabanKonfirmasi);
        return await tugas;
    }
}
