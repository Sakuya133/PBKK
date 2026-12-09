using System.Threading.Tasks;

namespace StudentManager.Services;

public enum DialogKind { Error, Konfirmasi, Info }

/// <summary>Abstraksi dialog agar ViewModel tidak bergantung pada View.</summary>
public interface IDialogService
{
    Task ShowMessageAsync(string judul, string pesan, DialogKind jenis = DialogKind.Error);
    Task<bool> ConfirmAsync(string judul, string pesan);
}
