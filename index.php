<?php
$pdo = new PDO("mysql:host=localhost;dbname=wallet;charset=utf8","root","");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$msg = "";

// تنفيذ التحويل
if (isset($_POST['send'])) {
    $from   = $_POST['from'];
    $to     = $_POST['to'];
    $amount = (float)$_POST['amount'];

    try {
        $pdo->beginTransaction();

        // جلب رصيد المرسل مع قفل الصف
        $q = $pdo->prepare("SELECT balance FROM users WHERE id=? FOR UPDATE");
        $q->execute([$from]);
        $sender = $q->fetch();

        if (!$sender || $sender['balance'] < $amount) {
            throw new Exception("رصيد غير كافي");
        }

        // خصم من المرسل
        $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id=?")
            ->execute([$amount, $from]);

        // إضافة للمستلم
        $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id=?")
            ->execute([$amount, $to]);

        // تسجيل العملية
        $pdo->prepare("INSERT INTO transfers (sender_id, receiver_id, amount)
                       VALUES (?,?,?)")
            ->execute([$from, $to, $amount]);

        $pdo->commit();
        $msg = "تم التحويل بنجاح 💰";
    } catch (Exception $e) {
        $pdo->rollBack();
        $msg = "فشل التحويل ❌";
    }
}

// جلب البيانات للعرض
$users = $pdo->query("SELECT * FROM users")->fetchAll();
$logs  = $pdo->query("SELECT * FROM transfers ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
<title>Wallet System</title>
<style>
body{
    font-family:tahoma;
    background:#eef2f7;
    padding:30px
}
.card{
    background:#fff;
    padding:20px;
    border-radius:10px;
    width:400px;
    margin:auto;
    box-shadow:0 0 10px #ccc
}
input,select{
    width:100%;
    padding:10px;
    margin-top:10px
}
button{
    width:100%;
    padding:10px;
    background:#3498db;
    color:white;
    border:0;
    border-radius:5px;
    margin-top:10px
}
h3{text-align:center}
.table{
    margin-top:30px;
    background:#fff;
    padding:15px;
    border-radius:10px
}
</style>
</head>

<body>

<div class="card">
<h3>💳 تحويل رصيد</h3>

<form method="post">
من:
<select name="from">
<?php foreach ($users as $u) { ?>
<option value="<?=$u['id']?>">
    <?=$u['name']?> (<?=$u['balance']?>)
</option>
<?php } ?>
</select>

إلى:
<select name="to">
<?php foreach ($users as $u) { ?>
<option value="<?=$u['id']?>">
    <?=$u['name']?>
</option>
<?php } ?>
</select>

المبلغ:
<input type="number" step="0.01" name="amount" required>

<button name="send">تحويل</button>
</form>

<p style="text-align:center;color:green;">
    <?=$msg?>
</p>
</div>

<div class="table">
<h3>👥 المستخدمين</h3>
<?php foreach ($users as $u) { ?>
<p><?=$u['name']?> : <?=$u['balance']?></p>
<?php } ?>

<h3>📜 العمليات</h3>
<?php foreach ($logs as $l) { ?>
<p>
من <?=$l['sender_id']?> إلى <?=$l['receiver_id']?> — <?=$l['amount']?>
</p>
<?php } ?>
</div>

</body>
</html>
