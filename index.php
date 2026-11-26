<?php
require_once "config.php"; require_admin();
$products = $conn->query("SELECT COUNT(*) c FROM products WHERE is_active=1")->fetch_assoc()['c'];
$categories = $conn->query("SELECT COUNT(*) c FROM categories")->fetch_assoc()['c'];
$customers = $conn->query("SELECT COUNT(*) c FROM customers")->fetch_assoc()['c'];
$invoices = $conn->query("SELECT COUNT(*) c FROM invoices")->fetch_assoc()['c'];
$sales = $conn->query("SELECT COALESCE(SUM(grand_total),0) s FROM invoices WHERE DATE(invoice_date)=CURDATE()")->fetch_assoc()['s'];
$today = new DateTimeImmutable('today');
$graphPeriods = [
    'Daily Sales · Last 7 Days' => [],
    'Weekly Sales · Last 8 Weeks' => [],
    'Monthly Sales · Last 12 Months' => [],
    'Yearly Sales · Last 5 Years' => [],
];
for ($i = 6; $i >= 0; $i--) { $date = $today->modify("-$i days"); $graphPeriods['Daily Sales · Last 7 Days'][$date->format('Y-m-d')] = ['label' => $date->format('D'), 'value' => 0.0]; }
$thisMonday = $today->modify('monday this week');
for ($i = 7; $i >= 0; $i--) { $date = $thisMonday->modify("-$i weeks"); $graphPeriods['Weekly Sales · Last 8 Weeks'][$date->format('o-W')] = ['label' => $date->format('d M'), 'value' => 0.0]; }
$thisMonth = $today->modify('first day of this month');
for ($i = 11; $i >= 0; $i--) { $date = $thisMonth->modify("-$i months"); $graphPeriods['Monthly Sales · Last 12 Months'][$date->format('Y-m')] = ['label' => $date->format('M y'), 'value' => 0.0]; }
for ($year = (int)$today->format('Y') - 4; $year <= (int)$today->format('Y'); $year++) { $graphPeriods['Yearly Sales · Last 5 Years'][(string)$year] = ['label' => (string)$year, 'value' => 0.0]; }
$graphStart = $today->modify('first day of january')->modify('-4 years')->format('Y-m-d 00:00:00');
$salesRows = $conn->prepare('SELECT DATE(invoice_date) sale_day, SUM(grand_total) total FROM invoices WHERE invoice_date>=? GROUP BY DATE(invoice_date)');
$salesRows->bind_param('s', $graphStart);
$salesRows->execute();
$salesResult = $salesRows->get_result();
while ($sale = $salesResult->fetch_assoc()) {
    $date = new DateTimeImmutable($sale['sale_day']);
    $amount = (float)$sale['total'];
    foreach (['Daily Sales · Last 7 Days' => $date->format('Y-m-d'), 'Weekly Sales · Last 8 Weeks' => $date->format('o-W'), 'Monthly Sales · Last 12 Months' => $date->format('Y-m'), 'Yearly Sales · Last 5 Years' => $date->format('Y')] as $title => $key) {
        if (isset($graphPeriods[$title][$key])) $graphPeriods[$title][$key]['value'] += $amount;
    }
}
$graphMax = [];
foreach ($graphPeriods as $title => $points) $graphMax[$title] = max(1.0, ...array_column($points, 'value'));
$lowStockCount = $conn->query("SELECT COUNT(*) c FROM products WHERE stock <= 10 AND is_active=1")->fetch_assoc()['c'];
$lowStock = $conn->query("SELECT p.product_id,p.product_name,p.stock,p.total_stock,p.price,c.category_name FROM products p JOIN categories c ON c.category_id=p.category_id WHERE p.stock <= 10 AND p.is_active=1 ORDER BY p.stock ASC,p.product_name LIMIT 8");
$recent = $conn->query("SELECT i.invoice_id,i.invoice_no,i.invoice_date,i.grand_total,COALESCE(c.customer_name,'Walk-in Customer') customer_name FROM invoices i LEFT JOIN customers c ON c.customer_id=i.customer_id ORDER BY i.invoice_id DESC LIMIT 5");
include "header.php";
?>
<h1>Dashboard</h1><p class="muted">Supermarket overview at a glance.</p>
<div class="stats">
  <div class="stat"><span>Total Products</span><strong><?= $products ?></strong></div>
  <div class="stat"><span>Categories</span><strong><?= $categories ?></strong></div>
  <div class="stat"><span>Customers</span><strong><?= $customers ?></strong></div>
  <div class="stat"><span>Total Invoices</span><strong><?= $invoices ?></strong></div>
  <div class="stat highlight"><span>Today's Sales</span><strong><?= money($sales) ?></strong></div>
  <div class="stat <?= $lowStockCount ? 'stock-warning' : '' ?>"><span>Low Stock (10 or fewer)</span><strong><?= $lowStockCount ?></strong></div>
</div>
<div class="sales-graphs">
<?php foreach ($graphPeriods as $title => $points): ?>
 <section class="panel sales-graph-panel"><div class="panel-head"><h2><?=e($title)?></h2><span class="muted">Total by period</span></div>
  <div class="simple-chart" role="img" aria-label="<?=e($title)?> bar chart">
  <?php foreach ($points as $point): $height = $point['value'] > 0 ? max(2, round($point['value'] / $graphMax[$title] * 100)) : 0; ?>
   <div class="chart-col" title="<?=e($point['label'])?>: <?=e(money($point['value']))?>"><span class="chart-value"><?=$point['value'] > 0 ? e(money($point['value'])) : '—'?></span><div class="chart-track"><div class="chart-bar" style="height:<?=$height?>%"></div></div><span class="chart-label"><?=e($point['label'])?></span></div>
  <?php endforeach; ?>
  </div>
 </section>
<?php endforeach; ?>
</div>
<div class="panel">
 <div class="panel-head"><h2>Stock Reorder Alerts</h2><a href="products.php?q=" class="btn secondary">Manage Inventory</a></div>
 <div class="table-wrap"><table><tr><th>Product</th><th>Category</th><th>Price</th><th>On Hand / Total</th><th>Action</th></tr>
 <?php if ($lowStock && $lowStock->num_rows): while ($p = $lowStock->fetch_assoc()): ?>
 <tr><td><?=e($p['product_name'])?></td><td><?=e($p['category_name'])?></td><td><?=money($p['price'])?></td><td><span class="badge stock-low"><?=$p['stock']?> / <?=$p['total_stock']?></span></td><td><a href="products.php?edit=<?=$p['product_id']?>">Restock / Edit</a></td></tr>
 <?php endwhile; else: ?><tr><td colspan="5" class="empty">All products have more than 10 units in stock.</td></tr><?php endif; ?>
 </table></div>
</div>
<div class="panel">
 <div class="panel-head"><h2>Recent Invoices</h2><a class="btn" href="invoice_create.php">+ New Bill</a></div>
 <div class="table-wrap"><table><tr><th>Invoice No.</th><th>Date</th><th>Customer</th><th>Total</th><th>Action</th></tr>
 <?php if($recent && $recent->num_rows): while($r=$recent->fetch_assoc()): ?>
 <tr><td><?=e($r['invoice_no'])?></td><td><?=e($r['invoice_date'])?></td><td><?=e($r['customer_name'])?></td><td><?=money($r['grand_total'])?></td><td><a href="invoice_view.php?id=<?=$r['invoice_id']?>">View</a></td></tr>
 <?php endwhile; else: ?><tr><td colspan="5" class="empty">No invoices yet. Create your first bill.</td></tr><?php endif; ?>
 </table></div>
</div>
<?php include "footer.php"; ?>
