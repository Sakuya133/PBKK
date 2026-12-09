<div class="modal fade" id="hapusModal" tabindex="-1" role="dialog" aria-labelledby="hapusJudul" aria-hidden="true">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="hapusJudul">Hapus data?</h5>
            <button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">Data <strong id="hapus-nama"></strong> akan dihapus permanen, termasuk fotonya.</div>
        <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button>
            <form method="post" id="form-hapus" class="d-inline">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                <button type="submit" class="btn btn-danger" id="konfirmasi-hapus">Ya, hapus</button>
            </form>
        </div>
    </div></div>
</div>
