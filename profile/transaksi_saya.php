<?php
require_once '../includes/auth_check.php';
require_role(['pembeli']);
require_once '../config/database.php';
require_once '../includes/laporan_helper.php';

$buyer_id = (int)$_SESSION['user_id'];
$flash = ''; $flashOk = true;

// Kirim review: hanya pembeli dari transaksi itu, status completed, dan baru sekali.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $trx_id = (int)($_POST['transaction_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim((string)($_POST['comment'] ?? ''));
    $comment = function_exists('mb_substr') ? mb_substr($comment, 0, 1000) : substr($comment, 0, 1000);

    $stmt = $conn->prepare("SELECT t.id, v.seller_id FROM transactions t JOIN vehicles v ON v.id = t.vehicle_id
        WHERE t.id = ? AND t.buyer_id = ? AND t.status = 'completed'");
    $stmt->bind_param('ii', $trx_id, $buyer_id); $stmt->execute();
    $trx = $stmt->get_result()->fetch_assoc();

    if (!$trx) { $flash = 'Transaksi tidak ditemukan atau belum selesai.'; $flashOk = false; }
    elseif ($rating < 1 || $rating > 5) { $flash = 'Pilih rating 1 sampai 5.'; $flashOk = false; }
    else {
        $c = $comment === '' ? null : $comment;
        $ins = $conn->prepare("INSERT IGNORE INTO reviews (transaction_id, buyer_id, sales_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $sid = (int)$trx['seller_id'];
        $ins->bind_param('iiiis', $trx_id, $buyer_id, $sid, $rating, $c);
        $ins->execute();
        if ($ins->affected_rows > 0) { $flash = 'Terima kasih, review Anda tersimpan.'; }
        else { $flash = 'Transaksi ini sudah pernah Anda review.'; $flashOk = false; }
    }
}

require_once '../includes/header.php';

$stmt = $conn->prepare("SELECT t.id, t.amount, t.status, t.transaction_date, b.name AS brand, v.model,
        s.name AS sales_name, r.rating, r.comment
    FROM transactions t
    JOIN vehicles v ON v.id = t.vehicle_id
    JOIN brands b ON b.id = v.brand_id
    JOIN users s ON s.id = v.seller_id
    LEFT JOIN reviews r ON r.transaction_id = t.id
    WHERE t.buyer_id = ? ORDER BY t.transaction_date DESC");
$stmt->bind_param('i', $buyer_id); $stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$labels = ['pending' => ['Menunggu', 'bg-amber-100 text-amber-700'], 'paid' => ['Dibayar', 'bg-primary/10 text-primary'],
           'completed' => ['Selesai', 'bg-tertiary/10 text-tertiary'], 'cancelled' => ['Dibatalkan', 'bg-gray-100 text-gray-700']];
?>
<div class="max-w-4xl mx-auto px-4 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-3xl font-extrabold">Transaksi Saya</h1>
        <p class="text-on-surface-variant mt-1">Riwayat pembelian Anda. Setelah transaksi selesai, Anda dapat menilai pelayanan sales.</p>
    </div>
    <?php if ($flash): ?>
    <div class="p-4 rounded-xl text-sm font-semibold <?php echo $flashOk ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>"><?php echo oh($flash); ?></div>
    <?php endif; ?>

    <?php if (!$rows): ?>
        <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-on-surface-variant">Belum ada transaksi.</div>
    <?php endif; ?>

    <?php foreach ($rows as $r): [$lbl, $cls] = $labels[$r['status']] ?? [ucfirst($r['status']), 'bg-gray-100 text-gray-700']; ?>
    <article class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold"><?php echo oh(nama_unit($r['brand'], $r['model'])); ?></h2>
                <p class="text-sm text-on-surface-variant">Sales: <?php echo oh($r['sales_name']); ?> &middot; <?php echo oh(laporan_tgl($r['transaction_date'])); ?></p>
            </div>
            <div class="text-right"><div class="font-extrabold"><?php echo oh(rp_full($r['amount'])); ?></div>
                <span class="inline-block mt-1 px-3 py-1 rounded-full text-xs font-bold <?php echo $cls; ?>"><?php echo oh($lbl); ?></span></div>
        </div>

        <?php if ($r['status'] === 'completed'): ?>
            <div class="mt-4 pt-4 border-t border-gray-100">
            <?php if ($r['rating'] !== null): ?>
                <div class="flex items-center gap-2 text-sm"><span class="font-semibold">Review Anda:</span>
                    <span class="text-amber-500 tracking-wider"><?php echo str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']); ?></span></div>
                <?php if ($r['comment']): ?><p class="text-sm text-on-surface-variant mt-1"><?php echo oh($r['comment']); ?></p><?php endif; ?>
            <?php else: ?>
                <form method="post" class="space-y-3">
                    <input type="hidden" name="transaction_id" value="<?php echo (int)$r['id']; ?>">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-sm font-semibold">Nilai pelayanan sales:</span>
                        <select name="rating" required class="p-2 rounded-lg bg-surface-container-low text-sm font-semibold">
                            <option value="">Pilih rating</option>
                            <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?php echo $i; ?>"><?php echo str_repeat('★', $i); ?> (<?php echo $i; ?>)</option><?php endfor; ?>
                        </select>
                    </div>
                    <textarea name="comment" rows="2" maxlength="1000" placeholder="Ceritakan pengalaman Anda (opsional)" class="w-full p-3 rounded-lg bg-surface-container-low text-sm"></textarea>
                    <button type="submit" name="submit_review" value="1" class="px-5 py-2.5 bg-primary text-white font-bold rounded-lg hover:bg-primary-container transition-colors">Kirim Review</button>
                </form>
            <?php endif; ?>
            </div>
        <?php endif; ?>
    </article>
    <?php endforeach; ?>
</div>
<?php require_once '../includes/footer.php'; ?>
