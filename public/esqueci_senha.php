<?php
// 1 - Inicia a sessão para guardar mensagem de erro/sucesso
session_start();

// 2 - Carrega banco de dados e config de e-mail
require_once __DIR__ . '/../config/database.php';
$mailCfg = require __DIR__ . '/../config/mail.php';

// 3 - Carrega PHPMailer MANUAL (sem vendor, vai junto com o git)
require_once __DIR__ . '/../phpmailer/phpmailer/src/Exception.php';
require_once __DIR__ . '/../phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// 4 - Só aceita POST, se abrir direto volta para o login
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// 5 - Valida o e-mail digitado
$email_digitado = trim($_POST['email'] ?? '');
if (!filter_var($email_digitado, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['erro_login'] = 'Digite um e-mail válido.';
    header('Location: login.php');
    exit;
}

// 6 - Procura o usuário no banco
try {
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email_digitado]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    // 7 - Por segurança, mesmo se não achar, mostra mensagem genérica
    if (!$usuario) {
        $_SESSION['sucesso_login'] = 'Se o e-mail existir, enviamos o link de recuperação.';
        header('Location: login.php');
        exit;
    }

    // 8 - Gera token e validade de 1 hora
    $token = bin2hex(random_bytes(32));
    $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));

    $stmt = $pdo->prepare("UPDATE usuarios SET reset_token = :token, reset_expires = :expira WHERE id = :id");
    $stmt->execute([
        'token'  => $token,
        'expira' => $expira,
        'id'     => $usuario['id']
    ]);

    // 9 - Monta o link de redefinição
    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
    $link = rtrim($baseUrl, '/') . '/redefinir_senha.php?token=' . $token;

    // 10 - Configura e envia o e-mail com PHPMailer
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $mailCfg['host'] ?? $mailCfg['smtp_host'] ?? 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $mailCfg['username'] ?? $mailCfg['user'] ?? $mailCfg['email'] ?? '';
    $mail->Password   = $mailCfg['password'] ?? $mailCfg['pass'] ?? '';
    $mail->SMTPSecure = $mailCfg['encryption'] ?? $mailCfg['secure'] ?? PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $mailCfg['port'] ?? 587;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom($mailCfg['from'] ?? $mail->Username, $mailCfg['from_name'] ?? 'Assistech');
    $mail->addAddress($email_digitado);
    $mail->isHTML(true);
    $mail->Subject = 'Recuperação de senha - Assistech';
    $mail->Body = "
        <p>Você solicitou a recuperação de senha.</p>
        <p>Clique no link abaixo para criar uma nova senha (válido por 1 hora):</p>
        <p><a href='{$link}'>Redefinir minha senha</a></p>
        <p>Se não foi você, ignore este e-mail.</p>
    ";
    $mail->AltBody = "Acesse para redefinir sua senha: {$link}";

    $mail->send();

    $_SESSION['sucesso_login'] = 'Se o e-mail existir, enviamos o link de recuperação.';
    header('Location: login.php');
    exit;

} catch (Exception $e) {
    // Erro do PHPMailer ou do banco
    $_SESSION['erro_login'] = 'Não foi possível enviar o e-mail. Tente novamente.';
    header('Location: login.php');
    exit;
}