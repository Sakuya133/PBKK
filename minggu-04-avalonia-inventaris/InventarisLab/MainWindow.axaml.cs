using System;
using System.Collections.ObjectModel;
using System.Linq;
using Avalonia.Controls;
using Avalonia.Interactivity;
using Avalonia.Media;

namespace InventarisLab;

public partial class MainWindow : Window
{
    // Semua data barang; DataGrid menampilkan hasil filter dari koleksi ini
    private readonly ObservableCollection<Barang> _semuaBarang = new();

    public MainWindow()
    {
        InitializeComponent();
        dpTanggal.SelectedDate = DateTime.Today;
        // Dipasang setelah InitializeComponent agar semua kontrol sudah siap
        // Baris selang-seling (zebra)
        dgBarang.LoadingRow += (_, e) =>
            e.Row.Background = e.Row.Index % 2 == 1 ? Brush.Parse("#F3F4F6") : Brushes.White;
        cmbFilterKategori.SelectionChanged += (_, _) => TerapkanFilter();
        TerapkanFilter();
    }

    private async void BtnTambah_Click(object? sender, RoutedEventArgs e)
    {
        var kode = (txtKode.Text ?? "").Trim();
        var nama = (txtNama.Text ?? "").Trim();
        var merek = (txtMerek.Text ?? "").Trim();

        // Validasi berurutan: kode, nama, merek, kategori, kondisi
        if (kode == "")
        {
            await Dialog.ShowMessage(this, "Validasi", "Kode barang tidak boleh kosong.");
            return;
        }
        if (nama == "")
        {
            await Dialog.ShowMessage(this, "Validasi", "Nama barang tidak boleh kosong.");
            return;
        }
        if (merek == "")
        {
            await Dialog.ShowMessage(this, "Validasi", "Merek tidak boleh kosong.");
            return;
        }
        if (cmbKategori.SelectedItem is not ComboBoxItem item)
        {
            await Dialog.ShowMessage(this, "Validasi", "Kategori harus dipilih.");
            return;
        }
        if (rbBaik.IsChecked != true && rbRusak.IsChecked != true)
        {
            await Dialog.ShowMessage(this, "Validasi", "Kondisi harus dipilih.");
            return;
        }

        // Cek kode duplikat (tanpa memperhatikan huruf besar/kecil)
        if (_semuaBarang.Any(b => string.Equals(b.KodeBarang, kode, StringComparison.OrdinalIgnoreCase)))
        {
            await Dialog.ShowMessage(this, "Duplikat", $"Kode barang \"{kode}\" sudah terdaftar.");
            return;
        }

        _semuaBarang.Add(new Barang
        {
            KodeBarang = kode,
            NamaBarang = nama,
            Merek = merek,
            Kategori = item.Content?.ToString() ?? "",
            TanggalMasuk = dpTanggal.SelectedDate ?? DateTime.Today,
            Kondisi = rbBaik.IsChecked == true ? "Baik" : "Rusak"
        });

        ResetForm();
        TerapkanFilter();
    }

    private void BtnReset_Click(object? sender, RoutedEventArgs e) => ResetForm();

    private async void BtnHapus_Click(object? sender, RoutedEventArgs e)
    {
        if (dgBarang.SelectedItem is not Barang dipilih)
        {
            await Dialog.ShowMessage(this, "Informasi", "Pilih barang yang akan dihapus terlebih dahulu.", JenisDialog.Info);
            return;
        }

        var ya = await Dialog.Confirm(this, "Konfirmasi",
            $"Hapus barang \"{dipilih.NamaBarang}\" ({dipilih.KodeBarang})?");
        if (!ya) return;

        _semuaBarang.Remove(dipilih);
        TerapkanFilter();
    }

    private void TxtCari_TextChanged(object? sender, TextChangedEventArgs e) => TerapkanFilter();

    // Mengosongkan isian form dan memfokuskan kursor ke kode
    private void ResetForm()
    {
        txtKode.Text = "";
        txtNama.Text = "";
        txtMerek.Text = "";
        cmbKategori.SelectedIndex = -1;
        dpTanggal.SelectedDate = DateTime.Today;
        rbBaik.IsChecked = false;
        rbRusak.IsChecked = false;
        txtKode.Focus();
    }

    // Menampilkan data yang cocok dengan kata kunci (kode/nama/merek) dan filter kategori
    private void TerapkanFilter()
    {
        var kunci = (txtCari.Text ?? "").Trim();
        var kategori = cmbFilterKategori.SelectedIndex > 0
            ? (cmbFilterKategori.SelectedItem as ComboBoxItem)?.Content?.ToString()
            : null;

        var hasil = _semuaBarang.Where(b =>
            (kategori == null || b.Kategori == kategori) &&
            (kunci == "" ||
             b.KodeBarang.Contains(kunci, StringComparison.OrdinalIgnoreCase) ||
             b.NamaBarang.Contains(kunci, StringComparison.OrdinalIgnoreCase) ||
             b.Merek.Contains(kunci, StringComparison.OrdinalIgnoreCase))).ToList();

        dgBarang.ItemsSource = hasil;
        txtKosong.IsVisible = hasil.Count == 0;
        txtKosong.Text = _semuaBarang.Count == 0 ? "Belum ada barang" : "Tidak ada barang yang cocok";
        UpdateJumlah(hasil.Count);
    }

    // Memperbarui teks jumlah dan kartu statistik
    private void UpdateJumlah(int tampil)
    {
        txtJumlah.Text = $"Menampilkan {tampil} dari {_semuaBarang.Count} barang";
        txtTotal.Text = _semuaBarang.Count.ToString();
        txtBaik.Text = _semuaBarang.Count(b => b.IsBaik).ToString();
        txtRusak.Text = _semuaBarang.Count(b => !b.IsBaik).ToString();
    }
}
