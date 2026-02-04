<?php
require_once 'config.php';
echo "Session started! User ID: " . ($_SESSION['test'] = 123);
?>