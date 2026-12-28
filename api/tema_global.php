<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$temasPermitidos = ['padrao', 'natal', 'aniversario', 'reveillon'];

header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    $pdo = db();

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT valor, atualizado_em
             FROM configuracoes_sistema
             WHERE chave = ?'
        );

        $stmt->execute(['tema_global']);
        $config = $stmt->fetch(PDO::FETCH_ASSOC);

        $tema = $config['valor'] ?? 'padrao';

        if (!in_array($tema, $temasPermitidos, true)) {
            $tema = 'padrao';
        }

        responder([
            'ok' => true,
            'tema' => $tema,
            'versao' => $config['atualizado_em'] ?? null
        ]);
    }

    if ($method === 'POST') {
    $usuario = exigirLoginApi();

    if (!usuarioEhAdminMaster($usuario)) {
            responder([
                'ok' => false,
                'error' => 'Acesso exclusivo ao Admin Master.'
            ], 403);
        }

        validarCsrf();

        $entrada = entradaJson();
        $tema = $entrada['tema'] ?? '';

        if (!in_array($tema, $temasPermitidos, true)) {
            responder([
                'ok' => false,
                'error' => 'Tema invalido.'
            ], 422);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO configuracoes_sistema (chave, valor)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)'
        );

        $stmt->execute(['tema_global', $tema]);

        registrarAuditoriaSistema(
            'configuracoes_sistema',
            'alteracao_tema',
            0,
            'Tema global alterado para: ' . $tema,
            (int)$usuario['id']
        );

        responder([
            'ok' => true,
            'tema' => $tema
        ]);
    }

    responder([
        'ok' => false,
        'error' => 'Metodo nao permitido.'
    ], 405);

} catch (Throwable $e) {
    error_log('Tema global: ' . $e->getMessage());

    responder([
        'ok' => false,
        'error' => 'Nao foi possivel processar o tema global.'
    ], 500);
}