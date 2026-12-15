<?php
/**
 * Admin — Portarias de Diárias de Viagem
 * Painel restrito para cadastrar e excluir portarias de diárias.
 * © 2026 CONGEINFO
 *
 * TODO: definir senha do painel antes de publicar.
 * O hash abaixo é um PLACEHOLDER e não corresponde a nenhuma senha real.
 * Gerar um hash novo com: php -r "echo password_hash('SUA_SENHA_AQUI', PASSWORD_BCRYPT);"
 */
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

$dominios_permitidos = ['portalpmc.com', 'www.portalpmc.com', 'localhost', '127.0.0.1'];
$host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
if (!in_array($host, $dominios_permitidos, true)) {
    http_response_code(403);
    exit('Acesso não autorizado.');
}

define('ADMIN_HASH', '$2b$10$zakcC/I66yzypYc0X9U/Ee7Wn14aSdgwKoyfnN0k16acYLTUBOa7G');

define('PORTARIAS_JSON', __DIR__ . '/portarias.json');
define('PASTA_PORTARIAS', __DIR__ . '/arquivos');
$ANOS_VALIDOS = ['2024', '2025', '2026', '2027', '2028'];

function formatarMoedaAdmin($valor): string {
    if ($valor === '' || $valor === null) return '';
    if (is_numeric($valor)) return number_format((float) $valor, 2, ',', '.');
    return (string) $valor;
}

// Mesmo padrão de validação de upload de PDF do projeto EmendasParlamentares-sjp
// (painel-emendas.php / validarUploadPdf): extensão + MIME + limite de 20MB.
function validarUploadPdf(array $arquivo): ?string {
    if ($arquivo['error'] !== UPLOAD_ERR_OK) return 'Selecione um arquivo PDF válido.';
    $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $arquivo['tmp_name']);
    finfo_close($finfo);
    if ($extensao !== 'pdf' || $mime !== 'application/pdf') return 'Apenas arquivos PDF são permitidos.';
    if ($arquivo['size'] > 20 * 1024 * 1024) return 'Arquivo excede o limite de 20MB.';
    return null;
}

// Mesmo padrão de nome seguro e pasta de destino do projeto original (salvarPdf em
// painel-emendas.php), adaptado para arquivos/{ano}/{numeroPortaria}/.
function salvarPdfPortaria(string $ano, string $numeroPortaria, array $arquivo): string {
    $pastaSegura = preg_replace('/[^A-Za-z0-9.\-]/', '_', $numeroPortaria);
    $pastaDestino = PASTA_PORTARIAS . '/' . $ano . '/' . $pastaSegura;
    if (!is_dir($pastaDestino)) mkdir($pastaDestino, 0755, true);
    $nomeSeguro = date('YmdHis') . '_' . preg_replace('/[^A-Za-z0-9.\-]/', '_', $arquivo['name']);
    $caminhoDestino = $pastaDestino . '/' . $nomeSeguro;
    move_uploaded_file($arquivo['tmp_name'], $caminhoDestino);
    return 'arquivos/' . $ano . '/' . $pastaSegura . '/' . $nomeSeguro;
}

define('LOG_ACESSO', __DIR__ . '/admin-acesso.log');

function registrarAcesso(string $evento): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconhecido';
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? 'desconhecido', 0, 150);
    $linha = '[' . date('Y-m-d H:i:s') . '] ' . $evento . ' | IP: ' . $ip . ' | UA: ' . $ua . PHP_EOL;
    file_put_contents(LOG_ACESSO, $linha, FILE_APPEND | LOCK_EX);
}

// ─── CSRF ─────────────────────────────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
define('CSRF_TOKEN', $_SESSION['csrf_token']);

function csrfValido(): bool {
    return isset($_POST['csrf_token']) && hash_equals(CSRF_TOKEN, $_POST['csrf_token']);
}

function campoCsrf(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(CSRF_TOKEN) . '">';
}

// ─── Rate limiting do login (5 tentativas / 10 min de bloqueio) ────────────
const LOGIN_MAX_TENTATIVAS = 5;
const LOGIN_BLOQUEIO_SEGUNDOS = 600;

function loginBloqueado(): bool {
    return !empty($_SESSION['login_bloqueado_ate']) && time() < $_SESSION['login_bloqueado_ate'];
}

$erro = '';
$mensagem = '';

