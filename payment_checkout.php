<?php
// payment_checkout.php - Halaman Pembayaran Simpel (Midtrans-only, 1-Klik Bayar Otomatis)
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/payment_gateway.php';

requireLogin();
$db = getDB();
$user = currentUser();

$invoice = isset($_GET['invoice']) ? trim($_GET['invoice']) : '';
if ($invoice === '') {
    header('Location: upgrade.php');
    exit;
}

if (isAdmin()) {
    $stmt = $db->prepare("SELECT t.*, u.name as user_name, u.email as user_email FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.invoice_number = ? LIMIT 1");
    $stmt->execute([$invoice]);
} else {
    $stmt = $db->prepare("SELECT t.*, u.name as user_name, u.email as user_email FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.invoice_number = ? AND t.user_id = ? LIMIT 1");
    $stmt->execute([$invoice, $user['id']]);
}
$tx = $stmt->fetch();

if (!$tx) {
    header('Location: upgrade.php?msg=' . urlencode('Tagihan pembayaran tidak ditemukan.'));
    exit;
}

$txProvider = detectTransactionProvider($tx);

// Jika tagihan pending adalah invoice lama non-Midtrans, ganti otomatis ke tagihan Midtrans baru
if ($tx['status'] === 'pending' && $txProvider !== 'midtrans') {
    $newInv = createFreshProVipTransaction(
        $db,
        (int)$tx['user_id'],
        !empty($tx['package_id']) ? (int)$tx['package_id'] : null,
        (int)$tx['amount'],
        'Tagihan lama diperbarui otomatis ke kanal pembayaran aktif',
        'midtrans'
    );
    header('Location: payment_checkout.php?invoice=' . urlencode($newInv) . '&autopay=1');
    exit;
}

$gateways = getAvailablePaymentGateways();
$gwMeta = $gateways['midtrans'];

$gatewayCheckoutUrl = '';
$gatewayError = '';
$isMidtransSession = false;
$midtransSnapToken = null;

$remainingSeconds = getTransactionRemainingSeconds($tx, 86400);
$forceNewLink = (isset($_GET['new_link']) && $_GET['new_link'] === '1');
$autoOpenCheckout = (isset($_GET['autopay']) && $_GET['autopay'] === '1');

if ($tx['status'] === 'pending' && isMidtransConfigured()) {
    $invKey = $tx['invoice_number'];
    $midCheck = checkMidtransOrderStatus($invKey);
    if (!empty($midCheck['paid'])) {
        activateUserProFromTransaction($db, $tx, 'Lunas Otomatis (' . ($midCheck['channel'] ?: 'Pembayaran Online') . ')');
        header('Location: payment_checkout.php?invoice=' . urlencode($invKey) . '&paid=1');
        exit;
    }

    $isMidExpiredOrFailed = isMidtransTerminalFailureStatus($midCheck['status'] ?? '');
    $isLocalExpired = isTransactionLinkExpired($tx);

    if ($forceNewLink || $isMidExpiredOrFailed || $isLocalExpired) {
        $newInv = createFreshProVipTransaction(
            $db,
            (int)$tx['user_id'],
            !empty($tx['package_id']) ? (int)$tx['package_id'] : null,
            (int)$tx['amount'],
            $forceNewLink ? 'Pengguna meminta link pembayaran baru' : 'Tagihan lama kedaluwarsa, diganti otomatis',
            'midtrans'
        );
        header('Location: payment_checkout.php?invoice=' . urlencode($newInv) . '&autopay=1&refreshed=1');
        exit;
    }

    if (!empty($tx['gateway_reference'])) {
        $midtransSnapToken = $tx['gateway_reference'];
        $gatewayCheckoutUrl = $tx['gateway_checkout_url'] ?? '';
        $isMidtransSession = true;
    } else {
        $midData = createMidtransSnapTransaction($invKey, (int)$tx['amount'], [
            'id' => $tx['user_id'],
            'name' => $tx['user_name'],
            'email' => $tx['user_email']
        ]);

        if (!empty($midData['token'])) {
            $midtransSnapToken = $midData['token'];
            $gatewayCheckoutUrl = $midData['redirect_url'] ?? '';
            $isMidtransSession = true;

            $db->prepare("UPDATE transactions SET gateway_reference = ?, gateway_checkout_url = ? WHERE id = ?")
               ->execute([$midtransSnapToken, $gatewayCheckoutUrl, $tx['id']]);
            $tx['gateway_reference'] = $midtransSnapToken;
            $tx['gateway_checkout_url'] = $gatewayCheckoutUrl;
        } elseif (!empty($midData['error'])) {
            $gatewayError = $midData['error'];
        }
    }
}

