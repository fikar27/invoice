<?php
// ======================================
// Hancau Creative Digital - Invoice App
// PHP Native + MySQL
// ======================================

error_reporting(E_ALL);
ini_set('display_errors',1);

$host="localhost";
$user="root";
$pass="";
$db="invoice_app";

$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error){die("DB Error: ".$conn->connect_error);} 

// ================= DATABASE =================
$conn->query("CREATE TABLE IF NOT EXISTS invoices(
 id INT AUTO_INCREMENT PRIMARY KEY,
 invoice_number VARCHAR(50),
 client_name VARCHAR(100),
 date DATE,
 due_date DATE,
 total DOUBLE,
 status VARCHAR(20) DEFAULT 'Belum Bayar',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS invoice_items(
 id INT AUTO_INCREMENT PRIMARY KEY,
 invoice_id INT,
 item_name VARCHAR(100),
 price DOUBLE,
 qty INT,
 subtotal DOUBLE
)");

// ================= HELPERS =================
function generateInvoiceNumber($conn){
$r=$conn->query("SELECT COUNT(*) total FROM invoices");
$d=$r->fetch_assoc();
$n=$d['total']+1;
return "INV-".date("Ymd")."-".str_pad($n,4,"0",STR_PAD_LEFT);
}

function rupiah($n){
return number_format($n,0,',','.');
}

function tgl($date){
return date('d/m/Y', strtotime($date));
}

// ================= CREATE INVOICE =================
if(isset($_POST['save'])){
$invoice_number=generateInvoiceNumber($conn);
$client=$_POST['client_name'];
$date=$_POST['date'];
$due_date=date('Y-m-d',strtotime($date.' +7 days'));

$items=$_POST['item_name'];
$prices=$_POST['price'];
$qtys=$_POST['qty'];

$total=0;

foreach($items as $i=>$item){
$subtotal=$prices[$i]*$qtys[$i];
$total+=$subtotal;
}

$conn->query("INSERT INTO invoices(invoice_number,client_name,date,due_date,total)
VALUES('$invoice_number','$client','$date','$due_date','$total')");

$invoice_id=$conn->insert_id;

foreach($items as $i=>$item){
$price=$prices[$i];
$qty=$qtys[$i];
$subtotal=$price*$qty;

$conn->query("INSERT INTO invoice_items(invoice_id,item_name,price,qty,subtotal)
VALUES('$invoice_id','$item','$price','$qty','$subtotal')");
}

header("Location:?view=$invoice_id");
exit;
}

// ================= MARK PAID =================
if(isset($_GET['paid'])){
$id=$_GET['paid'];
$conn->query("UPDATE invoices SET status='Lunas' WHERE id=$id");
header("Location:index.php");
exit;
}

// ================= DELETE =================
if(isset($_GET['delete'])){
$id=$_GET['delete'];
$conn->query("DELETE FROM invoices WHERE id=$id");
$conn->query("DELETE FROM invoice_items WHERE invoice_id=$id");
header("Location:index.php");
exit;
}

// ================= VIEW INVOICE =================
if(isset($_GET['view'])){
$id=$_GET['view'];
$inv=$conn->query("SELECT * FROM invoices WHERE id=$id")->fetch_assoc();
$items=$conn->query("SELECT * FROM invoice_items WHERE invoice_id=$id");

?>

<style>
body{font-family:Arial;max-width:900px;margin:auto}
.table{width:100%;border-collapse:collapse}
.table th,.table td{border:1px solid #ddd;padding:10px}
.table th{background:#f2f2f2}
.header{display:flex;justify-content:space-between;align-items:center}
.logo{height:30px}
.total{text-align:right;font-size:20px;margin-top:20px}
</style>

<div class="header">
<div>
<?php
$logoPath = __DIR__ . "/uploads/logo.png";

if(file_exists($logoPath)){
    echo '<img src="uploads/logo.png" class="logo">';
}
?>
</div>

<div>
<p><b>No:</b> <?=$inv['invoice_number']?></p>
<p><b>Tanggal:</b> <?=tgl($inv['date'])?></p>
<p><b>Jatuh Tempo:</b> <?=tgl($inv['due_date'])?></p>
</div>
</div>

<hr>

<div style="margin-bottom:20px;font-size:18px;">
Status Pembayaran :
<?php if($inv['status']=="Lunas"){ ?>
<span style="color:green;font-weight:bold;">LUNAS</span>
<?php } else { ?>
<span style="color:red;font-weight:bold;">BELUM LUNAS</span>
<?php } ?>
</div>

<p><b>Klien:</b> <?=$inv['client_name']?></p>

<table class="table">
<tr>
<th>Item</th>
<th>Harga</th>
<th>Qty</th>
<th>Subtotal</th>
</tr>

<?php while($row=$items->fetch_assoc()){ ?>
<tr>
<td><?=$row['item_name']?></td>
<td>Rp <?=rupiah($row['price'])?></td>
<td><?=$row['qty']?></td>
<td>Rp <?=rupiah($row['subtotal'])?></td>
</tr>
<?php } ?>

</table>

<div class="total">
Total: Rp <?=rupiah($inv['total'])?>
</div>

<hr>

<h3>Metode Pembayaran</h3>

<p>Pembayaran dilakukan melalui transfer ke :</p>

<table style="width:100%;margin-bottom:15px">
<tr>
<td width="150">Bank</td>
<td>: Mandiri</td>
</tr>
<tr>
<td>No. Rekening</td>
<td>: 0310013508422</td>
</tr>
<tr>
<td>A.n</td>
<td>: ZULFIKAR</td>
</tr>
</table>

<table style="width:100%;margin-bottom:20px">
<tr>
<td width="150">Bank</td>
<td>: BPD Kalsel</td>
</tr>
<tr>
<td>No. Rekening</td>
<td>: 3207573271</td>
</tr>
<tr>
<td>A.n</td>
<td>: ZULFIKAR</td>
</tr>
</table>

<ul style="margin-top:15px; padding-left:20px;">
<li style="margin-bottom:10px;">
Apabila telah melakukan pembayaran dimohon untuk mengirimkan bukti transfer ke WA 
<strong>085349030133 / 087816704607</strong>.
</li>

<li style="margin-bottom:10px;">
Proses non-aktif layanan sementara akan dilakukan apabila pembayaran melewati tanggal 
jatuh tempo dan akan diaktifkan kembali setelah pembayaran dikonfirmasi.
</li>

<li style="margin-bottom:10px;">
Invoice ini diterbitkan secara elektronik sehingga tidak memerlukan tanda tangan 
basah maupun materai.
</li>
</ul>

<br>
<button onclick="window.print()">Print</button>
<a href="index.php">Kembali</a>

<?php
exit;
}

// ================= DASHBOARD =================
$result=$conn->query("SELECT * FROM invoices ORDER BY id DESC");

?>

<!DOCTYPE html>
<html>
<head>
<title>Invoice - Hancau Creative Digital</title>
<style>
ul{
line-height:1.6;
}
body{font-family:Arial;margin:40px;background:#fafafa}
.card{background:white;padding:25px;margin-bottom:30px;border-radius:8px;box-shadow:0 0 5px rgba(0,0,0,0.08)}
table{width:100%;border-collapse:collapse}
th,td{border:1px solid #ddd;padding:10px}
th{background:#f3f3f3}
.btn{padding:6px 10px;text-decoration:none;border-radius:4px}
.btn-view{background:#3498db;color:white}
.btn-paid{background:#2ecc71;color:white}
.btn-delete{background:#e74c3c;color:white}
</style>
</head>
<body>

<div class="card">
<h2>Buat Invoice</h2>
<form method="POST">

<label>Nama Klien</label><br>
<input type="text" name="client_name" required><br><br>

<label>Tanggal</label><br>
<input type="date" name="date" required><br><br>

<h3>Item</h3>

<div id="items">
<div>
<input type="text" name="item_name[]" placeholder="Item" required>
<input type="number" name="price[]" placeholder="Harga" required>
<input type="number" name="qty[]" placeholder="Qty" required>
</div>
</div>

<br>
<button type="button" onclick="addItem()">Tambah Item</button>

<br><br>
<button name="save">Simpan Invoice</button>

</form>
</div>

<div class="card">
<h2>Daftar Invoice</h2>

<table>
<tr>
<th>No</th>
<th>Client</th>
<th>Tanggal</th>
<th>Jatuh Tempo</th>
<th>Total</th>
<th>Status</th>
<th>Aksi</th>
</tr>

<?php while($row=$result->fetch_assoc()){

$status=$row['status'];

if($status!="Lunas" && strtotime($row['due_date'])<time()){
$status="Overdue";
}

?>

<tr>
<td><?=$row['invoice_number']?></td>
<td><?=$row['client_name']?></td>
<td><?=$row['date']?></td>
<td><?=$row['due_date']?></td>
<td>Rp <?=rupiah($row['total'])?></td>
<td><?=$status?></td>
<td>
<a class="btn btn-view" href="?view=<?=$row['id']?>">View</a>
<a class="btn btn-paid" href="?paid=<?=$row['id']?>">Lunas</a>
<a class="btn btn-delete" href="?delete=<?=$row['id']?>">Hapus</a>
</td>
</tr>

<?php } ?>

</table>
</div>

<script>
function addItem(){
var div=document.createElement('div');

div.innerHTML=`
<input type="text" name="item_name[]" placeholder="Item" required>
<input type="number" name="price[]" placeholder="Harga" required>
<input type="number" name="qty[]" placeholder="Qty" required>
`;

document.getElementById('items').appendChild(div);
}
</script>

</body>
</html>