if (isset($_POST['acao_login'])) {
    if (loginBloqueado()) {
        $erro = 'Muitas tentativas incorretas. Aguarde alguns minutos e tente novamente.';
        registrarAcesso('LOGIN BLOQUEADO (excesso de tentativas)');
    } elseif (!csrfValido()) {
        $erro = 'Sessão expirada. Recarregue a página e tente novamente.';
    } elseif (password_verify($_POST['senha'] ?? '', ADMIN_HASH)) {
        $_SESSION['admin_portarias_autenticado'] = true;
        unset($_SESSION['login_tentativas'], $_SESSION['login_bloqueado_ate']);
        registrarAcesso('LOGIN bem-sucedido');
    } else {
        $_SESSION['login_tentativas'] = ($_SESSION['login_tentativas'] ?? 0) + 1;
        if ($_SESSION['login_tentativas'] >= LOGIN_MAX_TENTATIVAS) {
            $_SESSION['login_bloqueado_ate'] = time() + LOGIN_BLOQUEIO_SEGUNDOS;
            $_SESSION['login_tentativas'] = 0;
            $erro = 'Muitas tentativas incorretas. Aguarde alguns minutos e tente novamente.';
        } else {
            $erro = 'Senha incorreta.';
        }
        registrarAcesso('TENTATIVA DE LOGIN FALHA');
    }
}

if (isset($_GET['sair'])) {
    unset($_SESSION['admin_portarias_autenticado']);
    header('Location: painel-portarias.php');
    exit;
}

$autenticado = !empty($_SESSION['admin_portarias_autenticado']);

function carregarPortarias(): array {
    if (!file_exists(PORTARIAS_JSON)) return [];
    $dados = json_decode(file_get_contents(PORTARIAS_JSON), true);
    return is_array($dados) ? $dados : [];
}