// Handle verifikasi manual / batal tagihan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'cancel_invoice' && $tx['status'] === 'pending') {
        $db->prepare("UPDATE transactions SET status = 'rejected', updated_at = ? WHERE id = ?")
           ->execute([date('Y-m-d H:i:s'), $tx['id']]);
        header('Location: upgrade.php?msg=' . urlencode('Tagihan pembayaran telah dibatalkan.'));
        exit;
    }

    if ($action === 'verify_payment' && $tx['status'] === 'pending') {
        $gatewayRef = $tx['gateway_reference'] ?? null;
        $isPaidViaApi = checkGatewayPaymentPaidStatus($tx['invoice_number'], $gatewayRef, $txProvider);
        $isLiveConfigured = isMidtransConfigured();
        $isAdminInstant = (isAdmin() && !empty($_POST['admin_instant_verify']));

        if ($isAdminInstant || $isPaidViaApi || !$isLiveConfigured) {
            $refNote = $gatewayRef ?: $tx['invoice_number'];
            $notes = $isAdminInstant
                ? 'Lunas via Verifikasi Cepat Admin (Testing)'
                : 'Lunas Otomatis via Pembayaran Online (' . $refNote . ')';
            activateUserProFromTransaction($db, $tx, $notes);

            header('Location: payment_checkout.php?invoice=' . urlencode($invoice) . '&paid=1');
            exit;
        } else {
            header('Location: payment_checkout.php?invoice=' . urlencode($invoice) . '&msg=' . urlencode('Pembayaran belum terdeteksi. Jika Anda baru saja menyelesaikan transaksi, tunggu beberapa detik lalu cek kembali.'));
            exit;
        }
    }
}

$page_title = "Pembayaran #" . $tx['invoice_number'];
require_once __DIR__ . '/includes/header.php';
?>

<style>
.pay-simple-wrap {
    max-width: 560px;
    margin: 0 auto 3rem;
}
.pay-top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 1.15rem;
    font-size: 0.88rem;
}
.pay-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    background: #f0fdf4;
    color: #166534;
    border: 1px solid #bbf7d0;
    padding: 0.32rem 0.78rem;
    border-radius: 999px;
    font-size: 0.77rem;
    font-weight: 700;
}
.pulse-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #22c55e;
    display: inline-block;
    animation: pulseAnim 1.4s infinite;
}
@keyframes pulseAnim {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 7px rgba(34, 197, 94, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
}
.pay-amount-hero {
    font-size: 2.35rem;
    font-weight: 900;
    color: var(--core-navy);
    line-height: 1.1;
    margin: 0.6rem 0 0.3rem;
}
.pay-meta-line {
    font-size: 0.85rem;
    color: var(--core-text-muted);
    margin-bottom: 1.25rem;
}
.pay-chips {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.35rem;
    margin: 1rem 0;
}
.pay-chip {
    background: #f8fafc;
    border: 1px solid #dbe4ef;
    color: #334155;
    font-size: 0.72rem;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 5px;
}
.pay-steps-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: var(--radius-sm);
    padding: 0.95rem 1.1rem;
    margin-top: 1.15rem;
    text-align: left;
}
.pay-steps-box h4 {
    font-size: 0.86rem;
    font-weight: 800;
    color: var(--core-navy);
    margin: 0 0 0.45rem;
}
.pay-steps-box ol {
    margin: 0;
    padding-left: 1.15rem;
    font-size: 0.81rem;
    color: #475569;
    line-height: 1.6;
}
.pay-steps-box li {
    margin-bottom: 0.25rem;
}
.pay-secondary-links {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.65rem;
    margin-top: 1rem;
    padding-top: 0.9rem;
    border-top: 1px dashed var(--core-border);
    font-size: 0.8rem;
}
.pay-secondary-links a,
.pay-secondary-links button {
    color: var(--core-navy);
    text-decoration: none;
    font-weight: 600;
    background: none;
    border: none;
    padding: 0;
    cursor: pointer;
    font-family: inherit;
    font-size: 0.8rem;
}
.pay-secondary-links a:hover,
.pay-secondary-links button:hover {
    text-decoration: underline;
}
</style>

