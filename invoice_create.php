<?php
require_once 'config.php';
require_admin();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer = (int)($_POST['customer_id'] ?? 0);
    $taxRate = (float)($_POST['tax_rate'] ?? 0);
    $paymentMethod = $_POST['payment_method'] ?? 'Cash';
    $couponCode = strtoupper(trim($_POST['coupon_code'] ?? ''));
    $requestedPoints = (int)($_POST['points_redeemed'] ?? 0);
    $productIds = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    if (!in_array($paymentMethod, ['Cash', 'Card', 'UPI'], true) || !is_array($productIds) || !is_array($quantities) || $taxRate < 0 || $taxRate > 100 || $requestedPoints < 0) {
        $error = 'Enter valid invoice details.';
    }

    // Combine repeated products before checking stock, so duplicate rows cannot oversell inventory.
    $requested = [];
    foreach ($productIds as $i => $rawId) {
        $id = filter_var($rawId, FILTER_VALIDATE_INT);
        $qty = filter_var($quantities[$i] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $qty === false || $id < 1 || $qty < 1) {
            if ($rawId !== '' && $rawId !== null) $error = 'Choose a product and enter a valid quantity for every row.';
            continue;
        }
        $requested[$id] = ($requested[$id] ?? 0) + $qty;
    }
    if (!$requested && !$error) $error = 'Add at least one product with a valid quantity.';

    if (!$error) {
        $conn->begin_transaction();
        try {
            $lookup = $conn->prepare('SELECT product_id, product_name, price, cost_price, stock FROM products WHERE product_id=? AND is_active=1 FOR UPDATE');
            $items = [];
            $subtotal = 0.0;
            foreach ($requested as $id => $qty) {
                $lookup->bind_param('i', $id);
                $lookup->execute();
                $product = $lookup->get_result()->fetch_assoc();
                if (!$product) throw new RuntimeException('A selected product no longer exists.');
                if ($qty > (int)$product['stock']) throw new RuntimeException('Insufficient stock for ' . $product['product_name'] . '. Available: ' . $product['stock']);
                $price = (float)$product['price'];
                $line = round($qty * $price, 2);
                $subtotal += $line;
                $items[] = ['id' => $id, 'qty' => $qty, 'price' => $price, 'cost' => (float)$product['cost_price'], 'line' => $line];
            }

            $customerRow = null; $discount = 0.0; $redeemed = 0; $coupon = null;
            if ($customer) {
                $customerLookup=$conn->prepare('SELECT loyalty_points,discount_percent,lifetime_spend FROM customers WHERE customer_id=? FOR UPDATE');
                $customerLookup->bind_param('i',$customer);$customerLookup->execute();$customerRow=$customerLookup->get_result()->fetch_assoc();
                if(!$customerRow) throw new RuntimeException('Selected customer does not exist.');
                $discount=round($subtotal*(float)$customerRow['discount_percent']/100,2);
            } elseif($requestedPoints>0) throw new RuntimeException('Select a customer to redeem loyalty points.');
            if($couponCode!==''){
                $couponLookup=$conn->prepare('SELECT * FROM coupons WHERE code=? AND is_active=1 FOR UPDATE');$couponLookup->bind_param('s',$couponCode);$couponLookup->execute();$coupon=$couponLookup->get_result()->fetch_assoc();
                if(!$coupon||($coupon['expires_at']&&$coupon['expires_at']<date('Y-m-d'))||($coupon['max_uses']&&$coupon['used_count'] >= $coupon['max_uses'])||$subtotal<(float)($coupon['min_order']??0))throw new RuntimeException('Coupon is invalid, expired, used up or below its minimum order.');
                $couponDiscount=$coupon['discount_type']==='percent'?$subtotal*(float)$coupon['discount_value']/100:(float)$coupon['discount_value'];
                $discount+=round(min($couponDiscount,max(0,$subtotal-$discount)),2);
            }
            $remaining=max(0,$subtotal-$discount);
            if($requestedPoints>0){
                if(!$customerRow||$requestedPoints>(int)$customerRow['loyalty_points'])throw new RuntimeException('Customer does not have enough loyalty points.');
                $redeemed=min($requestedPoints,(int)floor($remaining*10));$discount+=round($redeemed/10,2);
            }
            $taxable=max(0,$subtotal-$discount);
            $tax=round($taxable*$taxRate/100,2);
            $total=$taxable+$tax;
            $earned=$customerRow?(int)floor($total/100):0;
            $invoiceNo = 'INV-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $paymentStatus = $paymentMethod === 'UPI' ? 'unpaid' : 'paid';
            $paidAt = $paymentStatus === 'paid' ? date('Y-m-d H:i:s') : null;
            $insert = $conn->prepare('INSERT INTO invoices(invoice_no,payment_status,payment_method,paid_at,customer_id,subtotal,discount,points_redeemed,points_earned,coupon_code,tax,grand_total) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
            $cust = $customer ?: null;
            $couponValue=$coupon?$couponCode:null;
            $insert->bind_param('ssssiddiisdd', $invoiceNo, $paymentStatus, $paymentMethod, $paidAt, $cust, $subtotal, $discount, $redeemed, $earned, $couponValue, $tax, $total);
            $insert->execute();
            $invoiceId = $conn->insert_id;
            $lineInsert = $conn->prepare('INSERT INTO invoice_items(invoice_id,product_id,quantity,unit_price,unit_cost,line_total) VALUES(?,?,?,?,?,?)');
            $stockUpdate = $conn->prepare('UPDATE products SET stock=stock-? WHERE product_id=? AND stock>=?');
            foreach ($items as $item) {
                $lineInsert->bind_param('iiiidd', $invoiceId, $item['id'], $item['qty'], $item['price'], $item['cost'], $item['line']);
                $lineInsert->execute();
                $stockUpdate->bind_param('iii', $item['qty'], $item['id'], $item['qty']);
                $stockUpdate->execute();
                if ($stockUpdate->affected_rows !== 1) throw new RuntimeException('Stock changed while this bill was being created. Please try again.');
            }
            if($customerRow){$newSpend=(float)$customerRow['lifetime_spend']+$total;$level=$newSpend>=50000?'Gold':($newSpend>=10000?'Silver':'Standard');$customerUpdate=$conn->prepare('UPDATE customers SET loyalty_points=loyalty_points-?+?,lifetime_spend=?,membership_level=? WHERE customer_id=?');$customerUpdate->bind_param('iidsi',$redeemed,$earned,$newSpend,$level,$customer);$customerUpdate->execute();}
            if($coupon){$couponUpdate=$conn->prepare('UPDATE coupons SET used_count=used_count+1 WHERE coupon_id=?');$couponUpdate->bind_param('i',$coupon['coupon_id']);$couponUpdate->execute();}
            $conn->commit();
            header('Location: invoice_view.php?id=' . $invoiceId);
            exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Invoice could not be created. Please review the details and try again.';
        }
    }
}

