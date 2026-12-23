<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;

function enviarAvisoHotel(string $email,string $assunto,string $mensagem): bool {
    if (hpmLocal() || !filter_var($email,FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/',$email)) return false;
    $from='notificacoes@hotelpetmix.com.br';
    return mail($email,'=?UTF-8?B?'.base64_encode($assunto).'?=',$mensagem,
        ['From'=>"HotelPetMix <$from>",'Content-Type'=>'text/plain; charset=UTF-8'],"-f$from");
}

function recuperarAcesso(PDO $db,string $email,string $base): void {
    $q=$db->prepare('SELECT id,email FROM admin_usuarios WHERE email=?');
    $q->execute([$email]);
    $user=$q->fetch();
    if (!$user) return;
    $token=bin2hex(random_bytes(32));
    $db->exec("CREATE TABLE IF NOT EXISTS recuperar_admin (
        usuario INT PRIMARY KEY, codigo CHAR(64) NOT NULL, criado DATETIME NOT NULL,
        UNIQUE(codigo)) ENGINE=InnoDB");
    $db->beginTransaction();
    $q=$db->prepare('SELECT id FROM admin_usuarios WHERE id=? FOR UPDATE');
    $q->execute([$user['id']]);
    $q->fetch();
    $q=$db->prepare('SELECT 1 FROM recuperar_admin WHERE usuario=? AND criado>NOW()-INTERVAL 2 MINUTE');
    $q->execute([$user['id']]);
    if ($q->fetchColumn()) { $db->rollBack(); return; }
    $db->prepare('REPLACE INTO recuperar_admin(usuario,codigo,criado) VALUES(?,?,NOW())')
        ->execute([$user['id'],hash('sha256',$token)]);
    $db->commit();
    if (str_ends_with(strtolower($email),'@example.com')) return;
    enviarAvisoHotel($user['email'],'Redefina sua senha do HotelPetMix',
        "Use o link abaixo em até 20 minutos para escolher uma nova senha.\n\n$base/admin/?recuperar=$token\n\nSe você não solicitou a alteração, ignore este e-mail.");
}

function trocarSenhaHotel(PDO $db,string $token,string $senha): bool {
    if (!preg_match('/^[a-f0-9]{64}$/D',$token) || strlen($senha)<12 || strlen($senha)>72 || trim($senha)!==$senha) return false;
    $db->beginTransaction();
    $q=$db->prepare("SELECT usuario FROM recuperar_admin WHERE codigo=? AND criado>NOW()-INTERVAL 20 MINUTE FOR UPDATE");
    $q->execute([hash('sha256',$token)]);
    $id=$q->fetchColumn();
    if (!$id) { $db->rollBack(); return false; }
    $db->prepare('UPDATE admin_usuarios SET senha=? WHERE id=?')->execute([password_hash($senha,PASSWORD_DEFAULT),$id]);
    $db->prepare('DELETE FROM recuperar_admin WHERE usuario=?')->execute([$id]);
    $db->commit();
    return true;
}
