<footer class="site-footer">
    <div class="container">
        <div class="row gy-4">
            <div class="col-lg-4">
                <a class="footer-brand d-inline-flex align-items-center gap-2 mb-3" href="<?= url_to('home') ?>">
                    <img src="<?= asset_url('img/logo.svg') ?>" width="36" height="36" alt="">
                    <span>ShopEase</span>
                </a>
                <p class="mb-3">Toko online untuk kebutuhan harian. Pilihan produk yang rapi, harga jelas, dan layanan yang ramah.</p>
                <div class="d-flex gap-2" aria-label="Media sosial">
                    <a class="social" href="#" aria-label="Instagram ShopEase"><i class="bi bi-instagram" aria-hidden="true"></i></a>
                    <a class="social" href="#" aria-label="Facebook ShopEase"><i class="bi bi-facebook" aria-hidden="true"></i></a>
                    <a class="social" href="#" aria-label="YouTube ShopEase"><i class="bi bi-youtube" aria-hidden="true"></i></a>
                    <a class="social" href="#" aria-label="WhatsApp ShopEase"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>
                </div>
            </div>
            <div class="col-6 col-lg-2 offset-lg-1">
                <h2 class="footer-title">Kategori</h2>
                <?= view_cell('App\Cells\CategoryMenu::render', ['variant' => 'footer'], 300) ?>
            </div>
            <div class="col-6 col-lg-2">
                <h2 class="footer-title">Halaman</h2>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= url_to('home') ?>">Beranda</a></li>
                    <li><a href="<?= url_to('catalog') ?>">Katalog</a></li>
                    <li><a href="<?= url_to('about') ?>">Tentang</a></li>
                    <li><a href="<?= url_to('contact') ?>">Kontak</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h2 class="footer-title">Kontak</h2>
                <ul class="list-unstyled footer-links">
                    <li><i class="bi bi-geo-alt me-2" aria-hidden="true"></i>Jl. Contoh Raya No. 10, Surabaya</li>
                    <li><i class="bi bi-envelope me-2" aria-hidden="true"></i>halo@shopease.test</li>
                    <li><i class="bi bi-telephone me-2" aria-hidden="true"></i>(031) 555-0100</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> ShopEase. Data dan alamat pada situs ini fiktif.</span>
            <span>Tugas PBKK Minggu 11 &middot; CodeIgniter <?= \CodeIgniter\CodeIgniter::CI_VERSION ?></span>
        </div>
    </div>
</footer>
