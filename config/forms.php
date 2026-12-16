<?php
declare(strict_types=1);
if (!defined('ROOT')) exit;
function field(string $name): string {
    return trim((string)($_POST[$name] ?? ''));
}
function ensure(bool $condition,string $message): void {
    if (!$condition) throw new DomainException($message);
}
function uploadImage(string $key): string {
    global $mediaDir;
    $file=$_FILES[$key]??[];
    ensure(($file['error']??1)===UPLOAD_ERR_OK && $file['size']<=5000000,'Envie uma imagem de até 5 MB ou o limite do servidor.');
    $info=@getimagesize($file['tmp_name']);
    $extension=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime']??'']??null;
    ensure($extension!==null && $info[0]*$info[1]<=24000000,'Use JPG, PNG ou WebP de até 24 megapixels.');
    if (!is_dir($mediaDir)) mkdir($mediaDir,0700,true);
    $name=bin2hex(random_bytes(16)).'.'.$extension;
    ensure(move_uploaded_file($file['tmp_name'],"$mediaDir/$name"),'Falha ao salvar imagem.');
    return $name;
}
