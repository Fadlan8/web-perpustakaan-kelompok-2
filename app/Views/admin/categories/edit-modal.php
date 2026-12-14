<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rmp-card border-0">
            <form method="post" action="">
                <?= $view->csrfField() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5 font-serif">Ubah Kategori</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Kategori</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea class="form-control" name="description" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-forest" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-forest">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
