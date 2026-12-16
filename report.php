<?php
require_once __DIR__ . '/config.php'; require_login();
try{
 $pdo=db();$sid=store_id();$from=(string)($_GET['from']??date('Y-m-01'));$to=(string)($_GET['to']??date('Y-m-d'));
 $valid=fn($d)=>preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)===1;
 if(!$valid($from)||!$valid($to)||$from>$to)respond(['success'=>false,'message'=>'Invalid report date range.'],422);
 $stmt=$pdo->prepare("SELECT COALESCE(SUM(CASE WHEN type='income' THEN amount ELSE 0 END),0) total_income,COALESCE(SUM(CASE WHEN type='expense' THEN amount ELSE 0 END),0) total_expenses,COUNT(*) transaction_count FROM transactions WHERE store_id=? AND DATE(transaction_date) BETWEEN ? AND ?");$stmt->execute([$sid,$from,$to]);$summary=$stmt->fetch();$summary['net_cashflow']=(float)$summary['total_income']-(float)$summary['total_expenses'];
 $stmt=$pdo->prepare('SELECT COALESCE(SUM(balance),0) FROM store_credits WHERE store_id=? AND status<>"Paid"');$stmt->execute([$sid]);$summary['outstanding_credit']=(float)$stmt->fetchColumn();
 $stmt=$pdo->prepare("SELECT DATE(transaction_date) day,SUM(CASE WHEN type='income' THEN amount ELSE 0 END) income,SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) expenses FROM transactions WHERE store_id=? AND DATE(transaction_date) BETWEEN ? AND ? GROUP BY DATE(transaction_date) ORDER BY day");$stmt->execute([$sid,$from,$to]);
 respond(['success'=>true,'summary'=>$summary,'daily'=>$stmt->fetchAll()]);
}catch(Throwable $e){error_log($e->getMessage());respond(['success'=>false,'message'=>'Report data could not be loaded.'],500);}
