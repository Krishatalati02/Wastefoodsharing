<?php
// claim.php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'msg'=>'Login required']);
    exit;
}
if ($_SERVER['REQUEST_METHOD']!=='POST') {
    echo json_encode(['success'=>false,'msg'=>'Invalid request']);
    exit;
}
$in = json_decode(file_get_contents('php://input'),true);
$id   = $in['food_id'] ?? null;
$name = trim($in['claimer_name'] ?? '');
$phone= trim($in['claimer_phone'] ?? '');

if (!$id||!$name||!$phone) {
    echo json_encode(['success'=>false,'msg'=>'All fields required']);
    exit;
}
if (!preg_match('/^\+?[0-9]{10,15}$/', $phone)) {
    echo json_encode(['success'=>false,'msg'=>'Invalid phone']);
    exit;
}
try {
    $stmt = $pdo->prepare("SELECT status FROM foods WHERE id=?");
    $stmt->execute([$id]);
    $f = $stmt->fetch();
    if (!$f || $f['status']!=='available') {
        echo json_encode(['success'=>false,'msg'=>'Already claimed']);
        exit;
    }
    $stmt = $pdo->prepare("
        UPDATE foods 
        SET status='claimed',
            claimed_by=?,
            claimed_at=NOW(),
            claimer_name=?,
            claimer_phone=?
        WHERE id=?
    ");
    $stmt->execute([$_SESSION['user_id'],$name,$phone,$id]);
    echo json_encode(['success'=>true]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'msg'=>'Error']);
}
?>