function salvarPortarias(array $dados): bool {
    return file_put_contents(PORTARIAS_JSON, json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
}

if ($autenticado && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    $acao = $_POST['acao'];
    $ano = $_POST['ano'] ?? '';

    if (!csrfValido()) {
        $erro = 'Sessão expirada. Recarregue a página e tente novamente.';
    } elseif (!in_array($ano, $ANOS_VALIDOS, true)) {
        $erro = 'Ano inválido.';
    } else {
        $dados = carregarPortarias();
        if (!isset($dados[$ano])) $dados[$ano] = [];

        if ($acao === 'criar_portaria') {
            $numeroPortaria = trim($_POST['numeroPortaria'] ?? '');
            if ($numeroPortaria === '') {
                $erro = 'Número da portaria é obrigatório.';
            } else {
                $existe = false;
                foreach ($dados[$ano] as $p) if ($p['numeroPortaria'] === $numeroPortaria) $existe = true;
                if ($existe) {
                    $erro = 'Portaria já cadastrada neste ano.';
                } else {
                    $caminhoArquivo = '';
                    if (isset($_FILES['arquivo']) && $_FILES['arquivo']['error'] !== UPLOAD_ERR_NO_FILE) {
                        $erroUpload = validarUploadPdf($_FILES['arquivo']);
                        if ($erroUpload) {
                            $erro = $erroUpload;
                        } else {
                            $caminhoArquivo = salvarPdfPortaria($ano, $numeroPortaria, $_FILES['arquivo']);
                        }
                    }
                    if (!$erro) {
                        $dados[$ano][] = [
                            'numeroPortaria' => $numeroPortaria,
                            'dataPortaria' => trim($_POST['dataPortaria'] ?? ''),
                            'inicioViagem' => trim($_POST['inicioViagem'] ?? ''),
                            'fimViagem' => trim($_POST['fimViagem'] ?? ''),
                            'qtdDiarias' => trim($_POST['qtdDiarias'] ?? ''),
                            'nome' => trim($_POST['nome'] ?? ''),
                            'cargo' => trim($_POST['cargo'] ?? ''),
                            'motivo' => trim($_POST['motivo'] ?? ''),
                            'destino' => trim($_POST['destino'] ?? ''),
                            'valorTotal' => trim($_POST['valorTotal'] ?? ''),
                            'detalhes' => trim($_POST['detalhes'] ?? ''),
                            'arquivo' => $caminhoArquivo,
                            'dataCriacao' => date('Y-m-d H:i:s'),
                        ];
                        salvarPortarias($dados);
                        $mensagem = 'Portaria cadastrada com sucesso.';
                    }
                }
            }
        }

        if ($acao === 'excluir_portaria') {
            $numeroAlvo = trim($_POST['numero_alvo'] ?? '');
            $confirmacao = trim($_POST['confirmacao_exclusao'] ?? '');
            if ($confirmacao !== $numeroAlvo) {
                $erro = 'Confirmação não confere. Digite o número exato da portaria para excluir.';
            } else {
                $indiceExcluir = null;
                foreach ($dados[$ano] as $idx => $p) {
                    if ($p['numeroPortaria'] === $numeroAlvo) { $indiceExcluir = $idx; break; }
                }
                if ($indiceExcluir === null) {
                    $erro = 'Portaria não encontrada.';
                } else {
                    array_splice($dados[$ano], $indiceExcluir, 1);
                    salvarPortarias($dados);
                    $mensagem = 'Portaria ' . htmlspecialchars($numeroAlvo) . ' excluída com sucesso.';
                }
            }
        }
    }
}

$dadosAtuais = carregarPortarias();

// ─── Aba "Acessos" — logs de login + total de visitas públicas ─────────────
define('VISITAS_ARQUIVO', __DIR__ . '/visitas.txt');
$abaAtiva = $_GET['aba'] ?? 'portarias';

function lerTotalVisitas(): int {
    if (!file_exists(VISITAS_ARQUIVO)) return 0;
    $conteudo = trim((string) file_get_contents(VISITAS_ARQUIVO));
    return ctype_digit($conteudo) ? (int) $conteudo : 0;
}

function lerLogAcessos(int $limite = 300): array {
    if (!file_exists(LOG_ACESSO)) return [];
    $linhas = file(LOG_ACESSO, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($linhas === false) return [];
    $linhas = array_reverse($linhas);
    $linhas = array_slice($linhas, 0, $limite);
    $entradas = [];
    foreach ($linhas as $linha) {
        if (preg_match('/^\[(.*?)\]\s+(.*?)\s+\|\s+IP:\s+(.*?)\s+\|\s+UA:\s+(.*)$/', $linha, $m)) {
            $entradas[] = ['data' => $m[1], 'evento' => $m[2], 'ip' => $m[3], 'ua' => $m[4]];
        }
    }
    return $entradas;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Admin — Portarias de Diárias</title>
<link rel="icon" type="image/png" href="https://portalpmc.com/wp-content/uploads/2026/07/Captura-de-tela-2026-07-03-094002.png">
<link rel="apple-touch-icon" href="https://portalpmc.com/wp-content/uploads/2026/07/Captura-de-tela-2026-07-03-094002.png">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
  * { box-sizing: border-box; }
  body { font-family: 'Segoe UI', Arial, sans-serif; background:#f4f6f4; margin:0; color:#252728; }
  .topo { background:#1a6b2e; color:#fff; padding:16px 24px; display:flex; justify-content:space-between; align-items:center; }
  .topo h1 { font-size:16px; margin:0; }
  .topo a { color:#f5c842; font-size:13px; text-decoration:none; }
  .wrap { max-width:1100px; margin:24px auto; padding:0 16px; }
  .card { background:#fff; border:1px solid #e5e5e5; border-radius:8px; padding:20px; margin-bottom:20px; }
  .card h2 { font-size:15px; margin:0 0 14px; color:#1a6b2e; }
  label { display:block; font-size:12px; font-weight:600; margin:10px 0 4px; color:#515253; }
  input[type=text], input[type=password], select, textarea {
    width:100%; padding:8px 10px; border:1px solid #e5e5e5; border-radius:4px; font-size:14px;
  }
  button { background:#1a6b2e; color:#fff; border:none; padding:10px 18px; border-radius:4px; font-size:14px; cursor:pointer; margin-top:14px; }
  button:hover { background:#155423; }
  button.perigo { background:#dc2626; }
  button.perigo:hover { background:#b91c1c; }
  .erro { background:#fef2f2; color:#dc2626; border:1px solid #fecaca; padding:10px 14px; border-radius:4px; font-size:13px; margin-bottom:14px; }
  .ok { background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0; padding:10px 14px; border-radius:4px; font-size:13px; margin-bottom:14px; }
  table { width:100%; border-collapse:collapse; font-size:13px; margin-top:10px; }
  th, td { text-align:left; padding:8px 10px; border-bottom:1px solid #e5e5e5; vertical-align:top; }
  th { background:#f7f7f8; font-size:11px; text-transform:uppercase; color:#515253; }
  body.tela-login {
    background:
      linear-gradient(rgba(244,246,244,0.88), rgba(244,246,244,0.88)),
      url('https://portalpmc.com/wp-content/uploads/2026/07/Captura-de-tela-2026-07-03-094002.png') center center / 60% no-repeat, #f4f6f4;
  }
  .abas-admin { display:flex; gap:4px; margin-bottom:16px; border-bottom:1px solid #e5e5e5; }
  .abas-admin a {
    padding:10px 18px; font-size:13px; font-weight:700; color:#666; text-decoration:none;
    border-bottom:2px solid transparent; margin-bottom:-1px;
  }
  .abas-admin a:hover { color:#1a6b2e; }
  .abas-admin a.aba-ativa { color:#1a6b2e; border-bottom-color:#1a6b2e; }
  .login-box { max-width:420px; margin:80px auto; }
  .aviso-legal {
    background:#fef2f2; border:1px solid #fecaca; border-left:4px solid #dc2626;
    border-radius:4px; padding:14px 16px; margin-bottom:18px;
    font-size:11.5px; color:#7f1d1d; line-height:1.6;
  }
  .aviso-legal strong { color:#991b1b; }
  .aviso-legal ul { margin:6px 0 0 16px; padding:0; }
</style>
</head>
<body<?= !$autenticado ? ' class="tela-login"' : '' ?>>

<?php if (!$autenticado): ?>
  <div class="wrap login-box">
    <div class="aviso-legal">
      <strong>⚠ ACESSO RESTRITO E MONITORADO</strong>
      <p style="margin-top:6px">
        Esta é uma área de sistema de uso exclusivo de agentes públicos autorizados da Prefeitura Municipal
        de São João da Ponta. Todas as tentativas de acesso — autorizadas ou não — são registradas
        (data/hora, endereço IP e navegador) e podem ser auditadas.
      </p>
      <ul>
        <li>Acesso não autorizado a sistema informatizado é crime, conforme <strong>art. 154-A do Código Penal</strong> (Lei nº 12.737/2012).</li>
        <li>O tratamento de dados aqui realizado segue a <strong>Lei nº 13.709/2018 (LGPD)</strong>.</li>
      </ul>
    </div>
    <div class="card">
      <h2>Acesso Restrito — Portarias de Diárias</h2>
      <?php if ($erro): ?><div class="erro"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
      <form method="post">
        <?= campoCsrf() ?>
        <label for="senha">Senha</label>
        <input type="password" id="senha" name="senha" required autofocus>
        <button type="submit" name="acao_login" value="1">Entrar</button>
      </form>
    </div>
  </div>

<?php else: ?>

  <div class="topo">
    <h1>Admin — Portarias de Diárias de Viagem — São João da Ponta</h1>
    <a href="?sair=1">Sair</a>
  </div>

  <div class="wrap">
    <div class="abas-admin">
      <a href="?" class="<?= $abaAtiva === 'portarias' ? 'aba-ativa' : '' ?>">Portarias</a>
      <a href="?aba=acessos" class="<?= $abaAtiva === 'acessos' ? 'aba-ativa' : '' ?>">Acessos</a>
    </div>

    <?php if ($erro): ?><div class="erro"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
    <?php if ($mensagem): ?><div class="ok"><?= htmlspecialchars($mensagem) ?></div><?php endif; ?>

    <?php if ($abaAtiva === 'acessos'): ?>

    <div class="card">
      <h2>Total de acessos à página pública</h2>
      <p style="font-size:28px;font-weight:700;color:#1a6b2e;margin:6px 0 0">👁 <?= number_format(lerTotalVisitas(), 0, ',', '.') ?></p>
    </div>

    <div class="card">
      <h2>Log de acessos ao admin (últimos <?= count($logs = lerLogAcessos()) ?> registros)</h2>
      <table>
        <tr><th>Data/Hora</th><th>Evento</th><th>IP</th><th>Navegador</th></tr>
        <?php if (empty($logs)): ?>
          <tr><td colspan="4" style="text-align:center;color:#999">Nenhum registro ainda.</td></tr>
        <?php endif; ?>
        <?php foreach ($logs as $l): ?>
          <tr>
            <td style="white-space:nowrap"><?= htmlspecialchars($l['data']) ?></td>
            <td><?= htmlspecialchars($l['evento']) ?></td>
            <td><?= htmlspecialchars($l['ip']) ?></td>
            <td style="font-size:11px;color:#666"><?= htmlspecialchars($l['ua']) ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>

    <?php else: ?>

    <div class="card">
      <h2>Cadastrar nova Portaria de Diária</h2>
      <form method="post" enctype="multipart/form-data">
        <?= campoCsrf() ?>
        <label for="ano-novo">Exercício</label>
        <select id="ano-novo" name="ano" required>
          <?php foreach ($ANOS_VALIDOS as $a): ?>
            <option value="<?= $a ?>" <?= $a === date('Y') ? 'selected' : '' ?>><?= $a ?></option>
          <?php endforeach; ?>
        </select>
        <label for="numero-novo">Número da Portaria</label>
        <input type="text" id="numero-novo" name="numeroPortaria" placeholder="Ex: 001/2026" required>
        <label for="dataportaria-novo">Data da Portaria</label>
        <input type="text" id="dataportaria-novo" name="dataPortaria" placeholder="DD/MM/AAAA" required>
        <label for="inicio-novo">Início da Viagem</label>
        <input type="text" id="inicio-novo" name="inicioViagem" placeholder="DD/MM/AAAA" required>
        <label for="fim-novo">Fim da Viagem</label>
        <input type="text" id="fim-novo" name="fimViagem" placeholder="DD/MM/AAAA" required>
        <label for="qtd-novo">Quantidade de Diárias</label>
        <input type="text" id="qtd-novo" name="qtdDiarias" placeholder="Ex: 2" required>
        <label for="nome-novo">Nome do Servidor/Beneficiário</label>
        <input type="text" id="nome-novo" name="nome" required>
        <label for="cargo-novo">Cargo</label>
        <input type="text" id="cargo-novo" name="cargo" required>
        <label for="motivo-novo">Motivo da Viagem</label>
        <textarea id="motivo-novo" name="motivo" rows="3" required></textarea>
        <label for="destino-novo">Destino</label>
        <input type="text" id="destino-novo" name="destino" required>
        <label for="valor-novo">Valor Total</label>
        <input type="text" id="valor-novo" name="valorTotal" placeholder="Ex: 1.200,00" required>
        <label for="detalhes-novo">Detalhes / Observações (opcional)</label>
        <textarea id="detalhes-novo" name="detalhes" rows="3"></textarea>
        <label for="arquivo-novo">Anexar PDF da Portaria (opcional, máx. 20MB)</label>
        <input type="file" id="arquivo-novo" name="arquivo" accept="application/pdf">
        <button type="submit" name="acao" value="criar_portaria">Cadastrar Portaria</button>
      </form>
    </div>

    <div class="card">
      <h2>Portarias cadastradas</h2>
      <?php foreach ($ANOS_VALIDOS as $a): ?>
        <?php if (!empty($dadosAtuais[$a])): ?>
          <h3 style="font-size:13px;color:#1a6b2e;margin-top:16px;"><?= $a ?></h3>
          <table>
            <tr><th>Portaria</th><th>Nome</th><th>Destino</th><th>Valor Total</th><th>PDF</th><th>Ações</th></tr>
            <tbody>
            <?php foreach ($dadosAtuais[$a] as $p): ?>
              <tr>
                <td><?= htmlspecialchars($p['numeroPortaria']) ?></td>
                <td><?= htmlspecialchars($p['nome']) ?></td>
                <td><?= htmlspecialchars($p['destino']) ?></td>
                <td>R$ <?= htmlspecialchars(formatarMoedaAdmin($p['valorTotal'])) ?></td>
                <td>
                  <?php if (!empty($p['arquivo'])): ?>
                    <a href="<?= htmlspecialchars($p['arquivo']) ?>" target="_blank">Abrir PDF</a>
                  <?php else: ?>
                    <span style="color:#999">Sem PDF</span>
                  <?php endif; ?>
                </td>
                <td>
                  <form method="post" onsubmit="return confirm('Confirma a exclusão definitiva da portaria <?= htmlspecialchars(addslashes($p['numeroPortaria'])) ?>?')" style="display:inline">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="ano" value="<?= htmlspecialchars($a) ?>">
                    <input type="hidden" name="numero_alvo" value="<?= htmlspecialchars($p['numeroPortaria']) ?>">
                    <input type="hidden" name="confirmacao_exclusao" value="<?= htmlspecialchars($p['numeroPortaria']) ?>">
                    <button type="submit" name="acao" value="excluir_portaria" class="perigo" style="padding:5px 12px;font-size:11px;margin-top:0">Deletar</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      <?php endforeach; ?>
      <?php if (empty(array_filter($dadosAtuais))): ?>
        <p style="color:#999;font-size:13px;margin-top:10px">Nenhuma portaria cadastrada ainda.</p>
      <?php endif; ?>
    </div>

    <?php endif; ?>
  </div>

<?php endif; ?>

</body>
</html>