$customers = $conn->query('SELECT customer_id,customer_name,phone,loyalty_points,membership_level,discount_percent FROM customers ORDER BY customer_name');
$products = $conn->query('SELECT product_id,product_name,price,cost_price,stock FROM products WHERE stock>0 AND is_active=1 ORDER BY product_name');
$productData = [];
while ($p = $products->fetch_assoc()) $productData[] = $p;
include 'header.php';
?>
<h1>Create Invoice</h1><p class="muted">Build a bill, check totals, and update stock safely.</p>
<?php if ($error): ?><div class="alert"><?=e($error)?></div><?php endif; ?>
<form method="post" class="panel" id="invoice-form">
    <div class="form-grid">
        <div><label>Customer</label><select id="customer_id" name="customer_id"><option value="0">Walk-in Customer</option><?php while ($c = $customers->fetch_assoc()): ?><option value="<?=$c['customer_id']?>" data-points="<?=$c['loyalty_points']?>" data-level="<?=e($c['membership_level'])?>" data-discount="<?=$c['discount_percent']?>"><?=e($c['customer_name'])?> · <?=e($c['membership_level'])?> · <?=$c['loyalty_points']?> pts</option><?php endwhile; ?></select></div>
        <div><label>Tax / GST (%)</label><input id="tax_rate" name="tax_rate" type="number" min="0" max="100" step="0.01" value="<?=e($_POST['tax_rate'] ?? '0')?>"></div>
        <div><label>Payment Method</label><select name="payment_method"><option value="Cash" <?=($_POST['payment_method']??'Cash')==='Cash'?'selected':''?>>Cash · Paid at checkout</option><option value="Card" <?=($_POST['payment_method']??'')==='Card'?'selected':''?>>Card · Paid at checkout</option><option value="UPI" <?=($_POST['payment_method']??'')==='UPI'?'selected':''?>>UPI QR · Verify payment after</option></select></div>
        <div><label>Coupon Code</label><input name="coupon_code" placeholder="Optional promotion code" value="<?=e($_POST['coupon_code']??'')?>"></div>
        <div><label>Redeem Loyalty Points (10 pts = ₹1)</label><input id="points_redeemed" name="points_redeemed" type="number" min="0" step="10" value="<?=e($_POST['points_redeemed']??'0')?>"></div>
    </div>
    <h2 style="margin:24px 0 12px">Invoice Items</h2>
    <div id="items"><div class="item-row">
        <select class="product-select wide" name="product_id[]" required><option value="">Select product</option><?php foreach ($productData as $p): ?><option value="<?=$p['product_id']?>" data-price="<?=$p['price']?>" data-stock="<?=$p['stock']?>"><?=e($p['product_name'])?> · <?=money($p['price'])?> · Stock <?=$p['stock']?></option><?php endforeach; ?></select>
        <input class="qty" name="quantity[]" type="number" min="1" value="1" required placeholder="Qty"><input class="price" readonly placeholder="Price"><input class="line-total" readonly placeholder="Line total"><button type="button" class="btn danger small remove-row" aria-label="Remove item">×</button>
    </div></div>
    <div class="form-actions no-print"><button type="button" class="btn secondary" id="add-item">+ Add Product</button></div>
    <div class="invoice-total"><div><span>Subtotal</span><strong id="subtotal">₹0.00</strong></div><div><span>Estimated Discount</span><strong id="discount_amount">₹0.00</strong></div><div><span>Tax</span><strong id="tax_amount">₹0.00</strong></div><div class="grand"><span>Grand Total</span><strong id="grand_total">₹0.00</strong></div></div>
    <div class="form-actions"><button type="submit">Generate Invoice</button><a href="invoices.php" class="btn secondary">Cancel</a></div>
</form>
<template id="invoice-row-template"><div class="item-row"><select class="product-select wide" name="product_id[]" required><option value="">Select product</option><?php foreach ($productData as $p): ?><option value="<?=$p['product_id']?>" data-price="<?=$p['price']?>" data-stock="<?=$p['stock']?>"><?=e($p['product_name'])?> · <?=money($p['price'])?> · Stock <?=$p['stock']?></option><?php endforeach; ?></select><input class="qty" name="quantity[]" type="number" min="1" value="1" required placeholder="Qty"><input class="price" readonly placeholder="Price"><input class="line-total" readonly placeholder="Line total"><button type="button" class="btn danger small remove-row" aria-label="Remove item">×</button></div></template>
<script src="invoice.js"></script>
<?php include 'footer.php'; ?>
