<?php
declare(strict_types=1);
require __DIR__ . '/api/config.php';

$usuario = exigirLoginPagina();
$id = max(0, (int)($_GET['id'] ?? 0));
if ($id < 1) { http_response_code(400); exit('Identificador inválido.'); }

$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM contestacoes_vistoria WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item || ((int)$item['usuario_id'] !== (int)$usuario['id'] && !usuarioEhAdmin($usuario))) {
    http_response_code(404);
    exit('Contestação não encontrada.');
}

function removerTemporariosContestacao(string $path): void {
    if (!is_dir($path) || is_link($path)) return;
    foreach (scandir($path) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $file = $path . DIRECTORY_SEPARATOR . $entry;
        if (is_file($file) || is_link($file)) @unlink($file);
        elseif (is_dir($file)) removerTemporariosContestacao($file);
    }
    @rmdir($path);
}

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'contestacao_' . bin2hex(random_bytes(12));
$photosDir = $root . DIRECTORY_SEPARATOR . 'fotos';
$output = $root . DIRECTORY_SEPARATOR . 'contestacao.pdf';
$input = $root . DIRECTORY_SEPARATOR . 'dados.json';

try {
    if (!mkdir($photosDir, 0775, true) && !is_dir($photosDir)) {
        throw new RuntimeException('Não foi possível preparar os arquivos temporários.');
    }

    $comodos = json_decode((string)$item['comodos_json'], true);
    if (!is_array($comodos)) $comodos = [];
    $data = [
        'id' => $id,
        'nome_inquilino' => (string)$item['nome_inquilino'],
        'cpf_inquilino' => (string)$item['cpf_inquilino'],
        'endereco_locacao' => (string)$item['endereco_locacao'],
        'data_contestacao' => (string)$item['data_contestacao'],
        'data_contestacao_br' => date('d/m/Y', strtotime((string)$item['data_contestacao'])),
        'numero_contrato' => (string)$item['numero_contrato'],
        'fianca' => (string)$item['fianca'],
        'comodos' => $comodos,
        'photos' => [],
    ];

    $buffered = $pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
    $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
    $stmt->closeCursor();
    $stmtFotos = null;
    try {
        $stmtFotos = $pdo->prepare('SELECT id, comodo_indice, lado, nome_arquivo, mime_type, conteudo FROM contestacoes_vistoria_fotos WHERE contestacao_id = ? ORDER BY comodo_indice, lado, id');
        $stmtFotos->execute([$id]);
        $photoIndex = 0;
        while ($foto = $stmtFotos->fetch(PDO::FETCH_ASSOC)) {
            $ext = ['image/png' => 'png', 'image/webp' => 'webp'][$foto['mime_type']] ?? 'jpg';
            $filename = 'foto_' . $photoIndex . '.' . $ext;
            $written = file_put_contents($photosDir . DIRECTORY_SEPARATOR . $filename, $foto['conteudo']);
            if ($written === false || $written < 1 || $written !== strlen($foto['conteudo'])) throw new RuntimeException('Não foi possível preparar uma das fotografias.');
            $data['photos'][] = [
                'room_index' => (int)$foto['comodo_indice'],
                'side' => (string)$foto['lado'],
                'file' => $filename,
            ];
            $photoIndex++;
            unset($foto);
        }
    } finally {
        try {
            if ($stmtFotos !== null) $stmtFotos->closeCursor();
        } finally {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);
        }
    }
    error_log('Contestacao PDF #' . $id . ': fotos=' . $photoIndex . ', pico_php_bytes=' . memory_get_peak_usage(true));

    file_put_contents($input, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

    $pythonScript = __DIR__ . '/tools/gerar_contestacao_pdf.py';
    if (!is_file($pythonScript)) throw new RuntimeException('O gerador de PDF não foi encontrado.');

    $python = trim((string)envValue('PYTHON_LAUNCHER', 'py'));
    if ($python === '') $python = 'py';
    $command = escapeshellarg($python) . ' -3 '
        . escapeshellarg($pythonScript)
        . ' --input ' . escapeshellarg($input)
        . ' --photos-dir ' . escapeshellarg($photosDir)
        . ' --output ' . escapeshellarg($output);

    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = @proc_open($command, $descriptors, $pipes, __DIR__);
    if (!is_resource($process)) throw new RuntimeException('Não foi possível iniciar o gerador Python.');

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    if ($exitCode !== 0 || !is_file($output) || filesize($output) < 1) {
        error_log('Contestação PDF #' . $id . ': ' . trim((string)$stderr . ' ' . (string)$stdout));
        throw new RuntimeException('Não foi possível gerar o PDF. Consulte o log do sistema para identificar a causa.');
    }

    registrarAuditoriaSistema('contestacoes_vistoria', 'geracao_pdf', $id, 'PDF da contestação gerado.', (int)$usuario['id']);
    header('Content-Type: application/pdf');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    $contratoArquivo = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string)$item['numero_contrato']);
    $contratoArquivo = trim((string)$contratoArquivo, '._-');
    if ($contratoArquivo === '') $contratoArquivo = (string)$id;
    $nomeArquivo = 'contestação_vistoria_' . $contratoArquivo . '.pdf';
    $nomeFallback = 'contestacao_vistoria_' . $contratoArquivo . '.pdf';
    header('Content-Disposition: attachment; filename="' . $nomeFallback . '"; filename*=UTF-8\'\'' . rawurlencode($nomeArquivo));
    header('Content-Length: ' . (string)filesize($output));
    readfile($output);
} catch (Throwable $e) {
    error_log('Contestação PDF #' . $id . ': ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo $e->getMessage();
} finally {
    removerTemporariosContestacao($root);
}
