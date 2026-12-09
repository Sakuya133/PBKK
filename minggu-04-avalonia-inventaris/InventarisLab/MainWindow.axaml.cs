using System;
using System.Collections.ObjectModel;
using System.Linq;
using Avalonia.Controls;
using Avalonia.Interactivity;

namespace InventarisLab;

public partial class MainWindow : Window
{
    // Semua data barang; DataGrid menampilkan hasil filter dari koleksi ini
    private readonly ObservableCollection<Barang> _semuaBarang = new();

    public MainWindow()
    {
        InitializeComponent();
        dpTanggal.SelectedDate = DateTime.Today;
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
            await Dialog.TampilkanPesan(this, "Validasi", "Kode barang tidak boleh kosong.");
            return;
        }
        if (nama == "")
        {
            await Dialog.TampilkanPesan(this, "Validasi", "Nama barang tidak boleh kosong.");
            return;
        }
        if (merek == "")
        {
            await Dialog.TampilkanPesan(this, "Validasi", "Merek tidak boleh kosong.");
            return;
        }
        if (cmbKategori.SelectedItem is not ComboBoxItem item)
        {
            await Dialog.TampilkanPesan(this, "Validasi", "Kategori harus dipilih.");
            return;
        }
        if (rbBaik.IsChecked != true && rbRusak.IsChecked != true)
        {
            await Dialog.TampilkanPesan(this, "Validasi", "Kondisi harus dipilih.");
            return;
        }

        // Cek kode duplikat (tanpa memperhatikan huruf besar/kecil)
        if (_semuaBarang.Any(b => string.Equals(b.KodeBarang, kode, StringComparison.OrdinalIgnoreCase)))
        {
            await Dialog.TampilkanPesan(this, "Duplikat", $"Kode barang \"{kode}\" sudah terdaftar.");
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
            await Dialog.TampilkanPesan(this, "Informasi", "Pilih barang yang akan dihapus terlebih dahulu.");
            return;
        }

        var ya = await Dialog.TampilkanKonfirmasi(this, "Konfirmasi",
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

    // Menampilkan data yang cocok dengan kata kunci (kode/nama/merek)
    private void TerapkanFilter()
    {
        var kunci = (txtCari.Text ?? "").Trim();
        var hasil = _semuaBarang.Where(b =>
            kunci == "" ||
            b.KodeBarang.Contains(kunci, StringComparison.OrdinalIgnoreCase) ||
            b.NamaBarang.Contains(kunci, StringComparison.OrdinalIgnoreCase) ||
            b.Merek.Contains(kunci, StringComparison.OrdinalIgnoreCase)).ToList();

        dgBarang.ItemsSource = hasil;
        UpdateJumlah(hasil.Count);
    }

    private void UpdateJumlah(int tampil) =>
        txtJumlah.Text = $"Menampilkan {tampil} dari {_semuaBarang.Count} barang";
}
