<?php
require_once '../config.php';
requireEmployee();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mem_id']) && isAdmin()) {
    $firebase->updateMemberStatus($_POST['mem_id'], $_POST['new_status']);
}
header('Location: /landers2/admin/members.php?success=Member+status+updated');
exit;
