<?php
require_once __DIR__ . '/config.php'; require_login();
try{
 $pdo=db();$sid=store_id();$task=action();$data=input();
 if($task==='get'){$stmt=$pdo->prepare('SELECT name,location,currency,receipt_header FROM stores WHERE id=?');$stmt->execute([$sid]);$settings=$stmt->fetch();if(!$settings)respond(['success'=>false,'message'=>'Store settings not found.'],404);respond(['success'=>true,'settings'=>$settings]);}
 if($task==='update'&&method()==='POST'){$name=trim((string)($data['name']??''));$location=trim((string)($data['location']??''));$currency=(string)($data['currency']??'PHP');$receipt=trim((string)($data['receipt_header']??''));if($name==='')respond(['success'=>false,'message'=>'Store name is required.'],422);if($currency!=='PHP')respond(['success'=>false,'message'=>'Only PHP currency is currently supported.'],422);$stmt=$pdo->prepare('UPDATE stores SET name=?,location=?,currency=?,receipt_header=? WHERE id=?');$stmt->execute([$name,$location,$currency,$receipt,$sid]);respond(['success'=>true,'message'=>'Store settings saved.']);}
 respond(['success'=>false,'message'=>'Unknown action.'],400);
}catch(Throwable $e){error_log($e->getMessage());respond(['success'=>false,'message'=>'Settings request failed.'],500);}
