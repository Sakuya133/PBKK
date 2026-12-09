using System.Threading.Tasks;
using Avalonia;
using Avalonia.Controls;
using Avalonia.Layout;
using Avalonia.Media;

namespace StudentManager.Services;

/// <summary>
/// Dialog modal berupa overlay di dalam window: lapisan gelap dan kartu di tengah.
/// Memakai sebuah Grid kosong (overlayDialog) milik MainWindow sebagai wadah.
/// </summary>
public class OverlayDialogService : IDialogService
{
    private const string IkonError = "M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z";
    private const string IkonPeringatan = "M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z";
    private const string IkonInfo = "M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z";

    private readonly Grid _host;
    private TaskCompletionSource<bool>? _tcs;

    public OverlayDialogService(Grid host) => _host = host;

    public Task ShowMessageAsync(string judul, string pesan, DialogKind jenis = DialogKind.Error)
        => Tampil(judul, pesan, jenis, false);

    public Task<bool> ConfirmAsync(string judul, string pesan)
        => Tampil(judul, pesan, DialogKind.Konfirmasi, true);

    /// <summary>Menutup dialog dengan hasil tertentu (dipakai tombol, dan oleh pengujian).</summary>
    public void Tutup(bool hasil)
    {
        _host.IsVisible = false;
        _host.Children.Clear();
        _tcs?.TrySetResult(hasil);
    }

    private Task<bool> Tampil(string judul, string pesan, DialogKind jenis, bool konfirmasi)
    {
        _tcs = new TaskCompletionSource<bool>();
        var (warna, ikon) = jenis switch
        {
            DialogKind.Error => ("#DC2626", IkonError),
            DialogKind.Konfirmasi => ("#F59E0B", IkonPeringatan),
            _ => ("#2563EB", IkonInfo)
        };
        var brush = Brush.Parse(warna);

        Button Tombol(string nama, string label, bool hasil, bool utama)
        {
            var b = new Button { Name = nama, Content = label, MinWidth = 80, HorizontalContentAlignment = HorizontalAlignment.Center };
            b.Classes.Add(utama ? (hasil && jenis == DialogKind.Konfirmasi ? "danger" : "primary") : "secondary");
            b.Click += (_, _) => Tutup(hasil);
            return b;
        }

        var tombol = new StackPanel { Orientation = Orientation.Horizontal, HorizontalAlignment = HorizontalAlignment.Right, Spacing = 8 };
        Button fokus;
        if (konfirmasi)
        {
            fokus = Tombol("btnDlgYa", "Ya, hapus", true, true);
            tombol.Children.Add(Tombol("btnDlgTidak", "Batal", false, false));
            tombol.Children.Add(fokus);
        }
        else
        {
            fokus = Tombol("btnDlgOk", "OK", true, true);
            tombol.Children.Add(fokus);
        }

        var kepala = new StackPanel { Orientation = Orientation.Horizontal, Spacing = 10, Margin = new Thickness(0, 0, 0, 10) };
        kepala.Children.Add(new PathIcon { Data = Geometry.Parse(ikon), Width = 24, Height = 24, Foreground = brush });
        kepala.Children.Add(new TextBlock { Name = "dlgJudul", Text = judul, FontSize = 18, FontWeight = FontWeight.SemiBold, VerticalAlignment = VerticalAlignment.Center });

        var isi = new StackPanel { Margin = new Thickness(24, 20, 24, 20) };
        isi.Children.Add(kepala);
        isi.Children.Add(new TextBlock { Name = "dlgPesan", Text = pesan, TextWrapping = TextWrapping.Wrap, Foreground = Brush.Parse("#475569"), Margin = new Thickness(0, 0, 0, 20) });
        isi.Children.Add(tombol);

        var susunan = new StackPanel();
        susunan.Children.Add(new Border { Height = 6, Background = brush });
        susunan.Children.Add(isi);

        _host.Children.Clear();
        _host.Children.Add(new Border { Background = Brush.Parse("#99111827") });
        _host.Children.Add(new Border
        {
            Width = 440,
            Background = Brushes.White,
            CornerRadius = new CornerRadius(12),
            ClipToBounds = true,
            VerticalAlignment = VerticalAlignment.Center,
            HorizontalAlignment = HorizontalAlignment.Center,
            BoxShadow = BoxShadows.Parse("0 8 24 0 #40000000"),
            Child = susunan
        });
        _host.IsVisible = true;
        fokus.Focus();
        return _tcs.Task;
    }
}
