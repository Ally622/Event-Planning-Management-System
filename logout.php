<?php
require_once 'includes/db_connection.php';
session_destroy();
header('Location: index.php');
exit();
?>
