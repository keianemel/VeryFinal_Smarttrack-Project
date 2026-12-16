<?php
require_once __DIR__ . '/config.php'; require_login();
try {
    $pdo=db();$sid=store_id();$task=action();$data=input();
    if($task==='list'){$stmt=$pdo->prepare('SELECT id,name,category,sku,cost_price,selling_price,stock_quantity,reorder_level,status,created_at FROM products WHERE store_id=? ORDER BY created_at DESC');$stmt->execute([$sid]);respond(['success'=>true,'products'=>$stmt->fetchAll()]);}
    if($task==='create'&&method()==='POST'){
        $name=trim((string)($data['name']??''));$category=trim((string)($data['category']??''));$sku=trim((string)($data['sku']??''));
        if($name==='')respond(['success'=>false,'message'=>'Product name is required.'],422);
        $cost=filter_var($data['cost_price']??null,FILTER_VALIDATE_FLOAT);$selling=filter_var($data['selling_price']??null,FILTER_VALIDATE_FLOAT);$stock=filter_var($data['stock_quantity']??null,FILTER_VALIDATE_INT);$reorder=filter_var($data['reorder_level']??5,FILTER_VALIDATE_INT);
        if($cost===false||$cost<0||$selling===false||$selling<0||$stock===false||$stock<0||$reorder===false||$reorder<0)respond(['success'=>false,'message'=>'Enter valid prices and stock quantities.'],422);
        $stmt=$pdo->prepare("INSERT INTO products (store_id,name,category,sku,cost_price,selling_price,stock_quantity,reorder_level,status) VALUES (?,?,?,?,?,?,?,?, 'active')");$stmt->execute([$sid,$name,$category,$sku?:null,$cost,$selling,$stock,$reorder]);respond(['success'=>true,'message'=>'Inventory item created.','id'=>(int)$pdo->lastInsertId()],201);
    }
    if($task==='update'&&method()==='POST'){
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT);$name=trim((string)($data['name']??''));if(!$id||$name==='')respond(['success'=>false,'message'=>'Valid product and name are required.'],422);
        $stmt=$pdo->prepare('UPDATE products SET name=?,category=?,cost_price=?,selling_price=?,stock_quantity=?,reorder_level=? WHERE id=? AND store_id=? AND status="active"');
        $stmt->execute([$name,trim((string)($data['category']??'')),(float)($data['cost_price']??0),(float)($data['selling_price']??0),(int)($data['stock_quantity']??0),(int)($data['reorder_level']??5),$id,$sid]);
        respond(['success'=>true,'message'=>'Inventory item updated.']);
    }
    if($task==='delete'&&method()==='POST'){$id=filter_var($data['id']??null,FILTER_VALIDATE_INT);if(!$id)respond(['success'=>false,'message'=>'Valid product ID is required.'],422);$stmt=$pdo->prepare('UPDATE products SET status="archived" WHERE id=? AND store_id=?');$stmt->execute([$id,$sid]);respond(['success'=>true,'message'=>'Inventory item archived.']);}
    respond(['success'=>false,'message'=>'Unknown action.'],400);
} catch(Throwable $e){error_log($e->getMessage());respond(['success'=>false,'message'=>'Inventory request failed.'],500);}
