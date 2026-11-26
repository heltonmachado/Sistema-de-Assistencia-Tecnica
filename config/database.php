<?php
function conectar(){
  $host = getenv('DB_HOST') ?: 'db';
  $db   = getenv('DB_NAME') ?: 'assistech';
  $user = getenv('DB_USER') ?: 'root';
  $pass = getenv('DB_PASS') ?: 'root';
  $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
  ]);
  return $pdo;
}
function e($v){ return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function csrf_token(){
  if(empty($_SESSION['csrf'])){ $_SESSION['csrf']=bin2hex(random_bytes(32)); }
  return $_SESSION['csrf'];
}
function csrf_check($token){
  return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$token);
}
function require_login(){
  if(empty($_SESSION['tecnico_id'])){ header('Location: login.php'); exit; }
}