<div class="pay-simple-wrap">
    <div class="pay-top-bar">
        <a href="upgrade.php" style="color: var(--core-navy); text-decoration: none; font-weight: 700;">
            &larr; Kembali ke Upgrade PRO
        </a>
        <?php if ($tx['status'] === 'pending'):
            $cdHours = str_pad((string)floor($remainingSeconds / 3600), 2, '0', STR_PAD_LEFT);
            $cdMins = str_pad((string)floor(($remainingSeconds % 3600) / 60), 2, '0', STR_PAD_LEFT);
            $cdSecs = str_pad((string)($remainingSeconds % 60), 2, '0', STR_PAD_LEFT);
        ?>
            <span style="color: var(--core-text-muted); font-weight: 600;">
                Sisa waktu: <b id="paymentCountdown" style="color: var(--core-navy); font-variant-numeric: tabular-nums;"><?= $cdHours ?>:<?= $cdMins ?>:<?= $cdSecs ?></b>
            </span>
        <?php endif; ?>
    </div>

    <?php if ($tx['status'] === 'approved'): ?>
        <!-- TAMPILAN LUNAS / PRO AKTIF -->
        <div class="card card-gold-top" style="text-align: center; padding: 2.5rem 1.75rem;">
            <div style="width: 66px; height: 66px; border-radius: 50%; background: #dcfce7; color: #15803d; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                <?= ui_icon('check', 32) ?>
            </div>
            <span class="badge badge-success" style="margin-bottom: 0.65rem;">PEMBAYARAN BERHASIL</span>
            <h1 style="font-size: 1.65rem; font-weight: 800; color: var(--core-navy); margin: 0 0 0.45rem;">
                Akun Anda Kini Resmi PRO VIP
            </h1>
            <p style="color: var(--core-text-muted); font-size: 0.92rem; line-height: 1.6; margin: 0 auto 1.5rem;">
                Terima kasih <b><?= htmlspecialchars($tx['user_name']) ?></b>. Pembayaran sebesar <b>Rp <?= number_format((int)$tx['amount'], 0, ',', '.') ?></b> sudah diterima dan semua akses latihan PRO telah terbuka penuh.
            </p>

            <div style="background: #f8fafc; border: 1px solid var(--core-border); border-radius: var(--radius-sm); padding: 1rem 1.15rem; text-align: left; font-size: 0.85rem; margin-bottom: 1.5rem;">
                <div style="display: flex; justify-content: space-between; padding: 0.35rem 0; border-bottom: 1px dashed var(--core-border);">
                    <span style="color: var(--core-text-muted);">No. Invoice</span>
                    <b><?= htmlspecialchars($tx['invoice_number']) ?></b>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.35rem 0; border-bottom: 1px dashed var(--core-border);">
                    <span style="color: var(--core-text-muted);">Metode</span>
                    <b>Pembayaran Online (Otomatis)</b>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.35rem 0; border-bottom: 1px dashed var(--core-border);">
                    <span style="color: var(--core-text-muted);">Total Dibayar</span>
                    <b style="color: #15803d;">Rp <?= number_format((int)$tx['amount'], 0, ',', '.') ?></b>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.35rem 0;">
                    <span style="color: var(--core-text-muted);">Waktu Aktif</span>
                    <span><?= date('d/m/Y H:i', strtotime($tx['updated_at'] ?: $tx['created_at'])) ?> WIB</span>
                </div>
            </div>

            <div style="display: flex; justify-content: center; gap: 0.75rem; flex-wrap: wrap;">
                <a href="tryout.php" class="btn btn-gold" style="padding: 0.8rem 1.5rem;">
                    <?= ui_icon('play', 15) ?> Mulai Tryout PRO <?= ui_icon('arrow-right', 15, 'icon-arrow') ?>
                </a>
                <a href="latihan.php" class="btn btn-primary" style="padding: 0.8rem 1.25rem;">
                    <?= ui_icon('book-open', 15) ?> Buka Bank Soal
                </a>
            </div>
        </div>

    <?php elseif ($tx['status'] === 'rejected'): ?>
        <!-- TAMPILAN DIBATALKAN / KEDALUWARSA -->
        <div class="card" style="text-align: center; padding: 2.5rem 1.75rem;">
            <div style="margin-bottom: 0.75rem;"><?= ui_icon_box('clock', 'gold', 24) ?></div>
            <h2 style="font-size: 1.35rem; color: var(--core-navy); font-weight: 800; margin-bottom: 0.45rem;">Tagihan Ini Sudah Tidak Aktif</h2>
            <p style="color: var(--core-text-muted); font-size: 0.9rem; margin-bottom: 1.35rem;">
                Invoice <b>#<?= htmlspecialchars($tx['invoice_number']) ?></b> sudah dibatalkan atau melewati batas waktu. Klik tombol di bawah untuk membuat pembayaran baru.
            </p>
            <form method="POST" action="upgrade.php" style="margin: 0;">
                <input type="hidden" name="force_new" value="1">
                <?php if (!empty($tx['package_id'])): ?>
                    <input type="hidden" name="package_id" value="<?= (int)$tx['package_id'] ?>">
                <?php endif; ?>
                <button type="submit" class="btn btn-gold" style="width: 100%; justify-content: center; padding: 0.95rem 1.25rem; font-size: 1rem; font-weight: 800;">
                    <?= ui_icon('credit-card', 16) ?> Klik di Sini untuk Bayar Ulang (Rp <?= number_format((int)$tx['amount'], 0, ',', '.') ?>)
                </button>
            </form>
        </div>

    <?php else: ?>
        <?php if (!empty($_GET['refreshed'])): ?>
            <div class="gov-notice" style="border-left-color: #16a34a; background: #f0fdf4; margin-bottom: 1rem;">
                <div class="gov-notice-content">
                    <p class="ui-inline" style="margin: 0; color: #166534; font-weight: 600; font-size: 0.85rem;">
                        <?= ui_icon('check-circle', 15) ?> <span>Tagihan baru (#<?= htmlspecialchars($tx['invoice_number']) ?>) sudah siap dibayar.</span>
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['msg'])): ?>
            <div class="gov-notice" style="border-left-color: #f59e0b; background: #fffbeb; margin-bottom: 1rem;">
                <div class="gov-notice-content">
                    <p style="margin: 0; color: #92400e; font-weight: 600; font-size: 0.85rem;"><?= htmlspecialchars($_GET['msg']) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- KARTU PEMBAYARAN UTAMA (SINGLE-COLUMN SIMPEL) -->
        <div class="card card-gold-top" style="padding: 2rem 1.65rem; text-align: center;">
            <div class="pay-status-badge">
                <span class="pulse-dot"></span>
                <span>Menunggu Pembayaran &middot; Aktif Otomatis</span>
            </div>

            <div class="pay-amount-hero">Rp <?= number_format((int)$tx['amount'], 0, ',', '.') ?></div>
            <div class="pay-meta-line">
                Invoice <b>#<?= htmlspecialchars($tx['invoice_number']) ?></b> &middot; a.n. <b><?= htmlspecialchars($tx['user_name']) ?></b>
            </div>

            <?php if (!empty($midtransSnapToken) && $isMidtransSession): ?>
                <script src="<?= htmlspecialchars(getMidtransSnapJsUrl()) ?>" data-client-key="<?= htmlspecialchars(MIDTRANS_CLIENT_KEY) ?>"></script>

                <?php if ($autoOpenCheckout): ?>
                    <div class="ui-inline" style="background: #eef6fc; border: 1px solid #bfdbfe; color: #1e3a8a; border-radius: 8px; padding: 0.6rem 0.85rem; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.9rem; width: 100%; justify-content: center;">
                        <?= ui_icon('zap', 15) ?> <span>Membuka jendela pembayaran... Jika belum muncul, klik tombol di bawah.</span>
                    </div>
                <?php endif; ?>

                <button type="button" onclick="openPaymentWindow();" class="btn btn-gold" style="width: 100%; padding: 1.05rem 1.25rem; justify-content: center; font-size: 1.06rem; font-weight: 800; box-shadow: 0 4px 16px rgba(223, 154, 44, 0.35);">
                    <?= ui_icon('credit-card', 18) ?> Klik di Sini untuk Bayar (Rp <?= number_format((int)$tx['amount'], 0, ',', '.') ?>) <?= ui_icon('arrow-right', 16, 'icon-arrow') ?>
                </button>

                <?php if (!empty($gatewayCheckoutUrl)): ?>
                    <div style="margin-top: 0.65rem;">
                        <a href="<?= htmlspecialchars($gatewayCheckoutUrl) ?>" target="_blank" rel="noopener" style="font-size: 0.81rem; color: var(--core-navy); font-weight: 600; text-decoration: underline;">
                            Jendela tidak terbuka? Buka halaman pembayaran di tab baru &nearr;
                        </a>
                    </div>
                <?php endif; ?>

            <?php elseif (!empty($gatewayCheckoutUrl)): ?>
                <a href="<?= htmlspecialchars($gatewayCheckoutUrl) ?>" target="_blank" rel="noopener" class="btn btn-gold" style="width: 100%; padding: 1.05rem; justify-content: center; font-size: 1.06rem; font-weight: 800; text-decoration: none; display: flex;">
                    <?= ui_icon('credit-card', 18) ?> Klik di Sini untuk Bayar (Rp <?= number_format((int)$tx['amount'], 0, ',', '.') ?>) <?= ui_icon('arrow-right', 16, 'icon-arrow') ?>
                </a>

            <?php else: ?>
                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: var(--radius-sm); padding: 0.95rem; font-size: 0.84rem; color: #92400e; margin-bottom: 0.85rem;">
                    Halaman pembayaran sedang disiapkan. Silakan klik tombol di bawah untuk memuat ulang tagihan.
                    <?php if (!empty($gatewayError) && isAdmin()): ?>
                        <div style="margin-top: 0.45rem; font-size: 0.76rem; color: #991b1b;">
                            <b>Info Admin:</b> <?= htmlspecialchars($gatewayError) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <a href="payment_checkout.php?invoice=<?= urlencode($tx['invoice_number']) ?>&amp;new_link=1" class="btn btn-gold" style="width: 100%; justify-content: center;">
                    <?= ui_icon('refresh', 15) ?> Klik di Sini untuk Muat Ulang Pembayaran
                </a>
            <?php endif; ?>

            <div class="pay-chips">
                <span class="pay-chip">QRIS</span>
                <span class="pay-chip">GoPay</span>
                <span class="pay-chip">VA Mandiri</span>
                <span class="pay-chip">BRI</span>
                <span class="pay-chip">BNI</span>
                <span class="pay-chip">BSI</span>
                <span class="pay-chip">CIMB Niaga</span>
                <span class="pay-chip">Permata</span>
            </div>

            <div class="pay-steps-box">
                <h4>Cara Bayar Singkat:</h4>
                <ol>
                    <?php foreach ($gwMeta['instructions'] as $step): ?>
                        <li><?= $step ?></li>
                    <?php endforeach; ?>
                </ol>
            </div>

            <form method="POST" id="verifyPaymentForm" onsubmit="return handlePaymentVerification(event);" style="margin-top: 1.1rem;">
                <input type="hidden" name="action" value="verify_payment">

                <div id="paymentCheckingBox" style="display: none; background: #eef6fc; border: 1px solid #bfd7ec; border-radius: var(--radius-sm); padding: 0.75rem; margin-bottom: 0.85rem; font-size: 0.83rem; font-weight: 700; color: var(--core-navy);">
                    <span id="paymentCheckingText">Mengecek status pembayaran #<?= htmlspecialchars($tx['invoice_number']) ?>...</span>
                </div>

                <button type="submit" id="btnVerifyNow" class="btn btn-outline-navy" style="width: 100%; justify-content: center; padding: 0.78rem; font-size: 0.9rem;">
                    <?= ui_icon('refresh', 15) ?> Saya Sudah Bayar — Cek Status Sekarang
                </button>

                <?php if (isAdmin()): ?>
                    <div style="margin-top: 0.55rem;">
                        <button type="submit" name="admin_instant_verify" value="1" class="btn btn-secondary btn-sm" style="width: 100%; font-size: 0.76rem; padding: 6px 10px;">
                            <?= ui_icon('zap', 13) ?> [Mode Admin] Simulasikan Lunas Langsung
                        </button>
                    </div>
                <?php endif; ?>
            </form>

            <?php
            $waText = "Halo Admin SIAPTES.ID, saya butuh bantuan pembayaran PRO VIP:\n\n"
                    . "• Invoice: #" . $tx['invoice_number'] . "\n"
                    . "• Nama: " . $tx['user_name'] . "\n"
                    . "• Email: " . $tx['user_email'] . "\n"
                    . "• Nominal: Rp " . number_format((int)$tx['amount'], 0, ',', '.') . "\n\n"
                    . "Mohon bantuannya. Terima kasih.";
            $waUrl = "https://api.whatsapp.com/send?phone=" . ADMIN_WHATSAPP_NUMBER . "&text=" . urlencode($waText);
            ?>
            <div class="pay-secondary-links">
                <a href="payment_checkout.php?invoice=<?= urlencode($tx['invoice_number']) ?>&amp;new_link=1">Buat Tagihan Baru</a>
                <span style="color: #cbd5e1;">&bull;</span>
                <a href="<?= $waUrl ?>" target="_blank" rel="noopener">Bantuan WhatsApp</a>
                <span style="color: #cbd5e1;">&bull;</span>
                <form method="POST" style="margin: 0; display: inline;">
                    <input type="hidden" name="action" value="cancel_invoice">
                    <button type="submit" onclick="return confirm('Batalkan tagihan pembayaran ini?');" style="color: #64748b;">
                        Batalkan Tagihan
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
const TX_INVOICE = <?= json_encode($tx['invoice_number']) ?>;

