<?php
require_once '../config.php';
requireEmployee();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mem_id']) && isAdmin()) {
    $pdo->prepare("UPDATE MEMBER SET Mem_Status=? WHERE Mem_ID=?")->execute([$_POST['new_status'], intval($_POST['mem_id'])]);
}
header('Location: /landers2/admin/members.php?success=Member+status+updated');
exit;
