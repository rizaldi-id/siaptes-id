<?php
// upgrade.php - Halaman Aktivasi PRO VIP Rp 29.000 (Simpel, 1-Klik Bayar)
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/payment_gateway.php';

requireLogin();
$db = getDB();
$user = currentUser();
$isUserPremium = isPremiumUser();

$package_id = isset($_GET['package_id']) ? intval($_GET['package_id']) : 0;
$selectedPackage = null;
if ($package_id > 0) {
    $stmtPkg = $db->prepare("SELECT * FROM packages WHERE id = ? AND is_active = 1");
    $stmtPkg->execute([$package_id]);
    $selectedPackage = $stmtPkg->fetch();
}

$gateways = getAvailablePaymentGateways();
$gwMeta = $gateways['midtrans'];
$isPaymentReady = !empty($gwMeta['configured']);

// Cek apakah user memiliki tagihan pending
$stmtPending = $db->prepare("SELECT * FROM transactions WHERE user_id = ? AND status = 'pending' ORDER BY created_at DESC LIMIT 1");
$stmtPending->execute([$user['id']]);
$pendingTx = $stmtPending->fetch();

if ($pendingTx && !$isUserPremium) {
    $pendingProvider = detectTransactionProvider($pendingTx);
    $shouldExpirePending = isTransactionLinkExpired($pendingTx) || ($pendingProvider !== 'midtrans');

    if ($pendingProvider === 'midtrans' && isMidtransServerKeyValid()) {
        $midCheck = checkMidtransOrderStatus($pendingTx['invoice_number']);
        if (!empty($midCheck['paid'])) {
            activateUserProFromTransaction($db, $pendingTx, 'Lunas Otomatis (' . ($midCheck['channel'] ?: 'Pembayaran Online') . ')');
            $isUserPremium = true;
            $pendingTx = null;
        } elseif (isMidtransTerminalFailureStatus($midCheck['status'] ?? '')) {
            $shouldExpirePending = true;
        }
    }

    if ($pendingTx && $shouldExpirePending) {
        $db->prepare("UPDATE transactions SET status = 'rejected', notes = ?, updated_at = ? WHERE id = ?")
           ->execute(['Tagihan lama diganti otomatis', date('Y-m-d H:i:s'), $pendingTx['id']]);
        $pendingTx = null;
    }
}

// Handle klik tombol "Klik di Sini untuk Bayar" -> buat / lanjutkan tagihan Midtrans & buka jendela bayar
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $pkg_id = !empty($_POST['package_id']) ? intval($_POST['package_id']) : null;
    $finalAmount = PRO_VIP_BASE_PRICE; // Rp 29.000
    $forceNew = !empty($_POST['force_new']);

    if (!$isPaymentReady) {
        header('Location: upgrade.php?msg=' . urlencode('Layanan pembayaran sedang disiapkan. Silakan coba beberapa saat lagi atau hubungi Admin.'));
        exit;
    }

    if (
        !$forceNew
        && $pendingTx
        && (int)$pendingTx['amount'] === $finalAmount
        && detectTransactionProvider($pendingTx) === 'midtrans'
        && !isTransactionLinkExpired($pendingTx, 43200)
    ) {
        header('Location: payment_checkout.php?invoice=' . urlencode($pendingTx['invoice_number']) . '&autopay=1');
        exit;
    }

    $invNumber = createFreshProVipTransaction(
        $db,
        (int)$user['id'],
        $pkg_id,
        $finalAmount,
        'Digantikan tagihan pembayaran baru',
        'midtrans'
    );

    header('Location: payment_checkout.php?invoice=' . urlencode($invNumber) . '&autopay=1');
    exit;
}

// Ambil riwayat transaksi user ini
$stmtHistory = $db->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmtHistory->execute([$user['id']]);
$userTransactions = $stmtHistory->fetchAll();

$page_title = "Upgrade PRO VIP Rp 29.000 - SIAP TES";
require_once __DIR__ . '/includes/header.php';
?>

