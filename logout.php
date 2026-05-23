<?php
session_start();
session_unset();
session_destroy();
header('Location: /landers2/login.php');
exit;
?>