function openPaymentWindow() {
    <?php if (!empty($midtransSnapToken) && $isMidtransSession): ?>
    const snapToken = <?= json_encode($midtransSnapToken) ?>;
    const fallbackRedirectUrl = <?= json_encode($gatewayCheckoutUrl) ?>;
    if (window.snap && typeof window.snap.pay === 'function') {
        window.snap.pay(snapToken, {
            onSuccess: function() {
                fetch('check_payment_status.php?invoice=' + encodeURIComponent(TX_INVOICE), { credentials: 'same-origin' })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data && data.status === 'approved') {
                            window.location.href = 'payment_checkout.php?invoice=' + encodeURIComponent(TX_INVOICE) + '&paid=1';
                        } else {
                            window.location.reload();
                        }
                    })
                    .catch(function() { window.location.reload(); });
            },
            onPending: function() {},
            onError: function() {
                alert('Terjadi kendala saat memproses pembayaran. Silakan coba lagi.');
            },
            onClose: function() {}
        });
    } else if (fallbackRedirectUrl) {
        window.open(fallbackRedirectUrl, '_blank', 'noopener');
    } else {
        alert('Jendela pembayaran belum siap. Silakan muat ulang halaman.');
    }
    <?php endif; ?>
}

(function() {
    const el = document.getElementById('paymentCountdown');
    if (!el) return;
    let remaining = <?= (int)$remainingSeconds ?>;
    setInterval(function() {
        if (remaining <= 0) {
            el.textContent = '00:00:00';
            return;
        }
        remaining--;
        const h = String(Math.floor(remaining / 3600)).padStart(2, '0');
        const m = String(Math.floor((remaining % 3600) / 60)).padStart(2, '0');
        const s = String(remaining % 60).padStart(2, '0');
        el.textContent = h + ':' + m + ':' + s;
    }, 1000);
})();

