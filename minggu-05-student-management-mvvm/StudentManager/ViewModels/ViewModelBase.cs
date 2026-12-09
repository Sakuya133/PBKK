using System.Collections.Generic;
using System.ComponentModel;
using System.Runtime.CompilerServices;

namespace StudentManager.ViewModels;

/// <summary>Dasar semua ViewModel: INotifyPropertyChanged + SetProperty.</summary>
public abstract class ViewModelBase : INotifyPropertyChanged
{
    public event PropertyChangedEventHandler? PropertyChanged;

    protected void OnPropertyChanged([CallerMemberName] string? nama = null)
        => PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nama));

    // Mengisi field dan memberi tahu View hanya jika nilainya berubah
    protected bool SetProperty<T>(ref T field, T nilai, [CallerMemberName] string? nama = null)
    {
        if (EqualityComparer<T>.Default.Equals(field, nilai)) return false;
        field = nilai;
        OnPropertyChanged(nama);
        return true;
    }
}
