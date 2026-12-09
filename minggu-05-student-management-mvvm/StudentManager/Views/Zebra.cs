using Avalonia;
using Avalonia.Controls;
using Avalonia.Media;

namespace StudentManager.Views;

/// <summary>Attached property untuk memberi warna selang-seling pada baris DataGrid.</summary>
public static class Zebra
{
    public static readonly AttachedProperty<bool> AktifProperty =
        AvaloniaProperty.RegisterAttached<DataGrid, DataGrid, bool>("Aktif");

    public static bool GetAktif(DataGrid g) => g.GetValue(AktifProperty);
    public static void SetAktif(DataGrid g, bool v) => g.SetValue(AktifProperty, v);

    static Zebra()
    {
        AktifProperty.Changed.AddClassHandler<DataGrid>((grid, e) =>
        {
            if (e.NewValue is true) grid.LoadingRow += SaatBarisDimuat;
            else grid.LoadingRow -= SaatBarisDimuat;
        });
    }

    private static void SaatBarisDimuat(object? sender, DataGridRowEventArgs e)
        => e.Row.Background = e.Row.Index % 2 == 1 ? Brush.Parse("#F8FAFC") : Brushes.White;
}
