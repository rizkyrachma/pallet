<?php
// Bagian bawah halaman HTML untuk layout SB Admin 2: penutup konten, footer, modal logout, dan skrip lokal.
?>
            </div>
            <!-- Akhir Konten Halaman (.container-fluid) -->
        </div>
        <!-- Akhir Main Content (#content) -->

        <!-- Footer -->
        <footer class="sticky-footer bg-white">
            <div class="container my-auto">
                <div class="copyright text-center my-auto">
                    <span>Aplikasi Pencatatan Palet &copy; <?= e(date('Y')) ?></span>
                </div>
            </div>
        </footer>
        <!-- Akhir Footer -->
    </div>
    <!-- Akhir Content Wrapper (#content-wrapper) -->
</div>
<!-- Akhir Page Wrapper (#wrapper) -->

<!-- Tombol Scroll ke Atas -->
<a class="scroll-to-top rounded" href="#page-top" aria-label="Kembali ke atas">
    <i class="fas fa-angle-up"></i>
</a>

<!-- Modal Konfirmasi Logout -->
<div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="logoutModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="logoutModalLabel">Konfirmasi Logout</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">Klik "Logout" di bawah jika Anda ingin mengakhiri sesi ini.</div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button>
                <form method="post" action="<?= e(url('pages/logout.php')) ?>" class="d-inline">
                    <!-- TODO-CSRF: sisipkan csrf_field() pada T-13 -->
                    <button type="submit" class="btn btn-primary">Logout</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Aksi Form -->
<div class="modal fade" id="modalKonfirmasi" tabindex="-1" role="dialog" aria-labelledby="modalKonfirmasiLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalKonfirmasiLabel">Konfirmasi</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="modalKonfirmasiPesan"></p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button>
                <button class="btn btn-primary" type="button" id="btnKonfirmasiYa">Ya, lanjutkan</button>
            </div>
        </div>
    </div>
</div>

<!-- Skrip JS Lokal SB Admin 2 (urutan wajib: jQuery -> Bootstrap -> jQuery Easing -> SB Admin 2) -->
<script src="<?= e(url('assets/vendor/jquery/jquery.min.js')) ?>"></script>
<script src="<?= e(url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('assets/vendor/jquery-easing/jquery.easing.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/sb-admin-2.min.js')) ?>"></script>
<script>
$(function () {
    // Tutup sidebar secara otomatis saat halaman dibuka di layar HP (< 768px).
    if ($(window).width() < 768) {
        $('body').addClass('sidebar-toggled');
        $('.sidebar').addClass('toggled');
    }

    // Di layar HP, ketuk di luar sidebar akan menutup sidebar yang sedang mengambang.
    $(document).on('click', function (e) {
        if (
            $(window).width() < 768 &&
            !$('.sidebar').hasClass('toggled') &&
            !$(e.target).closest('.sidebar, #sidebarToggleTop').length
        ) {
            $('body').addClass('sidebar-toggled');
            $('.sidebar').addClass('toggled');
        }
    });

    var formAktif = null;
    var $modal = $('#modalKonfirmasi');
    var $pesan = $('#modalKonfirmasiPesan');
    var $btnYa = $('#btnKonfirmasiYa');

    $(document).on('submit', 'form[data-confirm]', function (e) {
        e.preventDefault();
        formAktif = this;

        var pesan = $(this).attr('data-confirm') || 'Lanjutkan aksi ini?';
        var tipe = $(this).attr('data-confirm-tipe') || '';

        $pesan.text(pesan);
        $btnYa
            .prop('disabled', false)
            .removeClass('btn-primary btn-danger')
            .addClass(tipe === 'bahaya' ? 'btn-danger' : 'btn-primary');

        $modal.modal('show');
    });

    $btnYa.on('click', function () {
        if (!formAktif) {
            return;
        }
        $btnYa.prop('disabled', true);
        formAktif.submit();
    });

    $modal.on('hidden.bs.modal', function () {
        formAktif = null;
        $btnYa.prop('disabled', false);
    });
});
</script>
</body>
</html>
