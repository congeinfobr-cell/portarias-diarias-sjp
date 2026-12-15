<?php
/**
 * API — Portarias de Diárias de Viagem
 * GET  ?ano=2026   → lista pública de portarias do ano (sem autenticação)
 * POST (JSON)       → grava alterações, exige sessão de admin ativa (painel-portarias.php)
 * © 2026 CONGEINFO
 */
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();
header('Content-Type: application/json; charset=UTF-8');

$dominios_permitidos = ['portalpmc.com', 'www.portalpmc.com', 'localhost', '127.0.0.1'];
$host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
if (!in_array($host, $dominios_permitidos, true)) {
    http_response_code(403);
    echo json_encode(['erro' => 'Domínio não autorizado']);
    exit;
}

define('PORTARIAS_JSON', __DIR__ . '/portarias.json');
$ANOS_VALIDOS = ['2024', '2025', '2026', '2027', '2028'];

function carregarPortarias(): array {
    if (!file_exists(PORTARIAS_JSON)) return [];
    $conteudo = file_get_contents(PORTARIAS_JSON);
    $dados = json_decode($conteudo, true);
    return is_array($dados) ? $dados : [];
}

function salvarPortarias(array $dados): bool {
    return file_put_contents(PORTARIAS_JSON, json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
}

$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'GET') {
    $ano = $_GET['ano'] ?? '';
    if (!in_array($ano, $ANOS_VALIDOS, true)) {
        http_response_code(400);
        echo json_encode(['erro' => 'Ano inválido']);
        exit;
    }
    $dados = carregarPortarias();
    echo json_encode($dados[$ano] ?? []);
    exit;
}

if ($metodo === 'POST') {
    if (empty($_SESSION['admin_portarias_autenticado'])) {
        http_response_code(401);
        echo json_encode(['erro' => 'Não autenticado']);
        exit;
    }

    $entrada = json_decode(file_get_contents('php://input'), true);

    if (empty($_SESSION['csrf_token']) || empty($entrada['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $entrada['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['erro' => 'Token CSRF inválido ou ausente']);
        exit;
    }

    $acao = $entrada['acao'] ?? '';
    $ano = $entrada['ano'] ?? '';

    if (!in_array($ano, $ANOS_VALIDOS, true)) {
        http_response_code(400);
        echo json_encode(['erro' => 'Ano inválido']);
        exit;
    }

    $dados = carregarPortarias();
    if (!isset($dados[$ano])) $dados[$ano] = [];

    if ($acao === 'criar_portaria') {
        $numeroPortaria = trim($entrada['numeroPortaria'] ?? '');
        if ($numeroPortaria === '') {
            http_response_code(400);
            echo json_encode(['erro' => 'Número da portaria é obrigatório']);
            exit;
        }
        foreach ($dados[$ano] as $p) {
            if ($p['numeroPortaria'] === $numeroPortaria) {
                http_response_code(409);
                echo json_encode(['erro' => 'Portaria já existe neste ano']);
                exit;
            }
        }
        $dados[$ano][] = [
            'numeroPortaria' => $numeroPortaria,
            'dataPortaria' => trim($entrada['dataPortaria'] ?? ''),
            'inicioViagem' => trim($entrada['inicioViagem'] ?? ''),
            'fimViagem' => trim($entrada['fimViagem'] ?? ''),
            'qtdDiarias' => trim($entrada['qtdDiarias'] ?? ''),
            'nome' => trim($entrada['nome'] ?? ''),
            'cargo' => trim($entrada['cargo'] ?? ''),
            'motivo' => trim($entrada['motivo'] ?? ''),
            'destino' => trim($entrada['destino'] ?? ''),
            'valorTotal' => trim($entrada['valorTotal'] ?? ''),
            'detalhes' => trim($entrada['detalhes'] ?? ''),
            'arquivo' => trim($entrada['arquivo'] ?? ''),
            'dataCriacao' => date('Y-m-d H:i:s'),
        ];
        salvarPortarias($dados);
        echo json_encode(['sucesso' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['erro' => 'Ação inválida']);
    exit;
}

http_response_code(405);
echo json_encode(['erro' => 'Método não permitido']);
