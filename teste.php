<?php
// Chame isso dentro de um arquivo PHP no WordPress, ex: wp-content/plugins/teste-smtp.php
if (!defined('ABSPATH')) exit; // proteção

$mail = new PHPMailer\PHPMailer\PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->SMTPDebug = 2; // debug detalhado
    $mail->Host = 'mail.culturainglesajbdf.com.br';
    $mail->Port = 465; // ou 587 se TLS
    $mail->SMTPSecure = 'ssl'; // ou 'tls'
    $mail->SMTPAuth = true;
    $mail->Username = 'intranet@culturainglesajbdf.com.br';
    $mail->Password = 'senha';
    $mail->setFrom('intranet@culturainglesajbdf.com.br', 'Intranet');
    $mail->addAddress('seu_email@dominio.com');
    $mail->Subject = 'Teste SMTP WordPress';
    $mail->Body = 'Mensagem de teste';

    $mail->send();
    echo 'Email enviado com sucesso!';
} catch (Exception $e) {
    echo 'Erro ao enviar: ' . $mail->ErrorInfo;
}
?>

