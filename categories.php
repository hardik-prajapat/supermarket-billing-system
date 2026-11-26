<?php
require_once "config.php"; require_admin();
$error="";
if($_SERVER['REQUEST_METHOD']==='POST'){
 $name=trim($_POST['category_name']??'');$desc=trim($_POST['description']??'');$id=(int)($_POST['id']??0);
 if($name==='')$error="Category name is required.";
 elseif($id){$st=$conn->prepare("UPDATE categories SET category_name=?,description=? WHERE category_id=?");$st->bind_param("ssi",$name,$desc,$id);}
 else{$st=$conn->prepare("INSERT INTO categories(category_name,description) VALUES(?,?)");$st->bind_param("ss",$name,$desc);}
 if(!$error){if($st->execute()){header("Location: categories.php");exit;}else $error="Could not save. Category name may already exist.";}
}
if(isset($_GET['delete'])){$id=(int)$_GET['delete'];$st=$conn->prepare("DELETE FROM categories WHERE category_id=?");$st->bind_param("i",$id);if(!$st->execute())$error="Cannot delete a category that still has products.";}
$edit=null;if(isset($_GET['edit'])){$id=(int)$_GET['edit'];$st=$conn->prepare("SELECT * FROM categories WHERE category_id=?");$st->bind_param("i",$id);$st->execute();$edit=$st->get_result()->fetch_assoc();}
$q=trim($_GET['q']??'');$st=$conn->prepare("SELECT c.*,COUNT(p.product_id) product_count FROM categories c LEFT JOIN products p ON p.category_id=c.category_id WHERE c.category_name LIKE ? GROUP BY c.category_id ORDER BY c.category_id DESC");$like="%$q%";$st->bind_param("s",$like);$st->execute();$rows=$st->get_result();
include "header.php";?>
<h1>Categories</h1><p class="muted">Organize products into supermarket departments.</p>
<?php if($error):?><div class="alert"><?=e($error)?></div><?php endif;?>
<div class="form-card"><h2><?= $edit?'Edit Category':'Add Category' ?></h2><form method="post"><input type="hidden" name="id" value="<?=e($edit['category_id']??'')?>"><div class="form-grid" style="margin-top:16px"><div><label>Category Name *</label><input name="category_name" required maxlength="100" value="<?=e($edit['category_name']??'')?>"></div><div><label>Description</label><input name="description" value="<?=e($edit['description']??'')?>"></div></div><div class="form-actions"><button>Save Category</button><?php if($edit):?><a class="btn secondary" href="categories.php">Cancel</a><?php endif;?></div></form></div>
<div class="toolbar"><h2>Category List</h2><form class="search"><input name="q" placeholder="Search category..." value="<?=e($q)?>"><button>Search</button></form></div>
<div class="panel table-wrap"><table><tr><th>ID</th><th>Category</th><th>Description</th><th>Products</th><th>Actions</th></tr><?php while($r=$rows->fetch_assoc()):?><tr><td><?=$r['category_id']?></td><td><?=e($r['category_name'])?></td><td><?=e($r['description'])?></td><td><?=$r['product_count']?></td><td class="actions"><a href="?edit=<?=$r['category_id']?>">Edit</a><a class="danger-link" onclick="return confirmDelete()" href="?delete=<?=$r['category_id']?>">Delete</a></td></tr><?php endwhile;?></table></div>
<?php include "footer.php";?>