<style>
.pay-chip-list {
    display: flex;
    gap: 0.38rem;
    flex-wrap: wrap;
}
.pay-chip {
    background: #ffffff;
    border: 1px solid #dbe4ef;
    color: #334155;
    font-size: 0.74rem;
    font-weight: 700;
    padding: 3px 9px;
    border-radius: 6px;
}
.pay-summary-box {
    background: #f8fafc;
    border: 1px solid var(--core-border);
    border-radius: var(--radius-sm);
    padding: 0.95rem 1.05rem;
    margin-bottom: 1.2rem;
    font-size: 0.85rem;
}
.pay-summary-row {
    display: flex;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.4rem;
}
.pay-summary-row:last-child {
    margin-bottom: 0;
    border-top: 1px dashed var(--core-border);
    padding-top: 0.5rem;
    margin-top: 0.4rem;
}
</style>

<div style="max-width: 920px; margin: 0 auto;">
    <div style="text-align: center; margin-bottom: 2rem;">
        <div style="display: inline-flex; align-items: center; gap: 6px; margin-bottom: 0.45rem;">
            <span class="badge badge-gold" style="font-size: 0.8rem; padding: 0.35rem 0.85rem;">
                <?= ui_icon('crown', 14) ?> AKSES PRO VIP SEUMUR HIDUP
            </span>
        </div>
        <h1 style="font-size: clamp(1.65rem, 3vw, 2.15rem); font-weight: 800; color: var(--core-navy); margin-top: 0.25rem; margin-bottom: 0.5rem;">
            Aktifkan PRO VIP — <span style="color: #b45309;">Rp <?= number_format(PRO_VIP_BASE_PRICE, 0, ',', '.') ?></span>
        </h1>
        <p style="color: var(--core-text-muted); font-size: 0.98rem; max-width: 650px; margin: 0 auto;">
            Sekali bayar untuk selamanya. Buka semua tryout CAT, ribuan bank soal, dan pembahasan lengkap — akun langsung aktif otomatis setelah bayar.
        </p>
    </div>

    <?php if ($pendingTx && !$isUserPremium): ?>
        <div class="gov-notice" style="border-left-color: var(--core-gold); background: #fffbeb; margin-bottom: 1.75rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 0.85rem;">
                <div class="gov-notice-icon" style="background: #fef3c7; color: #b45309;"><?= ui_icon('credit-card', 18) ?></div>
                <div class="gov-notice-content">
                    <h4 style="color: #92400e;">Anda Memiliki Tagihan Belum Dibayar</h4>
                    <p style="color: #78350f; margin: 0;">
                        Invoice <b>#<?= htmlspecialchars($pendingTx['invoice_number']) ?></b> sebesar <b>Rp <?= number_format((int)$pendingTx['amount'], 0, ',', '.') ?></b> menunggu diselesaikan.
                    </p>
                </div>
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <a href="payment_checkout.php?invoice=<?= urlencode($pendingTx['invoice_number']) ?>&amp;autopay=1" class="btn btn-gold btn-sm">
                    <?= ui_icon('credit-card', 14) ?> Klik di Sini untuk Bayar <?= ui_icon('arrow-right', 14, 'icon-arrow') ?>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isUserPremium): ?>
        <div class="card card-gold-top" style="text-align: center; padding: 2.25rem; margin-bottom: 2.5rem;">
            <div style="margin-bottom: 0.65rem;"><?= ui_icon_box('crown', 'gold', 24) ?></div>
            <h3 style="color: var(--core-navy); font-size: 1.4rem; font-weight: 800; margin-top: 0.5rem; margin-bottom: 0.35rem;">
                Status Akun Anda: Member PRO VIP Aktif
            </h3>
            <p style="color: var(--core-text-muted); font-size: 0.95rem; max-width: 600px; margin: 0 auto 1.25rem;">
                Anda sudah memiliki akses penuh tanpa batas ke seluruh paket tryout CPNS, BUMN, Kedinasan, Psikotes, kunci jawaban, dan pembahasan lengkap di <b>siaptes.id</b>.
            </p>
            <div style="display: flex; justify-content: center; gap: 0.75rem; flex-wrap: wrap;">
                <a href="tryout.php" class="btn btn-primary"><?= ui_icon('play', 15) ?> Mulai Tryout PRO <?= ui_icon('arrow-right', 14, 'icon-arrow') ?></a>
                <a href="latihan.php" class="btn btn-secondary"><?= ui_icon('book-open', 15) ?> Buka Bank Soal Lengkap</a>
            </div>
        </div>
    <?php else: ?>
        <div class="grid-2" style="align-items: start; margin-bottom: 2.25rem;">
            <!-- Kolom Kiri: Manfaat & Harga -->
            <div class="card card-gold-top">
                <span class="badge" style="background: var(--core-danger-light); color: var(--core-danger); font-weight: 800; margin-bottom: 0.7rem;">
                    PAKET HEMAT ALL-ACCESS
                </span>

                <h3 style="font-size: 1.3rem; font-weight: 800; color: var(--core-navy); margin-bottom: 0.45rem;">
                    Apa Saja yang Terbuka?
                </h3>
                <p style="font-size: 0.87rem; color: var(--core-text-muted); margin-bottom: 1.15rem;">
                    Cukup sekali bayar, seluruh fitur latihan premium langsung terbuka tanpa biaya langganan bulanan.
                </p>

                <?php if ($selectedPackage): ?>
                    <div class="ui-inline" style="background: #eef6fc; border-left: 4px solid var(--core-blue); padding: 0.7rem 0.95rem; border-radius: var(--radius-sm); margin-bottom: 1rem; font-size: 0.84rem; color: var(--core-navy);">
                        <?= ui_icon('layers', 15) ?> <span>Membuka <b><?= htmlspecialchars($selectedPackage['title']) ?></b> dan semua paket lainnya.</span>
                    </div>
                <?php endif; ?>

                <div style="margin-bottom: 1.25rem; background: var(--core-navy-subtle); padding: 1.15rem; border-radius: var(--radius-sm); border: 1px solid var(--core-border);">
                    <div style="font-size: 0.84rem; color: var(--core-text-muted); text-decoration: line-through;">Rp <?= number_format(PRO_VIP_STRIKE_PRICE, 0, ',', '.') ?></div>
                    <div style="display: flex; align-items: baseline; gap: 0.5rem;">
                        <span style="font-size: 2.35rem; font-weight: 900; color: var(--core-navy);">Rp <?= number_format(PRO_VIP_BASE_PRICE, 0, ',', '.') ?></span>
                        <span style="font-size: 0.85rem; color: var(--core-text-muted);">/ sekali bayar</span>
                    </div>
                </div>

                <div style="font-size: 0.87rem; color: var(--core-text); display: flex; flex-direction: column; gap: 0.55rem;">
                    <div class="ui-inline" style="align-items: flex-start;"><span style="color: var(--core-success); margin-top: 2px;"><?= ui_icon('check-circle', 16) ?></span><span><b>CPNS / ASN:</b> Tryout CAT 110 soal standar BKN</span></div>
                    <div class="ui-inline" style="align-items: flex-start;"><span style="color: var(--core-success); margin-top: 2px;"><?= ui_icon('check-circle', 16) ?></span><span><b>BUMN:</b> Simulasi TKD, AKHLAK &amp; Bahasa Inggris</span></div>
                    <div class="ui-inline" style="align-items: flex-start;"><span style="color: var(--core-success); margin-top: 2px;"><?= ui_icon('check-circle', 16) ?></span><span><b>Kedinasan:</b> Paket PKN STAN, STIS, IPDN &amp; Poltekip</span></div>
                    <div class="ui-inline" style="align-items: flex-start;"><span style="color: var(--core-success); margin-top: 2px;"><?= ui_icon('check-circle', 16) ?></span><span><b>Psikotes Kerja:</b> Penalaran Logika, Spasial &amp; SJT</span></div>
                    <div class="ui-inline" style="align-items: flex-start;"><span style="color: var(--core-success); margin-top: 2px;"><?= ui_icon('check-circle', 16) ?></span><span><b>Bank Soal Bebas Kuota:</b> Latihan 10 s.d. 50+ soal sekaligus</span></div>
                    <div class="ui-inline" style="align-items: flex-start;"><span style="color: var(--core-success); margin-top: 2px;"><?= ui_icon('check-circle', 16) ?></span><span><b>Pembahasan Lengkap:</b> Kunci &amp; cara cepat setiap soal</span></div>
                </div>
            </div>

            <!-- Kolom Kanan: Kotak Pembayaran Simpel (Langsung 1 Tombol) -->
            <div class="card card-navy-top">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem; gap: 0.5rem;">
                    <h3 class="ui-inline" style="font-size: 1.18rem; font-weight: 800; color: var(--core-navy); margin: 0;">
                        <?= ui_icon('credit-card', 18) ?> Pembayaran Praktis
                    </h3>
                    <span class="badge badge-success">AKTIF OTOMATIS</span>
                </div>
                <p style="font-size: 0.85rem; color: var(--core-text-muted); margin-bottom: 1rem;">
                    Pilih metode yang paling mudah saat jendela pembayaran muncul. Akun langsung aktif setelah transfer berhasil.
                </p>

                <div style="margin-bottom: 1.1rem;">
                    <div style="font-size: 0.78rem; font-weight: 700; color: var(--core-navy); margin-bottom: 0.45rem;">Metode Pembayaran yang Didukung:</div>
                    <div class="pay-chip-list">
                        <span class="pay-chip">QRIS</span>
                        <span class="pay-chip">GoPay</span>
                        <span class="pay-chip">Bank Mandiri</span>
                        <span class="pay-chip">BRI</span>
                        <span class="pay-chip">BNI</span>
                        <span class="pay-chip">BSI</span>
                        <span class="pay-chip">CIMB Niaga</span>
                        <span class="pay-chip">Permata Bank</span>
                    </div>
                </div>

                <div class="pay-summary-box">
                    <div class="pay-summary-row">
                        <span style="color: var(--core-text-muted);">Nama Akun</span>
                        <b style="color: var(--core-navy);"><?= htmlspecialchars($user['name']) ?></b>
                    </div>
                    <div class="pay-summary-row">
                        <span style="color: var(--core-text-muted);">Email</span>
                        <span><?= htmlspecialchars($user['email']) ?></span>
                    </div>
                    <div class="pay-summary-row">
                        <span style="font-weight: 700; color: var(--core-navy);">Total Bayar</span>
                        <b style="font-size: 1.08rem; color: #b45309;">Rp <?= number_format(PRO_VIP_BASE_PRICE, 0, ',', '.') ?></b>
                    </div>
                </div>

                <form method="POST" action="upgrade.php">
                    <input type="hidden" name="package_id" value="<?= $package_id ?>">
                    <button type="submit" class="btn btn-gold" <?= !$isPaymentReady ? 'disabled' : '' ?> style="width: 100%; font-size: 1.04rem; font-weight: 800; padding: 0.98rem 1.25rem; justify-content: center; box-shadow: 0 4px 14px rgba(223, 154, 44, 0.34);">
                        <?= ui_icon('credit-card', 17) ?> Klik di Sini untuk Bayar (Rp <?= number_format(PRO_VIP_BASE_PRICE, 0, ',', '.') ?>) <?= ui_icon('arrow-right', 16, 'icon-arrow') ?>
                    </button>
                    <?php if (!$isPaymentReady): ?>
                        <p style="font-size: 0.78rem; color: #b45309; text-align: center; margin: 0.6rem 0 0;">
                            Layanan pembayaran sedang disiapkan oleh Admin.
                        </p>
                    <?php else: ?>
                        <p style="font-size: 0.77rem; color: var(--core-text-muted); text-align: center; margin: 0.65rem 0 0;">
                            Pembayaran aman &bull; Akun PRO VIP aktif otomatis dalam hitungan detik.
                        </p>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Perbandingan Fitur Singkat -->
    <div class="card card-gold-top" style="margin-bottom: 2.25rem; padding: 1.85rem;">
        <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--core-navy); margin-bottom: 1.15rem; text-align: center;">
            Perbandingan Akun Gratis vs PRO VIP (Rp <?= number_format(PRO_VIP_BASE_PRICE, 0, ',', '.') ?>)
        </h3>

        <div style="overflow-x: auto;">
            <table class="table" style="font-size: 0.9rem;">
                <thead>
                    <tr>
                        <th style="width: 45%;">Fitur SIAP TES</th>
                        <th style="width: 25%; text-align: center;">Akun Gratis</th>
                        <th style="width: 30%; text-align: center; background: #fef3c7; color: #b45309; font-weight: 800;">
                            <span class="ui-inline"><?= ui_icon('crown', 14) ?> PRO VIP</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><b>Simulasi Tryout CAT Penuh</b></td>
                        <td style="text-align: center; color: var(--core-text-muted);">Hanya Mini Trial</td>
                        <td style="text-align: center; font-weight: 700; color: #047857; background: #fffbeb;">Semua Paket Terbuka</td>
                    </tr>
                    <tr>
                        <td><b>Bank Soal Mandiri</b></td>
                        <td style="text-align: center; color: var(--core-text-muted);">Maks 5 Soal / Sesi</td>
                        <td style="text-align: center; font-weight: 700; color: #047857; background: #fffbeb;">10, 20, 30 s.d. Semua Soal</td>
                    </tr>
                    <tr>
                        <td><b>Tryout CPNS, BUMN, Kedinasan &amp; Psikotes</b></td>
                        <td style="text-align: center; color: #dc2626;">Terkunci</td>
                        <td style="text-align: center; font-weight: 700; color: #047857; background: #fffbeb;">Akses Bebas Kapan Saja</td>
                    </tr>
                    <tr>
                        <td><b>Kunci &amp; Pembahasan Lengkap</b></td>
                        <td style="text-align: center; color: var(--core-text-muted);">Terbatas</td>
                        <td style="text-align: center; font-weight: 700; color: #047857; background: #fffbeb;">Lengkap Semua Soal</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (!empty($userTransactions)): ?>
        <div class="card" style="margin-bottom: 2.5rem;">
            <h3 class="ui-inline" style="font-size: 1.12rem; font-weight: 800; color: var(--core-navy); margin-bottom: 1rem;">
                <?= ui_icon('file-text', 18) ?> Riwayat Pembayaran Anda
            </h3>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. Invoice</th>
                            <th>Metode</th>
                            <th>Nominal</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($userTransactions as $utx):
                            $rawPm = (string)($utx['payment_method'] ?? '');
                            $cleanPm = (stripos($rawPm, 'doku') !== false || stripos($rawPm, 'midtrans') !== false || trim($rawPm) === '')
                                ? 'Pembayaran Online'
                                : $rawPm;
                        ?>
                            <tr>
                                <td><b><?= htmlspecialchars($utx['invoice_number']) ?></b></td>
                                <td><span class="badge badge-navy"><?= htmlspecialchars($cleanPm) ?></span></td>
                                <td><b>Rp <?= number_format((int)$utx['amount'], 0, ',', '.') ?></b></td>
                                <td style="font-size: 0.82rem; color: var(--core-text-muted);"><?= date('d/m/Y H:i', strtotime($utx['created_at'])) ?></td>
                                <td>
                                    <?php if ($utx['status'] === 'approved'): ?>
                                        <span class="badge badge-success">Lunas / PRO Aktif</span>
                                    <?php elseif ($utx['status'] === 'pending' && !isTransactionLinkExpired($utx)): ?>
                                        <span class="badge badge-gold">Menunggu Pembayaran</span>
                                    <?php elseif ($utx['status'] === 'pending'): ?>
                                        <span class="badge badge-danger">Kedaluwarsa</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Dibatalkan</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right;">
                                    <?php if ($utx['status'] === 'pending' && isTransactionLinkExpired($utx)): ?>
                                        <a href="payment_checkout.php?invoice=<?= urlencode($utx['invoice_number']) ?>&amp;new_link=1" class="btn btn-gold btn-sm">
                                            <?= ui_icon('refresh', 13) ?> Bayar Ulang
                                        </a>
                                    <?php else: ?>
                                        <a href="payment_checkout.php?invoice=<?= urlencode($utx['invoice_number']) ?><?= $utx['status'] === 'pending' ? '&amp;autopay=1' : '' ?>" class="btn btn-secondary btn-sm">
                                            <?= $utx['status'] === 'pending' ? (ui_icon('credit-card', 13) . ' Klik untuk Bayar') : (ui_icon('file-text', 13) . ' Kwitansi') ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
