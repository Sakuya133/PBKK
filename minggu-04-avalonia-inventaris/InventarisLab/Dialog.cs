using System;
using System.Threading.Tasks;
using Avalonia;
using Avalonia.Controls;
using Avalonia.Layout;
using Avalonia.Media;

namespace InventarisLab;

/// <summary>
/// Dialog pesan dan konfirmasi buatan sendiri (Avalonia tidak punya MessageBox).
/// </summary>
public class Dialog : Window
{
    private bool _hasil;

    /// <summary>
    /// Hook untuk pengujian: dipanggil setiap dialog akan ditampilkan.
    /// Jika mengembalikan nilai non-null, dialog tidak dibuka dan nilai itu dipakai sebagai hasil.
    /// Bernilai null pada penggunaan normal sehingga perilaku aplikasi tidak berubah.
    /// </summary>
    public static Func<string, string, bool, bool?>? HookUji { get; set; }

    /// <summary>Dialog yang sedang terbuka (hook untuk pengujian, null jika tidak ada).</summary>
    public static Dialog? Aktif { get; private set; }

    private Dialog(string judul, string pesan, bool konfirmasi)
    {
        Title = judul;
        Width = 380;
        SizeToContent = SizeToContent.Height;
        CanResize = false;
        WindowStartupLocation = WindowStartupLocation.CenterOwner;

        var judulTeks = new TextBlock
        {
            Text = judul,
            FontWeight = FontWeight.SemiBold,
            FontSize = 16,
            Margin = new Thickness(0, 0, 0, 10)
        };

        var teks = new TextBlock
        {
            Text = pesan,
            TextWrapping = TextWrapping.Wrap,
            Margin = new Thickness(0, 0, 0, 20)
        };

        var tombol = new StackPanel
        {
            Orientation = Orientation.Horizontal,
            HorizontalAlignment = HorizontalAlignment.Right,
            Spacing = 8
        };

        if (konfirmasi)
        {
            tombol.Children.Add(BuatTombol("Ya", true));
            tombol.Children.Add(BuatTombol("Tidak", false));
        }
        else
        {
            tombol.Children.Add(BuatTombol("OK", true));
        }

        Content = new StackPanel
        {
            Margin = new Thickness(20),
            Children = { judulTeks, teks, tombol }
        };
    }

    private Button BuatTombol(string label, bool nilai)
    {
        var b = new Button { Content = label, MinWidth = 70, HorizontalContentAlignment = HorizontalAlignment.Center };
        b.Click += (_, _) =>
        {
            _hasil = nilai;
            Close();
        };
        return b;
    }

    /// <summary>Menampilkan dialog pesan dengan tombol OK.</summary>
    public static async Task TampilkanPesan(Window pemilik, string judul, string pesan)
    {
        if (HookUji?.Invoke(judul, pesan, false) != null) return;
        await Tampilkan(new Dialog(judul, pesan, false), pemilik);
    }

    /// <summary>Menampilkan dialog Ya/Tidak. Mengembalikan true jika memilih Ya.</summary>
    public static async Task<bool> TampilkanKonfirmasi(Window pemilik, string judul, string pesan)
    {
        var hasilHook = HookUji?.Invoke(judul, pesan, true);
        if (hasilHook != null) return hasilHook.Value;

        var dialog = new Dialog(judul, pesan, true);
        await Tampilkan(dialog, pemilik);
        return dialog._hasil;
    }

    private static async Task Tampilkan(Dialog dialog, Window pemilik)
    {
        Aktif = dialog;
        await dialog.ShowDialog(pemilik);
        Aktif = null;
    }
}
