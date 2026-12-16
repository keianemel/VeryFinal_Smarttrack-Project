<?php
require_once __DIR__ . '/config.php';
require_login();
try {
    $pdo=db(); $sid=store_id(); $task=action(); $data=input();
    if ($task==='list') {
        $stmt=$pdo->prepare('SELECT id,type,amount,category,payment_method,description,transaction_date FROM transactions WHERE store_id=? ORDER BY transaction_date DESC,id DESC');
        $stmt->execute([$sid]); respond(['success'=>true,'transactions'=>$stmt->fetchAll()]);
    }
    if ($task==='summary') {
        $stmt=$pdo->prepare("SELECT COALESCE(SUM(CASE WHEN type='income' THEN amount ELSE 0 END),0) cash_in, COALESCE(SUM(CASE WHEN type='expense' THEN amount ELSE 0 END),0) cash_out FROM transactions WHERE store_id=?");
        $stmt->execute([$sid]); $s=$stmt->fetch();
        $s['net_cashflow']=(float)$s['cash_in']-(float)$s['cash_out'];
        respond(['success'=>true,'summary'=>$s]);
    }
    if ($task==='create' && method()==='POST') {
        $type=(string)($data['type']??''); $amount=positive_number($data['amount']??null,'Amount');
        $category=trim((string)($data['category']??'')); $payment=trim((string)($data['payment_method']??'Cash'));
        $description=trim((string)($data['description']??''));
        if (!in_array($type,['income','expense'],true) || $category==='') respond(['success'=>false,'message'=>'Choose a valid transaction type and category.'],422);
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO transactions (store_id,type,amount,category,payment_method,description) VALUES (?,?,?,?,?,?)')->execute([$sid,$type,$amount,$category,$payment,$description]);
        account_update($pdo,$sid,$payment,$amount,$type);
        $pdo->commit(); respond(['success'=>true,'message'=>'Transaction saved.'],201);
    }
    respond(['success'=>false,'message'=>'Unknown action.'],400);
} catch(Throwable $e) { if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack(); error_log($e->getMessage()); respond(['success'=>false,'message'=>'Cashflow request failed.'],500); }
