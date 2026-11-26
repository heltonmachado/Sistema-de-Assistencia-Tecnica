<?php
session_start();
require_once __DIR__.'/../config/database.php';
$mailCfg = require __DIR__.'/../config/mail.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  header('Location: login.php'); exit;
}
$email_digitado = trim($_POST['email'] ?? '');
if(!filter_var($email_digitado, FILTER_VALIDATE_EMAIL)){
  $_SESSION['erro_login'] = 'Digite um e-mail válido.';
  header('Location: login.php'); exit;
}

$token = bin2hex(random_bytes(32));
$expira = date('Y-m-d H:i:s', strtotime('+30 minutes'));
try{
  $pdo = conectar();
  $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(255), token VARCHAR(255), expira DATETIME, criado DATETIME DEFAULT CURRENT_TIMESTAMP)");
  $pdo->prepare("DELETE FROM password_resets WHERE email=?")->execute([$email_digitado]);
  $pdo->prepare("INSERT INTO password_resets (email, token, expira) VALUES (?,?,?)")->execute([$email_digitado, $token, $expira]);
}catch(Exception $e){}

$link = "http://localhost:8000/redefinir_senha.php?token=".$token;
$email_safe = htmlspecialchars($email_digitado);

require __DIR__.'/../vendor/autoload.php';
$mail = new PHPMailer(true);
try{
  $mail->isSMTP();
  $mail->Host = $mailCfg['host'];
  $mail->SMTPAuth = true;
  $mail->Username = $mailCfg['username'];
  $mail->Password = $mailCfg['password'];
  $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  $mail->Port = $mailCfg['port'];
  $mail->CharSet = 'UTF-8';
  $mail->setFrom($mailCfg['from_email'], 'Assistech - Assistência Técnica');
  $mail->addAddress($mailCfg['destino']);
  $mail->Subject = 'Assistech - Redefinição de senha solicitada';
  $mail->isHTML(true);

  // MENSAGEM PROFISSIONAL ASSISTECH
  $mail->Body = '
  <div style="font-family:Arial,Helvetica,sans-serif;background:#f2f4f7;padding:24px;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">
      <div style="background:#0f172a;padding:22px 28px;">
        <div style="font-size:22px;font-weight:800;color:#ffffff;letter-spacing:.5px;">ASSISTECH</div>
        <div style="color:#cbd5e1;font-size:13px;margin-top:4px;">Assistência Técnica • Belém - PA</div>
      </div>
      <div style="padding:28px;">
        <h2 style="margin:0 0 8px;color:#0f172a;font-size:20px;">Redefinição de senha</h2>
        <p style="color:#475569;font-size:14px;line-height:1.6;margin:0 0 16px;">Olá,</p>
        <p style="color:#475569;font-size:14px;line-height:1.6;margin:0 0 16px;">Recebemos uma solicitação de redefinição de senha no sistema <b>Assistech</b>.</p>
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px 16px;margin:0 0 20px;">
          <div style="font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:.5px;">E-mail informado</div>
          <div style="font-size:15px;color:#0f172a;font-weight:700;margin-top:4px;">'.$email_safe.'</div>
          <div style="font-size:12px;color:#64748b;margin-top:8px;">Este link é válido por <b>30 minutos</b> e só pode ser usado uma vez.</div>
        </div>
        <div style="text-align:center;margin:0 0 20px;">
          <a href="'.$link.'" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:13px 26px;border-radius:8px;">Redefinir minha senha</a>
        </div>
        <p style="color:#64748b;font-size:12px;line-height:1.6;margin:0 0 8px;">Se o botão não funcionar, copie e cole este link no navegador:</p>
        <p style="color:#2563eb;font-size:12px;word-break:break-all;margin:0 0 20px;">'.$link.'</p>
        <p style="color:#64748b;font-size:12px;line-height:1.6;margin:0;">Se você não solicitou esta alteração, ignore este e-mail. Sua senha atual continuará valendo e nenhuma alteração será feita.</p>
      </div>
      <div style="background:#f8fafc;padding:16px 28px;border-top:1px solid #e5e7eb;">
        <p style="margin:0;color:#94a3b8;font-size:12px;">© Assistech - Assistência Técnica • Este é um e-mail automático, não responda.</p>
        <p style="margin:4px 0 0;color:#94a3b8;font-size:12px;">Dúvidas? Fale com a equipe Assistech.</p>
      </div>
    </div>
  </div>';

  $mail->AltBody = "ASSISTECH - Redefinição de senha\n\nRecebemos uma solicitação de redefinição de senha.\nE-mail informado: $email_digitado\nLink válido por 30 minutos: $link\n\nSe você não solicitou, ignore este e-mail.";
  $mail->send();
  $_SESSION['sucesso_login'] = 'Link enviado para heltonmachado2017@gmail.com. Verifique sua caixa de entrada.';
}catch(Exception $e){
  $_SESSION['erro_login'] = 'Não consegui enviar. Verifique a chave do Google em config/mail.php.';
}
header('Location: login.php'); exit;
