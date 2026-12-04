<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

$usuario = exigirLoginApi();
$pdo = db();

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS configuracoes_sistema (
        chave VARCHAR(60) NOT NULL PRIMARY KEY,
        valor VARCHAR(100) NOT NULL,
        atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("INSERT IGNORE INTO configuracoes_sistema (chave, valor) VALUES ('tema_global', 'natal')");

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->prepare("SELECT valor, UNIX_TIMESTAMP(atualizado_em) AS versao FROM configuracoes_sistema WHERE chave = 'tema_global' LIMIT 1");
        $stmt->execute();
        $config = $stmt->fetch() ?: ['valor' => 'natal', 'versao' => 0];
        responder(['ok' => true, 'tema' => $config['valor'], 'versao' => (int)$config['versao']]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(['ok' => false, 'error' => 'Método não permitido.'], 405);
    }

    if (!usuarioEhAdminMaster($usuario)) {
        responder(['ok' => false, 'error' => 'Somente o Admin Master pode alterar o tema global.'], 403);
    }

    validarCsrf();
    $dados = entradaJson();
    $tema = (string)($dados['tema'] ?? '');
    $temasPermitidos = ['padrao', 'natal', 'aniversario', 'comemorativo'];
    if (!in_array($tema, $temasPermitidos, true)) {
        responder(['ok' => false, 'error' => 'Tema inválido.'], 422);
    }

    $stmt = $pdo->prepare("UPDATE configuracoes_sistema SET valor = ? WHERE chave = 'tema_global'");
    $stmt->execute([$tema]);
    registrarAuditoriaSistema('sistema', 'alteracao_tema_global', null, 'Tema global alterado para: ' . $tema, (int)$usuario['id']);
    $stmt = $pdo->prepare("SELECT UNIX_TIMESTAMP(atualizado_em) FROM configuracoes_sistema WHERE chave = 'tema_global'");
    $stmt->execute();
    responder(['ok' => true, 'tema' => $tema, 'versao' => (int)$stmt->fetchColumn()]);
} catch (Throwable $e) {
    error_log('Tema global: ' . $e->getMessage());
    responder(['ok' => false, 'error' => 'Não foi possível processar a configuração de tema.'], 500);
}
