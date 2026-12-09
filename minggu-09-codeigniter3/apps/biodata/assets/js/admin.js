(function ($) {
    // Modal konfirmasi hapus: isi nama dan alamat POST dari tombol yang diklik
    $(document).on('click', '.btn-hapus', function () {
        $('#hapus-nama').text($(this).data('nama'));
        $('#form-hapus').attr('action', $(this).data('action'));
        $('#hapusModal').modal('show');
    });
    // Pratinjau foto sebelum diunggah
    $('#foto').on('change', function () {
        var f = this.files && this.files[0];
        if (!f) { return; }
        var r = new FileReader();
        r.onload = function (e) { $('#preview').attr('src', e.target.result).removeClass('d-none'); };
        r.readAsDataURL(f);
    });
})(jQuery);
