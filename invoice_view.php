<?php
require_once 'config.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), $_POST['csrf_token'] ?? '')) {
        $error = 'This payment update expired. Refresh the page and try again.';
    } else {
        $st = $conn->prepare("UPDATE invoices SET payment_status='paid',paid_at=NOW() WHERE invoice_id=? AND payment_status='unpaid' AND payment_method='UPI'");
        $st->bind_param('i', $id);
        $st->execute();
        if ($st->affected_rows) { header('Location: invoice_view.php?id=' . $id . '&paid=1'); exit; }
        $error = 'Payment status could not be updated. It may already be marked paid.';
    }
}
$s = $conn->prepare("SELECT i.*,COALESCE(c.customer_name,'Walk-in') customer_name,c.phone,c.address FROM invoices i LEFT JOIN customers c ON c.customer_id=i.customer_id WHERE invoice_id=?");
$s->bind_param('i', $id); $s->execute(); $inv = $s->get_result()->fetch_assoc();
if (!$inv) { http_response_code(404); exit('Invoice not found.'); }
$s = $conn->prepare('SELECT ii.*,p.product_name FROM invoice_items ii JOIN products p ON p.product_id=ii.product_id WHERE invoice_id=?');
$s->bind_param('i', $id); $s->execute(); $items = $s->get_result();
$upiLink = '';
if ($merchant_upi_id !== '' && $inv['payment_status'] !== 'paid') {
    $upiLink = 'upi://pay?' . http_build_query(['pa' => $merchant_upi_id, 'pn' => 'SuperMart', 'am' => number_format((float)$inv['grand_total'], 2, '.', ''), 'cu' => 'INR', 'tn' => 'Invoice ' . $inv['invoice_no']], '', '&', PHP_QUERY_RFC3986);
}
include 'header.php';
?>
<div class="toolbar no-print"><h1>Invoice Detail</h1><button onclick="window.print()">Print</button></div>
<?php if ($error): ?><div class="alert no-print"><?=e($error)?></div><?php endif; ?>
<?php if (isset($_GET['paid'])): ?><div class="payment-success no-print">Payment marked as received.</div><?php endif; ?>
<div class="panel invoice-paper">
    <h2>SuperMart · Invoice <?=e($inv['invoice_no'])?></h2>
    <p>Date: <?=e($inv['invoice_date'])?> | Customer: <?=e($inv['customer_name'])?></p>
    <table><tr><th>Product</th><th>Qty</th><th>Price</th><th>Line Total</th></tr><?php while ($r = $items->fetch_assoc()): ?><tr><td><?=e($r['product_name'])?></td><td><?=$r['quantity']?></td><td><?=money($r['unit_price'])?></td><td><?=money($r['line_total'])?></td></tr><?php endwhile; ?></table>
    <div class="invoice-total"><div>Subtotal <strong><?=money($inv['subtotal'])?></strong></div><?php if((float)$inv['discount']>0):?><div>Discount<?= $inv['coupon_code']?' ('.e($inv['coupon_code']).')':'' ?> <strong>-<?=money($inv['discount'])?></strong></div><?php endif;?><div>Tax <strong><?=money($inv['tax'])?></strong></div><div class="grand">Grand Total <strong><?=money($inv['grand_total'])?></strong></div><?php if((int)$inv['points_earned']>0):?><div>Reward points earned <strong><?=$inv['points_earned']?></strong></div><?php endif;?></div>
</div>
<div class="panel no-print payment-panel">
    <div class="panel-head"><h2>Payment</h2><span class="badge payment-<?=e($inv['payment_status'])?>"><?=e(ucfirst($inv['payment_status']))?></span></div>
    <?php if ($inv['payment_status'] === 'paid'): ?>
        <p>Paid via <?=e($inv['payment_method'] ?: 'Other')?><?= $inv['paid_at'] ? ' on ' . e($inv['paid_at']) : '' ?>.</p>
    <?php elseif ($upiLink): ?>
        <p>Scan this QR with a UPI app or open the payment app on this device. Confirm the payment in your merchant app before marking it received.</p>
        <div id="payment-qr" class="payment-qr" data-upi-link="<?=e($upiLink)?>"></div>
        <p><a class="btn secondary" href="<?=e($upiLink)?>">Open UPI payment app</a></p>
        <form method="post" onsubmit="return confirm('Have you verified that this payment reached your account?')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><button type="submit">Mark UPI Payment as Received</button></form>
    <?php else: ?>
        <p>To enable the UPI QR, set <code>$merchant_upi_id</code> in config.php to your verified store UPI ID.</p>
    <?php endif; ?>
</div>
<?php if ($upiLink): ?><script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" integrity="sha512-CNgIRecGo7nphbeZ04Sc13ka07paqdeTu0WR1IM4kNcpmBAUSHSQX0FslNhTDadL4O5SAGapGt4FodqL8My0mA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script><script src="payment-qr.js"></script><?php endif; ?>
<?php include 'footer.php'; ?>