<?php if ($tx['status'] === 'pending' && $autoOpenCheckout && $isMidtransSession): ?>
window.addEventListener('load', function() {
    setTimeout(openPaymentWindow, 400);
});
<?php endif; ?>

<?php if ($tx['status'] === 'pending'): ?>
(function() {
    setInterval(function() {
        fetch('check_payment_status.php?invoice=' + encodeURIComponent(TX_INVOICE), { credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data && data.status === 'approved') {
                    window.location.href = 'payment_checkout.php?invoice=' + encodeURIComponent(TX_INVOICE) + '&paid=1';
                } else if (data && data.status === 'expired') {
                    window.location.href = 'payment_checkout.php?invoice=' + encodeURIComponent(TX_INVOICE) + '&new_link=1';
                }
            })
            .catch(function() {});
    }, 3000);
})();
<?php endif; ?>

let isSubmittingVerification = false;
function handlePaymentVerification(e) {
    if (isSubmittingVerification) return true;
    const form = document.getElementById('verifyPaymentForm');

    if (e.submitter && e.submitter.name === 'admin_instant_verify') {
        isSubmittingVerification = true;
        return true;
    }

    e.preventDefault();
    const box = document.getElementById('paymentCheckingBox');
    const txt = document.getElementById('paymentCheckingText');
    const btn = document.getElementById('btnVerifyNow');

    box.style.display = 'block';
    txt.innerText = 'Sedang mengecek status pembayaran Anda...';
    btn.disabled = true;
    btn.style.opacity = '0.65';
    btn.innerText = 'Mengecek Status...';

    setTimeout(function() {
        isSubmittingVerification = true;
        form.submit();
    }, 450);

    return false;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
