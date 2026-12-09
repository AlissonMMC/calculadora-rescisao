<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

$usuario = exigirLoginApi();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST' && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 30 * 1024 * 1024) {
    responder(['ok'=>false,'error'=>'O envio ultrapassou 30 MB. Reduza a quantidade de fotos ou envie em partes menores.'], 413);
}

function contestacaoAcesso(PDO $pdo, int $id, array $usuario): array {
    $stmt = $pdo->prepare('SELECT * FROM contestacoes_vistoria WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) responder(['ok'=>false,'error'=>'Contestação não encontrada.'], 404);
    if ((int)$item['usuario_id'] !== (int)$usuario['id'] && !usuarioEhAdmin($usuario)) {
        responder(['ok'=>false,'error'=>'Você não tem permissão para acessar esta contestação.'], 403);
    }
    return $item;
}

if ($method === 'GET') {
    $id = max(0, (int)($_GET['id'] ?? 0));
    if ($id > 0) {
        $item = contestacaoAcesso($pdo, $id, $usuario);
        $fotos = $pdo->prepare('SELECT id, comodo_indice, lado, nome_arquivo, mime_type FROM contestacoes_vistoria_fotos WHERE contestacao_id = ? ORDER BY id');
        $fotos->execute([$id]);
        $comodos = json_decode((string)$item['comodos_json'], true);
        if (!is_array($comodos)) $comodos = [];
        foreach ($fotos->fetchAll() as $foto) {
            $indice = (int)$foto['comodo_indice'];
            if (!isset($comodos[$indice]) || !is_array($comodos[$indice])) continue;
            $lado = (string)$foto['lado'];
            $comodos[$indice][$lado] = is_array($comodos[$indice][$lado] ?? null) ? $comodos[$indice][$lado] : [];
            $comodos[$indice][$lado][] = ['id'=>(int)$foto['id'],'name'=>$foto['nome_arquivo'],'url'=>'contestacao_foto.php?id='.$id.'&foto='.(int)$foto['id']];
        }
        responder(['ok'=>true,'item'=>[
            'id'=>(int)$item['id'],'nome_inquilino'=>$item['nome_inquilino'],'cpf_inquilino'=>$item['cpf_inquilino'],
            'endereco_locacao'=>$item['endereco_locacao'],'data_contestacao'=>$item['data_contestacao'],
            'numero_contrato'=>$item['numero_contrato'],'fianca'=>$item['fianca'],
            'comodos'=>$comodos
        ]]);
    }
    $busca = trim((string)($_GET['q'] ?? ''));
    if (strlen($busca) > 120) $busca = substr($busca, 0, 120);

    $sql = 'SELECT c.id,c.nome_inquilino,c.endereco_locacao,c.data_contestacao,c.numero_contrato,c.atualizado_em,u.nome AS responsavel,
        (SELECT COUNT(*) FROM contestacoes_vistoria_fotos f WHERE f.contestacao_id=c.id) AS total_fotos
        FROM contestacoes_vistoria c LEFT JOIN usuarios u ON u.id=c.usuario_id
        WHERE (c.usuario_id = ? OR ? = 1)';

    $params = [(int)$usuario['id'], usuarioEhAdmin($usuario) ? 1 : 0];
    if ($busca !== '') {
        $sql .= ' AND (c.nome_inquilino LIKE ? OR c.endereco_locacao LIKE ? OR c.numero_contrato LIKE ?)';
        $termo = '%' . $busca . '%';
        array_push($params, $termo, $termo, $termo);
    }
    $sql .= ' ORDER BY c.atualizado_em DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    responder(['ok'=>true,'items'=>$stmt->fetchAll()]);
}

if ($method === 'DELETE') {
    validarCsrf();
    $id = max(0, (int)($_GET['id'] ?? 0));
    if ($id < 1) responder(['ok'=>false,'error'=>'Identificador inválido.'], 422);
    contestacaoAcesso($pdo, $id, $usuario);
    $stmt = $pdo->prepare('DELETE FROM contestacoes_vistoria WHERE id = ?');
    $stmt->execute([$id]);
    registrarAuditoriaSistema('contestacoes_vistoria','exclusao',$id,'Contestação de vistoria excluída.',(int)$usuario['id']);
    responder(['ok'=>true]);
}

if ($method !== 'POST') responder(['ok'=>false,'error'=>'Método não permitido.'],405);
validarCsrf();
$entrada = entradaJson();
$id = max(0,(int)($entrada['id'] ?? 0));
$v2 = ($entrada['versao_upload'] ?? null) === 2;
$lote = $entrada['lote'] ?? null;
if ($v2 && (!is_string($lote) || !preg_match('/^[a-f0-9]{64}$/D',$lote))) responder(['ok'=>false,'error'=>'Lote inválido.'],422);
$nome = limparTexto($entrada['nome_inquilino'] ?? '',180);
$cpf = limparTexto($entrada['cpf_inquilino'] ?? '',14);
$endereco = limparTexto($entrada['endereco_locacao'] ?? '',255);
$data = limparTexto($entrada['data_contestacao'] ?? '',10);
$contrato = limparTexto($entrada['numero_contrato'] ?? '',80);
$fianca = limparTexto($entrada['fianca'] ?? '',180);
$comodos = is_array($entrada['comodos'] ?? null) ? array_values($entrada['comodos']) : [];
$dataObj = DateTime::createFromFormat('!Y-m-d', $data);
if ($nome==='' || $endereco==='' || (!$dataObj || $dataObj->format('Y-m-d') !== $data) || !$comodos) {
    responder(['ok'=>false,'error'=>'Preencha inquilino, endereço, data e pelo menos um cômodo.'],422);
}
if (count($comodos)>40) responder(['ok'=>false,'error'=>'O limite é de 40 cômodos por contestação.'],422);

$comodosPersistidos = array_map(static function ($comodo) { return ['nome'=>limparTexto($comodo['nome'] ?? '',100),'descricao'=>limparTexto($comodo['descricao'] ?? '',2000)]; }, $comodos);
$pdo->beginTransaction();
try {
    if ($v2) {
        $hash = hash('sha256', json_encode($entrada, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $pdo->prepare('INSERT INTO contestacao_salvamentos (lote_id,usuario_id,payload_hash) VALUES (?,?,?) ON DUPLICATE KEY UPDATE lote_id=lote_id')->execute([$lote,(int)$usuario['id'],$hash]);
        $receipt = $pdo->prepare('SELECT usuario_id,payload_hash,contestacao_id,total_fotos FROM contestacao_salvamentos WHERE lote_id=? FOR UPDATE');
        $receipt->execute([$lote]);
        $saved = $receipt->fetch();
        if ((int)$saved['usuario_id'] !== (int)$usuario['id'] || !hash_equals($saved['payload_hash'],$hash)) {
            $pdo->rollBack();
            responder(['ok'=>false,'error'=>'Identificador de salvamento incompatível.'],409);
        }
        if ($saved['contestacao_id'] !== null) {
            $pdo->commit();
            responder(['ok'=>true,'id'=>(int)$saved['contestacao_id'],'total_fotos'=>(int)$saved['total_fotos'],'repetido'=>true]);
        }
        $lock = $pdo->prepare('SELECT id FROM contestacao_upload_lotes WHERE id=? AND usuario_id=? AND expira_em>NOW() FOR UPDATE');
        $lock->execute([$lote,(int)$usuario['id']]);
        if (!$lock->fetch()) throw new RuntimeException('Lote inexistente ou expirado.');
    }
    if ($id > 0) {
        $lock = $pdo->prepare('SELECT usuario_id FROM contestacoes_vistoria WHERE id=? FOR UPDATE');
        $lock->execute([$id]);
        $owner = $lock->fetch();
        if (!$owner || ((int)$owner['usuario_id'] !== (int)$usuario['id'] && !usuarioEhAdmin($usuario))) throw new RuntimeException('Contestação indisponível.');
        contestacaoAcesso($pdo,$id,$usuario);
        $stmt=$pdo->prepare('UPDATE contestacoes_vistoria SET nome_inquilino=?,cpf_inquilino=?,endereco_locacao=?,data_contestacao=?,numero_contrato=?,fianca=?,comodos_json=? WHERE id=?');
        $stmt->execute([$nome,$cpf,$endereco,$data,$contrato,$fianca,json_encode($comodosPersistidos,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$id]);
        if (!$v2) $pdo->prepare('DELETE FROM contestacoes_vistoria_fotos WHERE contestacao_id=?')->execute([$id]);
        $acao='edicao';
    } else {
        $stmt=$pdo->prepare('INSERT INTO contestacoes_vistoria (usuario_id,nome_inquilino,cpf_inquilino,endereco_locacao,data_contestacao,numero_contrato,fianca,comodos_json) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute([(int)$usuario['id'],$nome,$cpf,$endereco,$data,$contrato,$fianca,json_encode($comodosPersistidos,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
        $id=(int)$pdo->lastInsertId();
        $acao='criacao';
    }

    $insertFoto=$pdo->prepare('INSERT INTO contestacoes_vistoria_fotos (contestacao_id,comodo_indice,lado,nome_arquivo,mime_type,conteudo) VALUES (?,?,?,?,?,?)');
    $totalFotos=0;
    $mantidas=[]; $usadas=[]; $totalBytes=0;
    if ($v2) {
        $old=$pdo->prepare('SELECT id,OCTET_LENGTH(conteudo) AS tamanho FROM contestacoes_vistoria_fotos WHERE contestacao_id=?');
        $old->execute([$id]);
        $existentes=array_column($old->fetchAll(),'tamanho','id');
        $temp=$pdo->prepare('SELECT tamanho FROM contestacao_upload_fotos WHERE lote_id=? AND chave=?');
        $copy=$pdo->prepare('INSERT INTO contestacoes_vistoria_fotos (contestacao_id,comodo_indice,lado,nome_arquivo,mime_type,conteudo) SELECT ?,?,?,nome_arquivo,mime_type,conteudo FROM contestacao_upload_fotos WHERE lote_id=? AND chave=?');
        $move=$pdo->prepare('UPDATE contestacoes_vistoria_fotos SET comodo_indice=?,lado=? WHERE contestacao_id=? AND id=?');
    }
    foreach ($comodos as $indice=>$comodo) {
        if (!is_array($comodo)) continue;
        foreach (['entrada','saida'] as $lado) {
            $lista=is_array($comodo[$lado] ?? null)?$comodo[$lado]:[];
            $limite=$v2?100:30;
            if (count($lista)>$limite) throw new RuntimeException('Limite de '.$limite.' fotos por lado.');
            foreach ($lista as $foto) {
                if ($v2) {
                    if (!is_array($foto)) throw new RuntimeException('Referência de foto inválida.');
                    if (isset($foto['id'])) {
                        $fid=filter_var($foto['id'],FILTER_VALIDATE_INT);
                        if (!$fid || !isset($existentes[$fid]) || isset($mantidas[$fid])) throw new RuntimeException('Foto existente inválida ou duplicada.');
                        $mantidas[$fid]=true;
                        $totalBytes+=(int)$existentes[$fid];
                        $move->execute([$indice,$lado,$id,$fid]);
                    } else {
                        $key=$foto['chave']??null;
                        if (!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key)||isset($usadas[$key])) throw new RuntimeException('Referência de upload inválida ou duplicada.');
                        $temp->execute([$lote,$key]);
                        $tamanho=$temp->fetchColumn();
                        if ($tamanho===false) throw new RuntimeException('Uma fotografia ainda não foi enviada.');
                        $usadas[$key]=true;
                        $totalBytes+=(int)$tamanho;
                        $copy->execute([$id,$indice,$lado,$lote,$key]);
                        if ($copy->rowCount()!==1) throw new RuntimeException('Falha ao confirmar fotografia.');
                    }
                    if ($totalBytes>500*1024*1024) throw new RuntimeException('A contestação ultrapassa 500 MB.');
                    $totalFotos++;
                    continue;
                }
                if (!is_array($foto) || empty($foto['data'])) continue;
                if (!preg_match('#^data:image/(jpeg|png|webp);base64,#',$foto['data'],$m)) throw new RuntimeException('Uma das imagens possui formato inválido.');
                $bin=base64_decode(substr($foto['data'],strpos($foto['data'],',')+1),true);
                if ($bin===false || strlen($bin)<1 || strlen($bin)>5*1024*1024) throw new RuntimeException('Cada imagem deve ter no máximo 5 MB após a otimização.');
                $imageInfo = @getimagesizefromstring($bin);
                if (!$imageInfo || !in_array($imageInfo['mime'] ?? '', ['image/jpeg','image/png','image/webp'], true)) {
                    throw new RuntimeException('Uma das imagens está corrompida ou usa um formato não permitido.');
                }
                $mime = $imageInfo['mime'];
                $insertFoto->execute([$id,$indice,$lado,limparTexto($foto['name'] ?? 'foto',255),$mime,$bin]);
                $totalFotos++;
            }
        }
    }
    if ($v2) {
        $del=$pdo->prepare('DELETE FROM contestacoes_vistoria_fotos WHERE contestacao_id=? AND id=?');
        foreach ($existentes as $fid=>$size) if (!isset($mantidas[$fid])) $del->execute([$id,$fid]);
        $pdo->prepare('UPDATE contestacao_salvamentos SET contestacao_id=?,total_fotos=? WHERE lote_id=?')->execute([$id,$totalFotos,$lote]);
        $pdo->prepare('DELETE FROM contestacao_upload_lotes WHERE id=? AND usuario_id=?')->execute([$lote,(int)$usuario['id']]);
    }
    $pdo->commit();
    try {
        registrarAuditoriaSistema('contestacoes_vistoria',$acao,$id,($acao==='criacao'?'Nova':'Atualizada').' contestação de '.$nome.'; '.$totalFotos.' foto(s).',(int)$usuario['id']);
    } catch (Throwable $auditError) {
        error_log('Contestacao: falha na auditoria apos salvamento: '.$auditError->getMessage());
    }
    responder(['ok'=>true,'id'=>$id,'total_fotos'=>$totalFotos]);

} catch (Throwable $e) {
    // Registra primeiro a falha que realmente aconteceu.
    error_log(
        'Contestação de vistoria [ERRO ORIGINAL]: ' .
        $e->getMessage()
    );

    // Tenta desfazer a transação sem gerar outro erro fatal.
    try {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    } catch (Throwable $rollbackError) {
        error_log(
            'Contestação de vistoria [ERRO ROLLBACK]: ' .
            $rollbackError->getMessage()
        );
    }

    $msg = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'Não foi possível salvar a contestação. Verifique o tamanho das imagens e tente novamente.';

    responder(['ok' => false, 'error' => $msg], 422);
}
