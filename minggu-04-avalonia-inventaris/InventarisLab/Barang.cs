using System;

namespace InventarisLab;

/// <summary>Model data satu barang di inventaris lab.</summary>
public class Barang
{
    public string KodeBarang { get; set; } = "";
    public string NamaBarang { get; set; } = "";
    public string Merek { get; set; } = "";
    public string Kategori { get; set; } = "";
    public DateTime TanggalMasuk { get; set; } = DateTime.Today;
    public string Kondisi { get; set; } = "";

    // Properti bantu untuk tampilan di DataGrid (bukan atribut data)
    public bool IsBaik => Kondisi == "Baik";
    public string TanggalTampil => TanggalMasuk.ToString("dd/MM/yyyy");
}
