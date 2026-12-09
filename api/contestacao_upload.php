<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
$usuario = exigirLoginApi();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') responder(['ok'=>false,'error'=>'Método não permitido.'],405);
validarCsrf();
$uid = (int)$usuario['id'];
session_write_close();
$pdo = db();
$acao = (string)($_POST['acao'] ?? '');
const CV_MAX_TOTAL = 500 * 1024 * 1024;
const CV_MAX_FOTO = 5 * 1024 * 1024;
function cvToken(mixed $v): string {
    if (!is_string($v) || !preg_match('/^[a-f0-9]{64}$/D', $v)) throw new InvalidArgumentException('Identificador inválido.');
    return $v;
}
try {
    if ($acao === 'iniciar') {
        // Limpeza limitada por chamada; a FK remove somente as fotos temporárias.
        try {
            $limpos = $pdo->exec('DELETE FROM contestacao_upload_lotes WHERE expira_em <= NOW() AND criado_em <= DATE_SUB(NOW(), INTERVAL 5 DAY) ORDER BY expira_em LIMIT 10');
            if ($limpos > 0) error_log('Contestacao upload V2: lotes expirados removidos=' . $limpos);
        } catch (Throwable $cleanupError) {
            error_log('Contestacao upload V2: falha na limpeza: ' . $cleanupError->getMessage());
        }
        $lote = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO contestacao_upload_lotes (id,usuario_id,expira_em) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 5 DAY))')->execute([$lote,$uid]);
        responder(['ok'=>true,'lote'=>$lote]);
    }
    if (!in_array($acao,['foto','cancelar'],true)) throw new InvalidArgumentException('Ação inválida.');
    $lote = cvToken($_POST['lote'] ?? null);
    $bin = null;
    if ($acao === 'foto') {
        $chave = cvToken($_POST['chave'] ?? null);
        $f = $_FILES['foto'] ?? null;
        if (!is_array($f) || ($f['error'] ?? -1) !== UPLOAD_ERR_OK || !is_string($f['tmp_name'] ?? null) || !is_uploaded_file($f['tmp_name'])) throw new InvalidArgumentException('Upload inválido.');
        $size = filesize($f['tmp_name']);
        if (!$size || $size > CV_MAX_FOTO) throw new InvalidArgumentException('Cada fotografia deve ter até 5 MB.');
        $bin = file_get_contents($f['tmp_name']);
        if ($bin === false || strlen($bin) !== $size) throw new RuntimeException('Falha na leitura da fotografia.');
        $info = @getimagesizefromstring($bin);
        $mime = $info['mime'] ?? '';
        if (!in_array($mime,['image/jpeg','image/png','image/webp'],true) || max($info[0] ?? 0,$info[1] ?? 0)>2400) throw new InvalidArgumentException('Formato ou resolução inválida.');
        $hash = hash('sha256',$bin);
        $nome = limparTexto($f['name'] ?? 'foto',255);
    }
    $pdo->beginTransaction();
    $s = $pdo->prepare('SELECT total_bytes FROM contestacao_upload_lotes WHERE id=? AND usuario_id=? AND expira_em>NOW() FOR UPDATE');
    $s->execute([$lote,$uid]);
    $row = $s->fetch();
    if (!$row) { $pdo->rollBack(); responder(['ok'=>false,'error'=>'Lote inexistente ou expirado.'],404); }
    if ($acao === 'cancelar') {
        $pdo->prepare('DELETE FROM contestacao_upload_lotes WHERE id=?')->execute([$lote]);
        $pdo->commit();
        responder(['ok'=>true]);
    }
    $s = $pdo->prepare('SELECT hash_sha256,tamanho FROM contestacao_upload_fotos WHERE lote_id=? AND chave=?');
    $s->execute([$lote,$chave]);
    $prev = $s->fetch();
    if ($prev) {
        if (!hash_equals($prev['hash_sha256'],$hash)) throw new InvalidArgumentException('Chave já utilizada para outra fotografia.');
        $pdo->commit();
        responder(['ok'=>true,'chave'=>$chave,'tamanho'=>(int)$prev['tamanho']]);
    }
    if ((int)$row['total_bytes']+$size>CV_MAX_TOTAL) throw new InvalidArgumentException('O lote ultrapassa 500 MB.');
    $pdo->prepare('INSERT INTO contestacao_upload_fotos (lote_id,chave,nome_arquivo,mime_type,tamanho,hash_sha256,conteudo) VALUES (?,?,?,?,?,?,?)')->execute([$lote,$chave,$nome,$mime,$size,$hash,$bin]);
    $pdo->prepare('UPDATE contestacao_upload_lotes SET total_bytes=total_bytes+? WHERE id=?')->execute([$size,$lote]);
    $pdo->commit();
    responder(['ok'=>true,'chave'=>$chave,'tamanho'=>$size]);
} catch (Throwable $e) {
    try { if ($pdo->inTransaction()) $pdo->rollBack(); } catch (Throwable $ignored) {}
    if ($e instanceof InvalidArgumentException) responder(['ok'=>false,'error'=>$e->getMessage()],422);
    error_log('Contestacao upload V2: '.$e->getMessage());
    responder(['ok'=>false,'error'=>'Não foi possível concluir o upload.'],500);
}
