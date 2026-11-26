<?php
session_start();
header('Location: ' . (isset($_SESSION['tecnico_id']) ? 'dashboard.php' : 'login.php'));
exit;
