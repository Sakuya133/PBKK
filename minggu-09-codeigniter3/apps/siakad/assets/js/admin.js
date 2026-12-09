(function ($) {
    // Modal konfirmasi hapus: nama dan alamat POST diisi dari tombol yang diklik
    $(document).on('click', '.btn-hapus', function () {
        $('#hapus-nama').text($(this).data('nama'));
        $('#form-hapus').attr('action', $(this).data('action'));
        $('#hapusModal').modal('show');
    });
})(jQuery);
