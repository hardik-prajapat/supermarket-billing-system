<?php
require_once "config.php"; require_admin();
$from=$_GET['from']??date('Y-m-01'); $to=$_GET['to']??date('Y-m-d');
$validDate = static function ($date) { $parsed = DateTime::createFromFormat('!Y-m-d', $date); return $parsed && $parsed->format('Y-m-d') === $date; };
if (!$validDate($from) || !$validDate($to) || $from > $to) { http_response_code(400); exit('Choose a valid date range.'); }
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export = $conn->prepare("SELECT i.invoice_no,i.invoice_date,COALESCE(c.customer_name,'Walk-in Customer') customer_name,i.subtotal,i.tax,i.grand_total FROM invoices i LEFT JOIN customers c ON c.customer_id=i.customer_id WHERE DATE(i.invoice_date) BETWEEN ? AND ? ORDER BY i.invoice_date DESC");
    $export->bind_param('ss', $from, $to); $export->execute(); $result = $export->get_result();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sales-report-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Invoice', 'Date', 'Customer', 'Subtotal', 'Tax', 'Total']);
    while ($row = $result->fetch_assoc()) {
        foreach (['invoice_no', 'customer_name'] as $field) if (preg_match('/^[=+@\-]/', $row[$field])) $row[$field] = "'" . $row[$field];
        fputcsv($out, [$row['invoice_no'], $row['invoice_date'], $row['customer_name'], $row['subtotal'], $row['tax'], $row['grand_total']]);
    }
    fclose($out); exit;
}
$st=$conn->prepare("SELECT COUNT(*) invoices,COALESCE(SUM(subtotal),0) subtotal,COALESCE(SUM(tax),0) tax,COALESCE(SUM(grand_total),0) total FROM invoices WHERE DATE(invoice_date) BETWEEN ? AND ?");$st->bind_param("ss",$from,$to);$st->execute();$summary=$st->get_result()->fetch_assoc();
$st=$conn->prepare("SELECT COALESCE(SUM(refund_total),0) amount FROM sales_returns WHERE DATE(return_date) BETWEEN ? AND ?");$st->bind_param('ss',$from,$to);$st->execute();$refunds=(float)$st->get_result()->fetch_assoc()['amount'];
$st=$conn->prepare("SELECT COALESCE(SUM(ii.quantity*ii.unit_cost),0) amount FROM invoice_items ii JOIN invoices i ON i.invoice_id=ii.invoice_id WHERE DATE(i.invoice_date) BETWEEN ? AND ?");$st->bind_param('ss',$from,$to);$st->execute();$cogs=(float)$st->get_result()->fetch_assoc()['amount'];
$st=$conn->prepare("SELECT COALESCE(SUM(sri.quantity*sri.unit_cost),0) amount FROM sales_return_items sri JOIN sales_returns sr ON sr.return_id=sri.return_id WHERE DATE(sr.return_date) BETWEEN ? AND ?");$st->bind_param('ss',$from,$to);$st->execute();$returnedCogs=(float)$st->get_result()->fetch_assoc()['amount'];
$st=$conn->prepare("SELECT COALESCE(SUM(amount),0) amount FROM expenses WHERE expense_date BETWEEN ? AND ?");$st->bind_param('ss',$from,$to);$st->execute();$expenseTotal=(float)$st->get_result()->fetch_assoc()['amount'];
$netSales=(float)$summary['total']-$refunds;$grossProfit=$netSales-($cogs-$returnedCogs);$netProfit=$grossProfit-$expenseTotal;
$st=$conn->prepare("SELECT DATE(invoice_date) sale_date,COUNT(*) invoice_count,SUM(grand_total) total FROM invoices WHERE DATE(invoice_date) BETWEEN ? AND ? GROUP BY DATE(invoice_date) ORDER BY sale_date DESC");$st->bind_param("ss",$from,$to);$st->execute();$rows=$st->get_result();
$chartSt=$conn->prepare("SELECT DATE_FORMAT(invoice_date,'%Y-%m') month_key,DATE_FORMAT(invoice_date,'%b %Y') month_label,SUM(grand_total) total FROM invoices WHERE invoice_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) GROUP BY month_key,month_label ORDER BY month_key");$chartSt->execute();$chart=$chartSt->get_result();$chartData=[];while($c=$chart->fetch_assoc())$chartData[]=$c;$maxSales=0;foreach($chartData as $c)$maxSales=max($maxSales,(float)$c['total']);
include "header.php";?>
<h1>Sales & Profit Reports</h1><p class="muted">Sales, refunds, cost of goods and operating expenses for the selected period.</p>
<div class="panel"><form class="form-grid"><div><label>From Date</label><input type="date" name="from" value="<?=e($from)?>"></div><div><label>To Date</label><input type="date" name="to" value="<?=e($to)?>"></div><div class="field full form-actions"><button>Apply Filter</button><a class="btn secondary" href="?from=<?=e(urlencode($from))?>&amp;to=<?=e(urlencode($to))?>&amp;export=csv">Download Invoice CSV</a></div></form></div>
<div class="stats"><div class="stat"><span>Invoices</span><strong><?=$summary['invoices']?></strong></div><div class="stat"><span>Gross Sales</span><strong><?=money($summary['total'])?></strong></div><div class="stat"><span>Refunds</span><strong><?=money($refunds)?></strong></div><div class="stat"><span>Net Sales</span><strong><?=money($netSales)?></strong></div><div class="stat"><span>Cost of Goods</span><strong><?=money($cogs-$returnedCogs)?></strong></div><div class="stat"><span>Operating Expenses</span><strong><?=money($expenseTotal)?></strong></div><div class="stat"><span>Gross Profit</span><strong><?=money($grossProfit)?></strong></div><div class="stat highlight"><span>Net Profit</span><strong><?=money($netProfit)?></strong></div></div>
<div class="panel"><h2 style="margin-bottom:16px">Monthly Sales Graph (Last 6 Months)</h2><?php if(!$chartData):?><p class="empty">No sales data available yet. Generate invoices to see the graph.</p><?php else:?><div class="simple-chart"><?php foreach($chartData as $c): $pct=$maxSales>0?round(((float)$c['total']/$maxSales)*100):0;?><div class="chart-col"><div class="chart-value"><?=money($c['total'])?></div><div class="chart-track"><div class="chart-bar" style="height:<?=$pct?>%" title="<?=e($c['month_label'])?> · <?=money($c['total'])?>"></div></div><div class="chart-label"><?=e($c['month_label'])?></div></div><?php endforeach;?></div><?php endif;?></div>
<div class="panel table-wrap"><h2 style="margin-bottom:15px">Daily Sales Summary</h2><table><tr><th>Date</th><th>Invoice Count</th><th>Sales Total</th></tr><?php while($r=$rows->fetch_assoc()):?><tr><td><?=e($r['sale_date'])?></td><td><?=$r['invoice_count']?></td><td><?=money($r['total'])?></td></tr><?php endwhile;?></table></div><?php include "footer.php";?>
