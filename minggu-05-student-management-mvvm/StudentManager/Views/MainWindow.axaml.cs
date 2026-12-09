using System;
using Avalonia.Controls;
using StudentManager.Data;
using StudentManager.Services;
using StudentManager.ViewModels;

namespace StudentManager.Views;

public partial class MainWindow : Window
{
    /// <summary>Tugas pemuatan data awal (agar pengujian bisa menunggu).</summary>
    public System.Threading.Tasks.Task Dimuat { get; }

    // Konstruktor produksi: repository SQL Server + dialog overlay
    public MainWindow() : this(dialog => new StudentViewModel(new StudentRepository(AppConfig.ConnectionString), dialog))
    {
    }

    // Konstruktor lain dipakai pengujian untuk menyuntikkan repository dan dialog sendiri
    public MainWindow(Func<IDialogService, StudentViewModel> buatViewModel)
    {
        InitializeComponent();
        var vm = buatViewModel(new OverlayDialogService(overlayDialog));
        DataContext = vm;
        Dimuat = vm.LoadAsync();
    }
}
