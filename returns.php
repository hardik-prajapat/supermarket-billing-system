<?php
require_once 'config.php'; require_admin();
$error='';$notice='';$invoiceId=(int)($_GET['invoice_id']??$_POST['invoice_id']??0);
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!hash_equals(csrf_token(),$_POST['csrf_token']??''))$error='Session expired. Refresh and try again.';
    else{
        $itemId=(int)($_POST['item_id']??0);$qty=(int)($_POST['quantity']??0);$reason=trim($_POST['reason']??'');
        if($qty<1||$reason==='')$error='Enter a quantity and return reason.';
        else{
            $conn->begin_transaction();
            try{
                $q=$conn->prepare("SELECT i.invoice_id,i.customer_id,i.subtotal,i.grand_total,i.points_earned,i.points_reversed,i.points_redeemed,i.points_recredited,i.payment_status,ii.product_id,ii.quantity sold,ii.unit_price,ii.unit_cost,ii.line_total FROM invoices i JOIN invoice_items ii ON ii.invoice_id=i.invoice_id WHERE i.invoice_id=? AND ii.item_id=? FOR UPDATE");
                $q->bind_param('ii',$invoiceId,$itemId);$q->execute();$row=$q->get_result()->fetch_assoc();
                if(!$row||$row['payment_status']!=='paid')throw new RuntimeException('Choose an item from a paid invoice.');
                $prev=$conn->prepare('SELECT COALESCE(SUM(sri.quantity),0) qty,COALESCE(SUM(sri.quantity*sri.unit_refund),0) refunded FROM sales_return_items sri JOIN sales_returns sr ON sr.return_id=sri.return_id WHERE sri.invoice_item_id=?');
                $prev->bind_param('i',$itemId);$prev->execute();$returned=$prev->get_result()->fetch_assoc();
                if($qty>(int)$row['sold']-(int)$returned['qty'])throw new RuntimeException('Return quantity exceeds the remaining sold quantity.');
                $unitRefund=(float)$row['subtotal']>0?(float)$row['line_total']*(float)$row['grand_total']/(float)$row['subtotal']/(int)$row['sold']:(float)$row['unit_price'];
                $refund=round($unitRefund*$qty,2);$return=$conn->prepare('INSERT INTO sales_returns(invoice_id,employee_id,refund_total,reason) VALUES(?,?,?,?)');$employee=$_SESSION['employee_id']??null;$return->bind_param('iids',$invoiceId,$employee,$refund,$reason);$return->execute();$returnId=$conn->insert_id;
                $line=$conn->prepare('INSERT INTO sales_return_items(return_id,invoice_item_id,product_id,quantity,unit_refund,unit_cost) VALUES(?,?,?,?,?,?)');$cost=(float)$row['unit_cost'];$line->bind_param('iiiidd',$returnId,$itemId,$row['product_id'],$qty,$unitRefund,$cost);$line->execute();
                $stock=$conn->prepare('UPDATE products SET stock=stock+? WHERE product_id=?');$stock->bind_param('ii',$qty,$row['product_id']);$stock->execute();
                $cum=$conn->prepare('SELECT COALESCE(SUM(refund_total),0) total FROM sales_returns WHERE invoice_id=?');$cum->bind_param('i',$invoiceId);$cum->execute();$cumRefund=(float)$cum->get_result()->fetch_assoc()['total'];
                $targetReversed=min((int)$row['points_earned'],(int)floor((int)$row['points_earned']*$cumRefund/max(1,(float)$row['grand_total'])));$delta=max(0,$targetReversed-(int)$row['points_reversed']);
                $targetRecredited=min((int)$row['points_redeemed'],(int)floor((int)$row['points_redeemed']*$cumRefund/max(1,(float)$row['grand_total'])));$recredit=max(0,$targetRecredited-(int)$row['points_recredited']);
                if($row['customer_id']){$loyal=$conn->prepare('UPDATE customers SET loyalty_points=GREATEST(0,loyalty_points-?)+?,lifetime_spend=GREATEST(0,lifetime_spend-?),membership_level=CASE WHEN GREATEST(0,lifetime_spend-?)>=50000 THEN \'Gold\' WHEN GREATEST(0,lifetime_spend-?)>=10000 THEN \'Silver\' ELSE \'Standard\' END WHERE customer_id=?');$loyal->bind_param('iidddi',$delta,$recredit,$refund,$refund,$refund,$row['customer_id']);$loyal->execute();$rev=$conn->prepare('UPDATE invoices SET points_reversed=?,points_recredited=? WHERE invoice_id=?');$rev->bind_param('iii',$targetReversed,$targetRecredited,$invoiceId);$rev->execute();}
                $conn->commit();$notice='Return recorded. Refund due: '.money($refund).'. Inventory was restocked.';
            }catch(Throwable $ex){$conn->rollback();$error=$ex instanceof RuntimeException?$ex->getMessage():'Return could not be recorded.';}
        }
    }
}
$invoices=$conn->query("SELECT invoice_id,invoice_no,invoice_date,grand_total FROM invoices WHERE payment_status='paid' ORDER BY invoice_id DESC LIMIT 200");
$items=[];
if($invoiceId){$st=$conn->prepare('SELECT ii.item_id,ii.product_id,p.product_name,ii.quantity,ii.unit_price,COALESCE(SUM(sri.quantity),0) returned FROM invoice_items ii JOIN products p ON p.product_id=ii.product_id LEFT JOIN sales_return_items sri ON sri.invoice_item_id=ii.item_id WHERE ii.invoice_id=? GROUP BY ii.item_id,p.product_name,ii.product_id,ii.quantity,ii.unit_price');$st->bind_param('i',$invoiceId);$st->execute();$items=$st->get_result();}
$recent=$conn->query('SELECT sr.return_id,sr.return_date,sr.refund_total,sr.reason,i.invoice_no FROM sales_returns sr JOIN invoices i ON i.invoice_id=sr.invoice_id ORDER BY sr.return_id DESC LIMIT 20');
include 'header.php';
?>
<h1>Product Returns & Refunds</h1><p class="muted">Select a paid invoice, choose the returned quantity and record the refund.</p>
<?php if($error):?><div class="alert"><?=e($error)?></div><?php endif;?><?php if($notice):?><div class="payment-success"><?=e($notice)?></div><?php endif;?>
<div class="panel"><form method="get" class="form-grid"><div><label>Paid Invoice</label><select name="invoice_id" required><option value="">Select invoice</option><?php while($i=$invoices->fetch_assoc()):?><option value="<?=$i['invoice_id']?>" <?=$invoiceId===(int)$i['invoice_id']?'selected':''?>><?=e($i['invoice_no'])?> · <?=e($i['invoice_date'])?> · <?=money($i['grand_total'])?></option><?php endwhile;?></select></div><div class="form-actions"><button>Load Items</button></div></form></div>
<?php if($invoiceId&&$items):?><div class="panel table-wrap"><h2>Return an Item</h2><table><tr><th>Product</th><th>Sold</th><th>Already Returned</th><th>Action</th></tr><?php while($item=$items->fetch_assoc()):$remaining=(int)$item['quantity']-(int)$item['returned'];if($remaining>0):?><tr><td><?=e($item['product_name'])?></td><td><?=$item['quantity']?></td><td><?=$item['returned']?></td><td><form method="post" class="return-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="invoice_id" value="<?=$invoiceId?>"><input type="hidden" name="item_id" value="<?=$item['item_id']?>"><input name="quantity" type="number" min="1" max="<?=$remaining?>" value="1" required><input name="reason" placeholder="Reason" required><button>Process Return</button></form></td></tr><?php endif;endwhile;?></table></div><?php endif;?>
<div class="panel table-wrap"><h2>Recent Returns</h2><table><tr><th>Date</th><th>Invoice</th><th>Reason</th><th>Refund</th></tr><?php while($r=$recent->fetch_assoc()):?><tr><td><?=e($r['return_date'])?></td><td><?=e($r['invoice_no'])?></td><td><?=e($r['reason'])?></td><td><?=money($r['refund_total'])?></td></tr><?php endwhile;?></table></div>
<?php include 'footer.php';?>
