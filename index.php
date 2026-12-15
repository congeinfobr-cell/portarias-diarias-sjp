<?php
/**
 * Portal Portarias de Diárias de Viagem
 * Desenvolvido por CONGEINFO — congeinfo.br@gmail.com
 * © 2026 CONGEINFO. Todos os direitos reservados.
 * Proibida a reprodução, cópia ou redistribuição sem autorização expressa.
 * Lei nº 9.610/1998 — Lei de Direitos Autorais do Brasil.
 */
$dominios_permitidos = [
    'portalpmc.com',
    'www.portalpmc.com',
    'localhost',
    '127.0.0.1',
];
$host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
if (!in_array($host, $dominios_permitidos, true)) {
    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Acesso Negado</title>'
       . '<style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#f8fafc}'
       . '.box{text-align:center;max-width:480px;padding:40px;border:1px solid #e2e8f0;border-radius:8px}'
       . 'h1{color:#c0392b;font-size:22px}p{color:#64748b;font-size:14px}a{color:#1a6b2e}</style></head><body>'
       . '<div class="box"><h1>&#128683; Acesso Não Autorizado</h1>'
       . '<p>Esta plataforma está licenciada exclusivamente para uso em domínio autorizado.</p>'
       . '<p>Desenvolvida por <strong>CONGEINFO</strong> — '
       . '<a href="https://congeinfo.netlify.app/" target="_blank">congeinfo.netlify.app</a></p>'
       . '<p><small>Para licenciar esta solução para seu município, entre em contato:<br>'
       . '<a href="mailto:congeinfo.br@gmail.com">congeinfo.br@gmail.com</a></small></p>'
       . '</div></body></html>';
    exit;
}

// ─── Contador de acessos (arquivo simples, sem banco) ──────────────────────
define('VISITAS_ARQUIVO', __DIR__ . '/visitas.txt');
function registrarEContarVisita(): int {
    $fp = fopen(VISITAS_ARQUIVO, 'c+');
    if (!$fp) return 0;
    flock($fp, LOCK_EX);
    $conteudo = trim((string) stream_get_contents($fp));
    $total = (ctype_digit($conteudo) ? (int) $conteudo : 0) + 1;
    rewind($fp);
    ftruncate($fp, 0);
    fwrite($fp, (string) $total);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return $total;
}
$totalVisitas = registrarEContarVisita();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<!-- © 2026 CONGEINFO | congeinfo.br@gmail.com | Todos os direitos reservados -->
<!-- Desenvolvido sob medida para Prefeitura Municipal de São João da Ponta - PA -->
<!-- Lei nº 9.610/1998 - Proibida reprodução sem autorização -->
<meta name="author" content="CONGEINFO — congeinfo.br@gmail.com">
<meta name="copyright" content="© 2026 CONGEINFO. Todos os direitos reservados.">
<meta name="generator" content="CONGEINFO Portal Transparência v1.0">
<meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' 'wasm-unsafe-eval' blob: https:; style-src 'self' 'unsafe-inline' https:; img-src 'self' data: blob: https:; font-src 'self' data: blob: https:; connect-src 'self' blob: https:; frame-src https:; worker-src 'self' blob:;">
<title>Portarias de Diárias de Viagem — Prefeitura Municipal de São João da Ponta</title>
<!-- Favicon -->
<link rel="icon" type="image/png" href="https://portalpmc.com/wp-content/uploads/2026/07/Captura-de-tela-2026-07-03-094002.png">
<link rel="apple-touch-icon" href="https://portalpmc.com/wp-content/uploads/2026/07/Captura-de-tela-2026-07-03-094002.png">
<!-- VLibras — Acessibilidade em Libras (Gov. Federal) -->
<script src="https://vlibras.gov.br/app/vlibras-plugin.js"></script>
<!-- SweetAlert2 (base legal) -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Exportação de relatórios: XLSX / PDF (Art. 8º, §3º, II, Lei 12.527/2011) -->
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
<style>
  :root {
    --vermelho:    #c0392b;
    --verde:       #1a6b2e;
    --azul:        #1a3a6b;
    --amarelo:     #d4a017;
    --amarelo-clr: #f5c842;
    --preto:       #252728;
    --cinza:       #515253;
    --borda:       #e5e5e5;
    --bg:          #fff;
    --bg-alt:      #f7f7f8;
    --ok:          #16a34a;
    --ok-bg:       #f0fdf4;
    --atencao:     #ca8a04;
    --atencao-bg:  #fefce8;
    --critico:     #dc2626;
    --critico-bg:  #fef2f2;
  }

  /* ── BARRA DE ACESSIBILIDADE ─────────────────── */
  #barra-acessibilidade {
    background: #1a2a1a;
    border-bottom: 1px solid #2d4a2d;
    position: fixed;
    top: 0; left: 0; right: 0;
    z-index: 1002;
  }

  .acesso-linha-topo {
    display: flex; align-items: center;
    padding: 0 16px; height: 36px; gap: 4px;
    overflow-x: auto; flex-wrap: nowrap;
  }
  .acesso-linha-topo::-webkit-scrollbar { height: 2px; }
  .acesso-linha-topo::-webkit-scrollbar-thumb { background: #2d4a2d; }

  .acesso-painel {
    display: flex; align-items: center; gap: 4px; flex-wrap: nowrap;
  }
  @media (max-width: 768px) {
    .acesso-linha-topo { justify-content: space-between; }
    .acesso-painel { display: none; flex-direction: column; align-items: flex-start;
      padding: 10px 16px 12px; gap: 8px; background: #1a2a1a; flex-wrap: wrap; }
    .acesso-painel.aberto { display: flex; }
    .acesso-sep { display: none; }
    .acesso-grupo { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
    #btn-toggle-acesso { display: flex !important; }
  }

  #btn-toggle-acesso {
    display: none;
    align-items: center; gap: 6px;
    background: transparent; border: 1px solid #3d6a3d;
    color: #7ab87a; padding: 4px 10px; border-radius: 2px;
    font-size: 10px; font-weight: 700; letter-spacing: 0.08em;
    cursor: pointer; flex-shrink: 0;
  }

  .acesso-label {
    font-size: 10px; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase; color: #7ab87a;
    white-space: nowrap; margin-right: 2px; flex-shrink: 0;
  }
  .acesso-sep {
    width: 1px; height: 18px; background: #2d4a2d; margin: 0 4px; flex-shrink: 0;
  }
  .acesso-btn {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 10px;
    font-size: 10px; font-weight: 600; letter-spacing: 0.06em;
    color: #ccc; background: transparent;
    border: 1px solid transparent; border-radius: 2px;
    cursor: pointer; white-space: nowrap; flex-shrink: 0;
    transition: background 0.2s, color 0.2s, border-color 0.2s;
    line-height: 1;
  }
  .acesso-btn:hover { background: rgba(255,255,255,0.08); border-color: #3d6a3d; color: #fff; }
  .acesso-btn.ativo { border-color: #7ab87a; color: #7ab87a; background: rgba(122,184,122,0.1); }
  .acesso-btn .icone { font-size: 13px; }

  /* ── MODOS DE ACESSIBILIDADE ─────────────────── */

  body.modo-contraste {
    background: #000 !important;
    color: #ff0 !important;
  }
  body.modo-contraste header,
  body.modo-contraste .alerta-section,
  body.modo-contraste .main { background: #000 !important; color: #ff0 !important; }
  body.modo-contraste a { color: #0ff !important; }
  body.modo-contraste .faixa-info { background: #000 !important; }
  body.modo-contraste * { border-color: #ff0 !important; }
  body.modo-contraste .tab-btn { color: #ff0 !important; }
  body.modo-contraste .tab-btn.active { color: #ff0 !important; border-bottom-color: #ff0 !important; }

  body.modo-baixavisao { font-size: 18px !important; }
  body.modo-baixavisao .tab-btn { font-size: 15px !important; padding: 12px 20px !important; }
  body.modo-baixavisao .header-titles .sistema { font-size: 26px !important; }
  body.modo-baixavisao .header-desc { font-size: 14px !important; }

  body.modo-tea { background: #f5f5f0 !important; }
  body.modo-tea header,
  body.modo-tea .faixa-info { background: #2d5a3d !important; }
  body.modo-tea * { animation: none !important; transition: none !important; }
  body.modo-tea .fade-in { opacity: 1 !important; transform: none !important; }
  body.modo-tea .info-section { background: #3a5a3a !important; }

  @import url('https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap');
  body.modo-dislexia {
    font-family: 'Open Sans', Arial, sans-serif !important;
    letter-spacing: 0.05em !important;
    word-spacing: 0.15em !important;
    line-height: 1.9 !important;
  }
  body.modo-dislexia p, body.modo-dislexia li, body.modo-dislexia td {
    font-size: 15px !important;
  }

  *:focus-visible {
    outline: 3px solid #f5c842 !important;
    outline-offset: 2px !important;
  }

  #pular-conteudo {
    position: absolute; top: -100px; left: 8px;
    background: #f5c842; color: #252728;
    padding: 8px 16px; font-size: 13px; font-weight: 700;
    border-radius: 2px; z-index: 9999;
    transition: top 0.2s;
    text-decoration: none;
  }
  #pular-conteudo:focus { top: 8px; }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    padding-top: 36px;
    font-family: -apple-system, 'Segoe UI', 'PingFang SC', sans-serif;
    color: var(--preto);
    background: var(--bg);
    font-size: 14px;
    line-height: 1.7;
  }

  /* ── HEADER ─────────────────────────────────── */
  /* sticky em vez de fixed: a altura varia (celular, baixa visão) e o conteúdo não precisa de compensação manual */
  header {
    position: sticky; top: 36px; z-index: 999;
    background: linear-gradient(135deg, #0d2b0d 0%, #1a6b2e 35%, #1a3a6b 70%, #0d1b3a 100%);
    padding: 10px 32px;
    transition: box-shadow 0.3s;
  }
  header.scrolled { box-shadow: 0 2px 12px rgba(0,0,0,0.25); }

  .header-inner {
    width: 100%; max-width: 1440px; margin: 0 auto;
    display: flex; align-items: center; gap: 16px;
  }

  .header-brasao {
    height: 58px; width: auto; flex-shrink: 0;
    background: #fff; border-radius: 4px; padding: 2px;
  }

  .header-titles { display: flex; flex-direction: column; line-height: 1.25; min-width: 0; }
  .header-titles .mun {
    font-size: 10px; font-weight: 700; letter-spacing: 0.12em;
    text-transform: uppercase; color: var(--amarelo-clr);
  }
  .header-titles .sistema { font-size: 22px; font-weight: 700; color: #fff; }
  .header-titles .sistema span { color: var(--amarelo-clr); }
  .header-desc {
    font-size: 11.5px; line-height: 1.45; color: rgba(255,255,255,0.8); max-width: 640px;
  }

  .header-acoes {
    margin-left: auto; flex-shrink: 0;
    display: flex; flex-direction: column; align-items: flex-end; gap: 8px;
  }

  .header-badge {
    padding: 4px 12px;
    font-size: 10px; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase;
    background: var(--verde); color: #fff;
    border-radius: 2px;
    text-decoration: none; cursor: pointer; transition: background 0.15s;
  }
  .header-badge:hover { background: var(--verde-escuro, #155423); }

  .header-restrito {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 4px 10px;
    font-size: 10px; font-weight: 700; letter-spacing: 0.06em;
    text-transform: uppercase;
    color: rgba(255,255,255,0.8); border: 1px solid rgba(255,255,255,0.35); border-radius: 2px;
    text-decoration: none;
  }
  .header-restrito:hover { color: #fff; border-color: #fff; }

  .info-chips { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
  .info-chip {
    padding: 3px 10px;
    font-size: 9.5px; font-weight: 700; letter-spacing: 0.08em;
    text-transform: uppercase;
    border: 1px solid rgba(255,255,255,0.3);
    color: rgba(255,255,255,0.88); border-radius: 2px;
  }
  .info-chip.destaque { background: var(--amarelo); color: #252728; border-color: var(--amarelo); }

  /* No celular a descrição e os selos saem do cabeçalho fixo e rolam com a página */
  .faixa-info { display: none; background: #1a4a2a; padding: 12px 16px; }
  .faixa-info .info-chips { justify-content: flex-start; margin-top: 10px; }

  /* ── ALERTAS ─────────────────────────────────── */
  .alerta-section {
    background: var(--bg-alt);
    padding: 12px 32px;
    border-bottom: 1px solid var(--borda);
  }
  .alerta-inner { max-width: 1440px; margin: 0 auto; }
  .alerta-box {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 16px 20px;
    border: 1px solid var(--borda);
    border-left: 5px solid var(--verde);
    background: var(--ok-bg);
    border-radius: 2px;
  }
  .alerta-icon { font-size: 18px; flex-shrink: 0; margin-top: 2px; }
  .alerta-box p { font-size: 12px; color: var(--cinza); line-height: 1.6; }
  .alerta-box strong { color: var(--preto); }

  /* ── MAIN CONTENT ────────────────────────────── */
  .main { max-width: 1440px; margin: 0 auto; padding: 24px 32px 80px; }

  .filtro-label {
    font-size: 10px; font-weight: 700; color: #999;
    text-transform: uppercase; letter-spacing: 0.1em;
    margin-bottom: 12px;
  }

  /* ── PORTARIAS DE DIÁRIAS ── */
  .ano-chips { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 28px; }
  .ano-chip {
    padding: 8px 18px; border: 1px solid var(--borda); border-radius: 20px;
    background: #fff; font-size: 13px; font-weight: 700; color: var(--cinza);
    cursor: pointer; transition: all 0.18s ease; box-shadow: 0 1px 2px rgba(0,0,0,0.04);
  }
  .ano-chip:hover { border-color: var(--verde); color: var(--verde); transform: translateY(-1px); box-shadow: 0 3px 8px rgba(26,107,46,0.15); }
  .ano-chip.active { background: var(--verde); border-color: var(--verde); color: #fff; box-shadow: 0 3px 10px rgba(26,107,46,0.25); }

  .processos-tabela-wrap {
    overflow-x: auto; border: 1px solid var(--borda); border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
  }
  table.processos-tabela { width: 100%; border-collapse: collapse; font-size: 13px; }
  table.processos-tabela th {
    background: var(--verde); color: #fff; text-align: left;
    padding: 13px 16px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em;
    white-space: nowrap;
  }
  table.processos-tabela td { padding: 13px 16px; border-bottom: 1px solid var(--borda); white-space: nowrap; }
  table.processos-tabela tr:last-child td { border-bottom: none; }
  table.processos-tabela tbody tr { transition: background 0.15s; }
  table.processos-tabela tbody tr:nth-child(even) { background: var(--bg-alt); }
  table.processos-tabela tbody tr:hover { background: #eaf6ec; }
  table.processos-tabela .num-processo { color: var(--azul); font-weight: 700; }
  table.processos-tabela tr.linha-clicavel { cursor: pointer; }
  .btn-detalhes {
    padding: 6px 14px; font-size: 11px; font-weight: 700; letter-spacing: 0.04em;
    background: var(--verde); color: #fff; border: none; border-radius: 4px; cursor: pointer;
  }
  .btn-detalhes:hover { background: #155423; }

  /* Coluna de ação (Detalhes/Deletar) fixa na borda direita — evita sumir com scroll horizontal */
  table.processos-tabela th:last-child,
  table.processos-tabela td:last-child {
    position: sticky; right: 0; z-index: 4;
    box-shadow: -4px 0 6px -4px rgba(0,0,0,0.15);
  }
  table.processos-tabela th:last-child { background: var(--verde); z-index: 6; }
  table.processos-tabela td:last-child { background: var(--bg); }
  table.processos-tabela tbody tr:nth-child(even) td:last-child { background: var(--bg-alt); }
  table.processos-tabela tbody tr:hover td:last-child { background: #eaf6ec; }

  /* Botão Voltar ao Topo */
  .btn-topo {
    position: fixed; right: 24px; bottom: 24px; z-index: 900;
    width: 46px; height: 46px; border-radius: 50%; border: none;
    background: var(--verde); color: #fff; font-size: 20px; cursor: pointer;
    box-shadow: 0 4px 14px rgba(0,0,0,0.25);
    display: flex; align-items: center; justify-content: center;
    opacity: 0; pointer-events: none; transform: translateY(10px);
    transition: opacity 0.25s, transform 0.25s, background 0.15s;
  }
  .btn-topo.visivel { opacity: 1; pointer-events: auto; transform: translateY(0); }
  .btn-topo:hover { background: #155423; }
  @media (max-width: 768px) {
    .btn-topo { right: 16px; bottom: 16px; width: 42px; height: 42px; font-size: 18px; }
  }

  .aviso-sem-julgamento {
    background: var(--atencao-bg); border: 1px solid #fde68a; border-radius: 10px;
    padding: 28px; text-align: center; color: #92400e; font-size: 14px; font-weight: 600;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
  }

  /* ── AGRUPAMENTO MENSAL (IN nº 11/2021/TCMPA — Despesas com Diárias, peso 3) ── */
  .mes-secao { margin-bottom: 24px; }
  .mes-secao:last-child { margin-bottom: 0; }
  .mes-titulo {
    font-size: 13px; font-weight: 700; color: var(--verde);
    text-transform: uppercase; letter-spacing: 0.06em;
    margin-bottom: 10px; padding-bottom: 6px;
    border-bottom: 2px solid var(--verde);
  }
  .aviso-mes-vazio {
    padding: 14px 18px; font-size: 12.5px; font-weight: 500;
    text-align: left;
  }
  .aviso-mes-pendente {
    background: var(--atencao-bg); border: 1px solid #fde68a; border-radius: 10px;
    color: #92400e; box-shadow: 0 2px 8px rgba(0,0,0,0.04);
  }

  /* Índice de meses — rolagem suave até a seção (UX) */
  .indice-meses {
    display: flex; flex-wrap: wrap; gap: 6px;
    margin-bottom: 22px; padding: 12px; background: var(--bg-alt);
    border: 1px solid var(--borda); border-radius: 8px;
  }
  .indice-mes-item {
    padding: 6px 12px; font-size: 11px; font-weight: 700; letter-spacing: 0.03em;
    text-transform: uppercase; border: 1px solid var(--borda); border-radius: 20px;
    background: var(--bg); color: var(--cinza); cursor: pointer;
    transition: background 0.15s, color 0.15s, border-color 0.15s, transform 0.15s;
  }
  .indice-mes-item:hover { transform: translateY(-1px); border-color: var(--verde); color: var(--verde); }
  .indice-mes-item.com-dados { background: var(--verde); color: #fff; border-color: var(--verde); }
  .indice-mes-item.com-dados:hover { background: #155423; color: #fff; }

  .busca-processos { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
  .busca-processos input {
    flex: 1; min-width: 220px; padding: 11px 14px; border: 1px solid var(--borda);
    border-radius: 6px; font-size: 13px; transition: border-color 0.15s, box-shadow 0.15s;
  }
  .busca-processos input:focus {
    outline: none; border-color: var(--verde);
    box-shadow: 0 0 0 3px rgba(26,107,46,0.12);
  }

  /* ── PAINEL DE BUSCA AVANÇADA ─────────────────── */
  .busca-titulo {
    font-size: 10px; font-weight: 700; color: #1a6b2e;
    text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 12px;
  }
  .painel-filtros {
    background: #fff; border: 1px solid var(--borda); border-radius: 10px;
    padding: 22px 24px; margin-bottom: 28px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
  }
  .filtros-grade {
    display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px 20px;
    margin-bottom: 14px;
  }
  @media (max-width: 900px) { .filtros-grade { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 560px) { .filtros-grade { grid-template-columns: 1fr; } }
  .filtro-campo label {
    display: block; font-size: 12px; font-weight: 700; color: var(--preto);
    margin-bottom: 6px;
  }
  .filtro-campo input {
    width: 100%; padding: 9px 4px; border: none; border-bottom: 2px solid var(--borda);
    background: transparent; font-size: 13px; color: var(--preto);
    transition: border-color 0.15s;
  }
  .filtro-campo input::placeholder { color: #aaa; }
  .filtro-campo input:focus {
    outline: none; border-bottom-color: var(--verde);
  }
  .filtros-acoes { display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; align-items: center; }
  .btn-filtro-primario, .btn-filtro-secundario {
    padding: 10px 26px; font-size: 13px; font-weight: 700; border-radius: 6px;
    cursor: pointer; transition: background 0.15s, border-color 0.15s;
  }
  .btn-filtro-primario {
    background: var(--azul); color: #fff; border: 1px solid var(--azul);
  }
  .btn-filtro-primario:hover { background: #12294f; }
  .btn-filtro-secundario {
    background: #fff; color: var(--azul); border: 1px solid var(--borda);
  }
  .btn-filtro-secundario:hover { border-color: var(--azul); }
  .exportar-wrap { position: relative; }
  .exportar-menu {
    position: absolute; top: calc(100% + 6px); left: 50%; transform: translateX(-50%);
    background: #fff; border: 1px solid var(--borda); border-radius: 8px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.15); padding: 10px; z-index: 20;
    display: flex; gap: 8px;
  }
  .exportar-menu button {
    padding: 8px 12px; font-size: 12px; font-weight: 700; border-radius: 4px;
    border: 1px solid var(--borda); background: var(--bg-alt); cursor: pointer;
  }
  .exportar-menu button:hover { background: #eee; }
  .btn-info-legal {
    display: inline-flex; align-items: center; justify-content: center;
    width: 18px; height: 18px; margin-left: 6px; padding: 0;
    border: 1px solid var(--verde); border-radius: 50%; background: #fff;
    color: var(--verde); font-size: 11px; font-weight: 700; cursor: pointer; vertical-align: middle;
  }
  .btn-info-legal:hover { background: var(--verde); color: #fff; }

  /* ── MODAL DETALHES ─────────────────────────── */
  .modal-overlay {
    display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.55);
    z-index: 2000; align-items: center; justify-content: center; padding: 20px;
  }
  .modal-overlay.aberto { display: flex; }
  .modal-box {
    background: #fff; border-radius: 10px; max-width: 640px; width: 100%;
    max-height: 85vh; overflow-y: auto; padding: 0;
  }
  .modal-topo {
    background: #1a6b2e; color: #fff; padding: 16px 22px; border-radius: 10px 10px 0 0;
    display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0;
  }
  .modal-topo h3 { margin: 0; font-size: 15px; }
  .modal-fechar {
    background: transparent; border: none; color: #fff; font-size: 20px; cursor: pointer;
    margin: 0; padding: 0; line-height: 1;
  }
  .modal-corpo { padding: 20px 22px; font-size: 13px; line-height: 1.8; color: #333; }
  .modal-corpo p { margin-bottom: 8px; }
  .modal-corpo strong { color: #1a6b2e; }
  .btn-pdf-portaria {
    display: inline-block; margin-top: 12px; background: #1a3a6b; color: #fff;
    padding: 8px 16px; border-radius: 4px; font-size: 12px; font-weight: 700; text-decoration: none;
  }

  /* ── INFO TECNICA ────────────────────────────── */
  .info-section {
    background: var(--preto);
    padding: 60px 32px;
    margin-top: 60px;
  }
  .info-inner {
    max-width: 1440px; margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 32px;
  }
  .info-bloco h4 {
    font-size: 10px; font-weight: 700; letter-spacing: 0.12em;
    text-transform: uppercase; color: var(--amarelo-clr);
    margin-bottom: 10px;
  }
  .info-bloco p, .info-bloco li {
    font-size: 12px; color: #bbb; line-height: 1.7;
  }
  .info-bloco ul { padding-left: 16px; }
  .info-bloco li { margin-bottom: 4px; }
  .info-bloco li a { color: var(--amarelo-clr); text-decoration: none; }
  .info-bloco li a:hover { text-decoration: underline; }

  /* ── FOOTER ──────────────────────────────────── */
  footer {
    background: #1a1a1a; color: #ccc;
    padding: 40px 32px 28px;
    border-top: 1px solid #333;
  }
  .footer-inner {
    max-width: 1440px; margin: 0 auto;
    display: flex; align-items: flex-start; justify-content: space-between;
    flex-wrap: wrap; gap: 24px;
  }
  .footer-left { max-width: 380px; }
  .footer-mun {
    font-size: 12px; font-weight: 700; letter-spacing: 0.08em;
    text-transform: uppercase; color: #fff; margin-bottom: 6px;
  }
  .footer-desc { font-size: 11px; color: #777; line-height: 1.6; }
  .footer-right { text-align: right; }
  .footer-label {
    font-size: 10px; color: #2ecc71; letter-spacing: 0.08em;
    text-transform: uppercase; margin-bottom: 4px; font-weight: 700;
  }
  .footer-tcm {
    font-size: 12px; color: var(--amarelo-clr); font-weight: 600;
  }
  .footer-copy {
    font-size: 10px; color: var(--amarelo-clr);
    margin-top: 28px; padding-top: 20px;
    border-top: 1px solid #2a2a2a;
    text-align: center;
    max-width: 1440px; margin: 20px auto 0;
  }
  .footer-acessos { color: #2ecc71; font-weight: 700; }

  /* ── FADE-IN ─────────────────────────────────── */
  .fade-in { opacity:0; transform:translateY(20px); transition: opacity 0.55s, transform 0.55s; }
  .fade-in.visible { opacity:1; transform:translateY(0); }

  /* ── RESPONSIVO ──────────────────────────────── */
  @media (max-width: 1200px) {
    .header-desc, .header-acoes .info-chips { display: none; }
    .faixa-info { display: block; }
  }
  @media (max-width: 768px) {
    header { padding: 8px 16px; }
    .header-brasao { height: 44px; }
    .header-titles .mun { font-size: 9px; letter-spacing: 0.06em; }
    .header-titles .sistema { font-size: 16px; }
    .main { padding: 20px 16px 60px; }
    .info-section { padding: 40px 16px; }
    footer { padding: 32px 16px 20px; }
    .footer-right { text-align: left; }
    .footer-inner { flex-direction: column; }
  }
  @media (max-width: 480px) {
    .header-titles .sistema { font-size: 14px; }
    .header-badge, .header-restrito { display: none; }
  }
</style>
</head>
<body>

<!-- Pular para conteúdo (acessibilidade teclado) -->
<a id="pular-conteudo" href="#conteudo-principal">Pular para o conteúdo principal</a>

<!-- VLibras widget -->
<div vw class="enabled">
  <div vw-access-button class="active"></div>
  <div vw-plugin-wrapper><div class="vw-plugin-top-wrapper"></div></div>
</div>

<!-- ── BARRA DE ACESSIBILIDADE ── -->
<div id="barra-acessibilidade" role="navigation" aria-label="Ferramentas de acessibilidade">
  <div class="acesso-linha-topo">
    <span class="acesso-label">♿ Acessibilidade</span>

    <button id="btn-toggle-acesso" onclick="togglePainelAcesso()" aria-expanded="false" aria-controls="painel-acesso">
      ☰ Opções
    </button>

    <div class="acesso-painel" id="painel-acesso">

      <div class="acesso-grupo">
        <span class="acesso-label" style="font-size:9px">Fonte:</span>
        <button class="acesso-btn" id="btn-fonte-menos" onclick="ajustarFonte(-1)" aria-label="Diminuir fonte" title="Diminuir fonte (Ctrl+-)">A−</button>
        <button class="acesso-btn" id="btn-fonte-orig"  onclick="ajustarFonte(0)"  aria-label="Fonte original" title="Restaurar fonte (Ctrl+0)">A</button>
        <button class="acesso-btn" id="btn-fonte-mais"  onclick="ajustarFonte(1)"  aria-label="Aumentar fonte" title="Aumentar fonte (Ctrl++)">A+</button>
      </div>

      <div class="acesso-sep" aria-hidden="true"></div>

      <div class="acesso-grupo">
        <button class="acesso-btn" id="btn-contraste"  onclick="alternarModo('contraste','btn-contraste')"   aria-pressed="false" title="Alto contraste">◑ Contraste</button>
        <button class="acesso-btn" id="btn-baixavisao" onclick="alternarModo('baixavisao','btn-baixavisao')" aria-pressed="false" title="Texto ampliado">👁 Baixa Visão</button>
        <button class="acesso-btn" id="btn-tea"        onclick="alternarModo('tea','btn-tea')"               aria-pressed="false" title="Reduz estímulos visuais">🧩 TEA</button>
        <button class="acesso-btn" id="btn-dislexia"   onclick="alternarModo('dislexia','btn-dislexia')"     aria-pressed="false" title="Fonte e espaçamento para dislexia">📖 Dislexia</button>
      </div>

      <div class="acesso-sep" aria-hidden="true"></div>

      <div class="acesso-grupo">
        <span class="acesso-label" style="font-size:9px">Cores:</span>
        <button class="acesso-btn" id="btn-proto" onclick="alternarDaltonismo('proto')" aria-label="Filtro protanopia">Protanopia</button>
        <button class="acesso-btn" id="btn-deut"  onclick="alternarDaltonismo('deut')"  aria-label="Filtro deuteranopia">Deuteranopia</button>
        <button class="acesso-btn" id="btn-trit"  onclick="alternarDaltonismo('trit')"  aria-label="Filtro tritanopia">Tritanopia</button>
        <button class="acesso-btn ativo" id="btn-dalton-off" onclick="alternarDaltonismo('off')" aria-label="Cores normais">Normal</button>
      </div>

    </div><!-- /painel-acesso -->
  </div><!-- /acesso-linha-topo -->
</div>

<!-- Filtros SVG para daltonismo (invisíveis) -->
<svg style="position:absolute;width:0;height:0" aria-hidden="true">
  <defs>
    <filter id="filtro-proto">
      <feColorMatrix type="matrix" values="0.567,0.433,0,0,0 0.558,0.442,0,0,0 0,0.242,0.758,0,0 0,0,0,1,0"/>
    </filter>
    <filter id="filtro-deut">
      <feColorMatrix type="matrix" values="0.625,0.375,0,0,0 0.7,0.3,0,0,0 0,0.3,0.7,0,0 0,0,0,1,0"/>
    </filter>
    <filter id="filtro-trit">
      <feColorMatrix type="matrix" values="0.95,0.05,0,0,0 0,0.433,0.567,0,0 0,0.475,0.525,0,0 0,0,0,1,0"/>
    </filter>
  </defs>
</svg>

<!-- ── HEADER ── -->
<header id="header">
  <div class="header-inner">
    <img class="header-brasao"
         src="https://portalpmc.com/wp-content/uploads/2026/07/Captura-de-tela-2026-07-03-094002.png"
         alt="Brasão da Prefeitura Municipal de São João da Ponta">
    <div class="header-titles">
      <span class="mun">Prefeitura Municipal de São João da Ponta — PA · Portal da Transparência</span>
      <h1 class="sistema">Portarias de <span>Diárias de Viagem</span></h1>
      <p class="header-desc">Portarias que autorizam o pagamento de diárias de viagem a servidores da Prefeitura Municipal de São João da Ponta, organizadas por exercício, com os respectivos dados de viagem, valores e documentos comprobatórios, em cumprimento à Lei de Acesso à Informação.</p>
    </div>
    <div class="header-acoes">
      <a href="painel-portarias.php" class="header-restrito" title="Área restrita — acesso da administração municipal">🔒 Restrito</a>
      <div class="info-chips">
        <span class="info-chip destaque">Lei nº 12.527/2011 — LAI</span>
        <span class="info-chip">Portal da Transparência Municipal</span>
        <span class="info-chip">Exercícios 2024–2028</span>
      </div>
    </div>
  </div>
</header>

<div class="faixa-info">
  <p class="header-desc" style="display:block">Portarias que autorizam o pagamento de diárias de viagem a servidores da Prefeitura Municipal de São João da Ponta, organizadas por exercício, com os respectivos dados de viagem, valores e documentos comprobatórios, em cumprimento à Lei de Acesso à Informação.</p>
  <div class="info-chips">
        <span class="info-chip destaque">Lei nº 12.527/2011 — LAI</span>
        <span class="info-chip">Portal da Transparência Municipal</span>
        <span class="info-chip">Exercícios 2024–2028</span>
      </div>
</div>

<!-- ── ALERTA ── -->
<div class="alerta-section">
  <div class="alerta-inner">
    <div class="alerta-box">
      <span class="alerta-icon">⚖️</span>
      <p>
        <strong>Base própria de acompanhamento das Portarias de Diárias de Viagem.</strong>
        As portarias abaixo são disponibilizadas conforme cadastradas pela administração municipal,
        em cumprimento à Lei de Acesso à Informação (Lei nº 12.527/2011).
      </p>
    </div>
  </div>
</div>

<!-- ── CONTEÚDO PRINCIPAL ── -->
<main class="main" id="conteudo-principal" tabindex="-1">

  <p class="filtro-label">Selecione o Exercício</p>
  <div class="ano-chips" id="ano-chips-portarias"></div>

  <div class="painel-filtros">
    <p class="busca-titulo">Busca Avançada
      <button type="button" class="btn-info-legal" onclick="mostrarBaseLegal('busca')" aria-label="Base legal da busca avançada" title="Base legal">❓</button>
    </p>
    <div class="filtros-grade">
      <div class="filtro-campo">
        <label for="filtro-ano">Ano</label>
        <input type="text" id="filtro-ano" placeholder="Ex.: 2026" inputmode="numeric">
      </div>
      <div class="filtro-campo">
        <label for="filtro-numero">Número da Portaria</label>
        <input type="text" id="filtro-numero" placeholder="Ex.: 001/2026">
      </div>
      <div class="filtro-campo">
        <label for="filtro-nome">Nome do Servidor</label>
        <input type="text" id="filtro-nome" placeholder="Ex.: João da Silva">
      </div>
      <div class="filtro-campo">
        <label for="filtro-cargo">Cargo</label>
        <input type="text" id="filtro-cargo" placeholder="Ex.: Motorista">
      </div>
      <div class="filtro-campo">
        <label for="filtro-destino">Destino</label>
        <input type="text" id="filtro-destino" placeholder="Ex.: Belém - PA">
      </div>
      <div class="filtro-campo">
        <label for="filtro-motivo">Motivo da Viagem</label>
        <input type="text" id="filtro-motivo" placeholder="Ex.: Reunião administrativa">
      </div>
      <div class="filtro-campo">
        <label for="filtro-inicio-viagem">Início da Viagem</label>
        <input type="date" id="filtro-inicio-viagem">
      </div>
      <div class="filtro-campo">
        <label for="filtro-fim-viagem">Fim da Viagem</label>
        <input type="date" id="filtro-fim-viagem">
      </div>
      <div class="filtro-campo">
        <label for="filtro-valor-min">Valor Total — De</label>
        <input type="text" id="filtro-valor-min" placeholder="Ex.: R$ 500,00" inputmode="decimal">
      </div>
      <div class="filtro-campo">
        <label for="filtro-valor-max">Valor Total — Até</label>
        <input type="text" id="filtro-valor-max" placeholder="Ex.: R$ 5.000,00" inputmode="decimal">
      </div>
      <div class="filtro-campo">
        <label for="filtro-qtd-min">Quantidade de Diárias — De</label>
        <input type="text" id="filtro-qtd-min" placeholder="Ex.: 1" inputmode="numeric">
      </div>
      <div class="filtro-campo">
        <label for="filtro-qtd-max">Quantidade de Diárias — Até</label>
        <input type="text" id="filtro-qtd-max" placeholder="Ex.: 10" inputmode="numeric">
      </div>
      <div class="filtro-campo">
        <label for="filtro-data-de">Data da Portaria — De</label>
        <input type="date" id="filtro-data-de">
      </div>
      <div class="filtro-campo">
        <label for="filtro-data-ate">Data da Portaria — Até</label>
        <input type="date" id="filtro-data-ate">
      </div>
    </div>
    <div class="filtros-acoes">
      <button type="button" class="btn-filtro-secundario" onclick="limparFiltrosPortarias()">Limpar</button>
      <button type="button" class="btn-filtro-primario" onclick="pesquisarPortarias()">Pesquisar</button>
      <div class="exportar-wrap">
        <button type="button" class="btn-filtro-secundario" onclick="alternarMenuExportar()">⭳ Exportar Dados</button>
        <button type="button" class="btn-info-legal" onclick="mostrarBaseLegal('exportar')" aria-label="Base legal da exportação de dados" title="Base legal" style="margin-left:4px">❓</button>
        <div class="exportar-menu" id="exportar-menu" style="display:none">
          <button type="button" onclick="exportarDados('xlsx')">XLSX</button>
          <button type="button" onclick="exportarDados('txt')">TXT</button>
          <button type="button" onclick="exportarDados('csv')">CSV</button>
          <button type="button" onclick="exportarDados('pdf')">PDF</button>
        </div>
      </div>
    </div>
  </div>

  <div id="area-tabela-portarias">
    <!-- preenchido via JS -->
  </div>

</main>

<!-- ── MODAL DETALHES ── -->
<div class="modal-overlay" id="modal-detalhes" role="dialog" aria-modal="true" aria-labelledby="modal-detalhes-titulo">
  <div class="modal-box">
    <div class="modal-topo">
      <h3 id="modal-detalhes-titulo">Detalhes da Portaria</h3>
      <button class="modal-fechar" onclick="fecharModalDetalhes()" aria-label="Fechar">&times;</button>
    </div>
    <div class="modal-corpo" id="modal-detalhes-corpo"></div>
  </div>
</div>

<!-- ── INFO TÉCNICA ── -->
<section class="info-section fade-in">
  <div class="info-inner">
    <div class="info-bloco">
      <h4>Sobre as Portarias</h4>
      <ul>
        <li>Autorização de diárias de viagem a servidores municipais</li>
        <li>Um registro por portaria/viagem</li>
        <li>Documentos comprobatórios anexados conforme disponibilizados</li>
      </ul>
    </div>
    <div class="info-bloco">
      <h4>Órgão Responsável</h4>
      <ul>
        <li>Prefeitura Municipal de São João da Ponta</li>
        <li>Secretaria Municipal de Administração</li>
      </ul>
    </div>
    <div class="info-bloco">
      <h4>Base Legal</h4>
      <ul>
        <li>Lei nº 12.527/2011 — Lei de Acesso à Informação</li>
        <li>LC nº 101/2000 — Lei de Responsabilidade Fiscal</li>
        <li>Decreto Municipal de Transparência</li>
      </ul>
    </div>
    <div class="info-bloco">
      <h4>Contato</h4>
      <p>Prefeitura Municipal de São João da Ponta<br>
      Secretaria Municipal de Administração<br>
      Av. Principal, s/n — Centro<br>
      São João da Ponta — PA<br>
      CEP: 68.795-000<br><br>
      <strong style="color:var(--amarelo-clr)">E-SIC disponível no Portal da Transparência</strong></p>
    </div>
    <div class="info-bloco">
      <h4>Transparência "PSJP"</h4>
      <ul>
        <li><a href="https://portalpmc.com/CTJ-SJP/index.php" target="_blank" rel="noopener noreferrer">Contas Transitadas e Julgadas</a></li>
        <li><a href="https://portalpmc.com/EmendasParlamentares-sjp/index.php" target="_blank" rel="noopener noreferrer">Emendas Parlamentares</a></li>
        <li><a href="https://portalpmc.com/farmasaude.sjp/transparencia.html" target="_blank" rel="noopener noreferrer">Farmácia da Saúde</a></li>
        <li><a href="https://portalpmc.com/SerieHist-folha2023-2024-SJP/" target="_blank" rel="noopener noreferrer">Série Histórica da Folha de Pagamento</a></li>
      </ul>
    </div>
  </div>
</section>

<!-- ── FOOTER ── -->
<footer>
  <div class="footer-inner">
    <div class="footer-left">
      <div class="footer-mun">Prefeitura Municipal de São João da Ponta</div>
      <div class="footer-desc">
        Portal da Transparência — Portarias de Diárias de Viagem, disponibilizadas em cumprimento
        à Lei de Acesso à Informação.
      </div>
    </div>
    <div class="footer-right">
      <div class="footer-label">Fiscalização</div>
      <div class="footer-tcm">Tribunal de Contas dos Municípios do Pará — TCM-PA</div>
      <div class="footer-label" style="margin-top:10px">Exercícios</div>
      <div class="footer-tcm" style="color:#ccc">2024 – 2028</div>
    </div>
  </div>
  <div class="footer-copy">
    © 2026 Prefeitura Municipal de São João da Ponta — PA &nbsp;|&nbsp;
    Desenvolvido por <a href="https://congeinfo.netlify.app/" target="_blank" style="color:#ccc;text-decoration:none;font-weight:700">CONGEINFO</a> &nbsp;|&nbsp;
    <a href="mailto:congeinfo.br@gmail.com" style="color:#999;text-decoration:none">congeinfo.br@gmail.com</a> &nbsp;|&nbsp;
    <a href="https://youtube.com/@CONGEINFO" target="_blank" style="color:#999;text-decoration:none">youtube.com/@CONGEINFO</a>
    &nbsp;|&nbsp;
    <span class="footer-acessos" title="Total de acessos a esta página">👁 <?= number_format($totalVisitas, 0, ',', '.') ?> acessos</span>
  </div>
  <!-- Desenvolvido por CONGEINFO © 2026 — congeinfo.br@gmail.com — Portal Portarias de Diárias de Viagem — São João da Ponta PA — Lei nº 9.610/1998 -->
</footer>

<button type="button" id="btn-voltar-topo" class="btn-topo" aria-label="Voltar ao topo" title="Voltar ao topo">↑</button>
<script>
// ─── ACESSIBILIDADE ───────────────────────────────────────────────────────────

var _fonteAtual = 14;
var _daltonismoAtivo = null;

document.addEventListener('DOMContentLoaded', function() {
  try { new window.VLibras.Widget('https://vlibras.gov.br/app'); } catch(e) {}
  _restaurarPreferencias();
});

var _zoomNiveis = [0.85, 0.92, 1, 1.1, 1.2, 1.35];
var _zoomIdx = 2;

function ajustarFonte(dir) {
  if (dir === 0) {
    _zoomIdx = 2;
  } else {
    _zoomIdx = Math.min(_zoomNiveis.length - 1, Math.max(0, _zoomIdx + dir));
  }
  var z = _zoomNiveis[_zoomIdx];
  document.body.style.zoom = z;
  document.body.style.transform = (z !== 1) ? 'scale(' + z + ')' : '';
  document.body.style.transformOrigin = 'top left';
  if (z !== 1) document.body.style.width = (100 / z) + '%';
  else { document.body.style.width = ''; document.body.style.transform = ''; }

  localStorage.setItem('acesso_zoom', _zoomIdx);

  ['btn-fonte-menos','btn-fonte-orig','btn-fonte-mais'].forEach(function(id){
    var el = document.getElementById(id);
    if (el) el.classList.remove('ativo');
  });
  if (_zoomIdx < 2) document.getElementById('btn-fonte-menos').classList.add('ativo');
  else if (_zoomIdx > 2) document.getElementById('btn-fonte-mais').classList.add('ativo');
  else document.getElementById('btn-fonte-orig').classList.add('ativo');
}

function alternarModo(modo, btnId) {
  var ativo = document.body.classList.toggle('modo-' + modo);
  var btn = document.getElementById(btnId);
  if (btn) { btn.classList.toggle('ativo', ativo); btn.setAttribute('aria-pressed', String(ativo)); }
  if (modo === 'tea') {
    document.querySelectorAll('.fade-in').forEach(function(el){ el.classList.add('visible'); });
  }
  localStorage.setItem('acesso_' + modo, ativo ? '1' : '0');
}

function alternarDaltonismo(tipo) {
  document.body.style.filter = '';
  ['proto','deut','trit','dalton-off'].forEach(function(t){
    var el = document.getElementById('btn-'+t);
    if (el) el.classList.remove('ativo');
  });

  if (tipo === 'off' || tipo === _daltonismoAtivo) {
    _daltonismoAtivo = null;
    localStorage.removeItem('acesso_daltonismo');
    var off = document.getElementById('btn-dalton-off');
    if (off) off.classList.add('ativo');
  } else {
    _daltonismoAtivo = tipo;
    document.body.style.filter = 'url(#filtro-' + tipo + ')';
    var btn = document.getElementById('btn-' + tipo);
    if (btn) btn.classList.add('ativo');
    localStorage.setItem('acesso_daltonismo', tipo);
  }
}

function togglePainelAcesso() {
  var painel = document.getElementById('painel-acesso');
  var btn = document.getElementById('btn-toggle-acesso');
  var aberto = painel.classList.toggle('aberto');
  btn.setAttribute('aria-expanded', aberto);
  btn.textContent = aberto ? '✕ Fechar' : '☰ Opções';
}

function _restaurarPreferencias() {
  var z = localStorage.getItem('acesso_zoom');
  if (z !== null && parseInt(z) !== 2) { _zoomIdx = parseInt(z); ajustarFonte(0); }

  ['contraste','baixavisao','tea','dislexia'].forEach(function(modo) {
    if (localStorage.getItem('acesso_' + modo) === '1') {
      document.body.classList.add('modo-' + modo);
      var btn = document.getElementById('btn-' + modo);
      if (btn) { btn.classList.add('ativo'); btn.setAttribute('aria-pressed','true'); }
      if (modo === 'tea') {
        document.querySelectorAll('.fade-in').forEach(function(el){ el.classList.add('visible'); });
      }
    }
  });

  var d = localStorage.getItem('acesso_daltonismo');
  if (d) { alternarDaltonismo(d); } else {
    var off = document.getElementById('btn-dalton-off');
    if (off) off.classList.add('ativo');
  }
}

document.addEventListener('keydown', function(e) {
  if (!e.ctrlKey) return;
  if (e.key === '+' || e.key === '=') { e.preventDefault(); ajustarFonte(1); }
  if (e.key === '-')                  { e.preventDefault(); ajustarFonte(-1); }
  if (e.key === '0')                  { e.preventDefault(); ajustarFonte(0); }
});

// ─── UTIL ─────────────────────────────────────────────────────────────────────

function escapeHtml(str) {
  return String(str)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function formatarValor(v) {
  if (v === undefined || v === null || v === '') return '';
  if (typeof v === 'number') {
    return 'R$ ' + v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  return 'R$ ' + v; // já vem formatado (ex: "1.200,00")
}

// ─── PORTARIAS DE DIÁRIAS DE VIAGEM ─────────────────────────────────────────

var ANOS_PORTARIAS = ['2028','2027','2026','2025','2024'];
var cachePortarias = {};
var anoPortariasAtivo = null;
var portariasDoAno = [];
var _dadosExibidosAtualmente = [];

// ─── PRÉ-CARREGAMENTO DE TODOS OS ANOS (busca avançada global) ──────────────
// Evita a confusão de "essa portaria não aparece no ano X" — a busca avançada
// precisa varrer todos os exercícios, não só o ano/chip ativo no momento.

function _prefetchTodosOsAnos() {
  ANOS_PORTARIAS.forEach(function(ano) {
    if (cachePortarias[ano]) return;
    fetch('api-portarias.php?ano=' + encodeURIComponent(ano))
      .then(function(r){ return r.json(); })
      .then(function(lista){ cachePortarias[ano] = lista; })
      .catch(function(){});
  });
}

(function montarChipsAnos() {
  var wrap = document.getElementById('ano-chips-portarias');
  ANOS_PORTARIAS.forEach(function(a) {
    var chip = document.createElement('button');
    chip.className = 'ano-chip';
    chip.type = 'button';
    chip.textContent = a;
    chip.onclick = function(){ trocarAnoPortarias(a); };
    chip.id = 'chip-ano-'+a;
    wrap.appendChild(chip);
  });
})();

function trocarAnoPortarias(ano) {
  anoPortariasAtivo = ano;
  document.querySelectorAll('.ano-chip').forEach(function(c){ c.classList.remove('active'); });
  var chipAtivo = document.getElementById('chip-ano-'+ano);
  if (chipAtivo) chipAtivo.classList.add('active');

  if (cachePortarias[ano]) {
    portariasDoAno = cachePortarias[ano];
    renderTabelaPortarias(portariasDoAno);
    return;
  }

  document.getElementById('area-tabela-portarias').innerHTML = '<p style="color:#999;font-size:13px">Carregando...</p>';
  fetch('api-portarias.php?ano=' + encodeURIComponent(ano))
    .then(function(r){ return r.json(); })
    .then(function(lista) {
      cachePortarias[ano] = lista;
      portariasDoAno = lista;
      renderTabelaPortarias(lista);
    })
    .catch(function() {
      document.getElementById('area-tabela-portarias').innerHTML = '<p style="color:#dc2626;font-size:13px">Erro ao carregar as portarias deste exercício.</p>';
    });
}

var MESES_PORTARIAS = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];

// Declarações oficiais de "não concessão de diárias" assinadas pela Diretora de RH,
// recebidas do cliente para os meses em que não houve portaria — atende ao
// requisito da IN 11/2021/TCMPA de "declaração informando tal situação" quando não há
// diária no período. Chave: mês (1-12). Cada mês guarda uma LISTA de documentos
// ({ rotulo, arquivo }) — a partir de 14/08/2026 o cliente passou a emitir uma
// declaração por secretaria (Educação / Saúde) em vez de um único documento "toda a
// Prefeitura" por mês; os documentos antigos (um só por mês) foram migrados para o
// mesmo formato de lista, sem rótulo (exibidos sem sufixo de secretaria no botão).
// Meses sem entrada aqui (nem registro em portarias.json) ainda não tiveram a
// documentação recebida pela CONGEINFO.
var DECLARACOES_MES_PORTARIAS = {
  '2025': {
    1: [
      { rotulo: 'Educação', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS JANEIRO 2025 - EDUCAÇÃO.pdf' },
      { rotulo: 'Saúde', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS JANEIRO 2025 SAUDE.pdf' }
    ],
    2: [
      { rotulo: 'Educação', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS FEVEREIRO 2025 - EDUCAÇÃO.pdf' },
      { rotulo: 'Saúde', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS FEVEREIRO 2025 SAUDE.pdf' }
    ],
    4: [
      { rotulo: 'Educação', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS ABRIL  2025 - EDUCAÇÃO.pdf' },
      { rotulo: 'Saúde', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS ABRIL 2025 - SAUDE.pdf' }
    ],
    5: [
      { rotulo: 'Educação', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS MAIO 2025.pdf' },
      { rotulo: 'Saúde', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS MAIO  2025 SAUDE.pdf' }
    ],
    6: [
      { rotulo: 'Educação', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS JUNHO 2025 EDUCAÇÃO.pdf' }
    ],
    7: [
      { rotulo: 'Educação', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS Julho 2025 educação.pdf' },
      { rotulo: 'Saúde', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS Julho 2025 saude.pdf' }
    ],
    10: [
      { rotulo: 'Educação', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS outubro 2025 educação.pdf' }
    ],
    12: [
      { rotulo: 'Educação', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS dezembro  2025 educação.pdf' },
      { rotulo: 'Saúde', arquivo: 'arquivos/2025/DECLARAÇÃO DIARIAS DEZEMBRO 2025 - SAUDE.pdf' }
    ]
  },
  '2026': {
    1: [
      { arquivo: 'arquivos/2026/1-DECLARAÇÃO DE DIÁRIAS PREFEITURA SJP JANEIRO 2026.pdf' }
    ],
    2: [
      { arquivo: 'arquivos/2026/2-DECLARAÇÃO DE DIÁRIAS PREFEITURA SJP FEVEREIRO 2026.pdf' }
    ]
  }
};

// Declaração de "sem informação disponível" da gestão anterior — cobre o ano inteiro,
// não mês a mês (a atual gestão assumiu em 01/01/2025 e não possui dados de 2024).
var DECLARACAO_ANO_SEM_INFO = {
  '2024': 'arquivos/2025/33-DECLARAÇÃO DE DIÁRIAS PREFEITURA SJP 2024.pdf'
};

// Mês de referência para o agrupamento = mês da dataPortaria (data de publicação da
// portaria) — critério exigido pela IN nº 11/2021/TCMPA, Anexo Único, item "DESPESAS /
// COMUM / Essencial / Despesas com Diárias" (peso 3): informações apresentadas "mês a mês".
function _mesDaDataPortaria(dataStr) {
  var m = String(dataStr || '').trim().match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
  return m ? (parseInt(m[2], 10) - 1) : null;
}

function _theadPortariasHtml() {
  return '<thead><tr>'
    + '<th>Nº Portaria</th><th>Data Portaria</th><th>Início Viagem</th><th>Fim Viagem</th>'
    + '<th>Qtd. Diárias</th><th>Nome</th><th>Cargo</th><th>Motivo</th><th>Destino</th><th>Valor Total</th><th>Detalhes</th>'
    + '</tr></thead>';
}

function _linhaPortariaHtml(p, indice, ano) {
  // O clique fica só na linha: o do botão Detalhes sobe até ela (mouse e teclado), sem abrir o modal duas vezes
  return '<tr class="linha-clicavel" title="Clique para ver os detalhes" '
    + 'onclick="if(!String(window.getSelection()))abrirModalDetalhes(\'' + ano + '\',' + indice + ')" '
    + 'data-busca="' + escapeHtml((p.numeroPortaria + ' ' + p.nome + ' ' + p.cargo + ' ' + p.destino + ' ' + p.motivo).toLowerCase()) + '">'
    + '<td class="num-processo">' + escapeHtml(p.numeroPortaria) + '</td>'
    + '<td>' + escapeHtml(p.dataPortaria) + '</td>'
    + '<td>' + escapeHtml(p.inicioViagem) + '</td>'
    + '<td>' + escapeHtml(p.fimViagem) + '</td>'
    + '<td>' + escapeHtml(p.qtdDiarias) + '</td>'
    + '<td>' + escapeHtml(p.nome) + '</td>'
    + '<td>' + escapeHtml(p.cargo) + '</td>'
    + '<td>' + escapeHtml(p.motivo) + '</td>'
    + '<td>' + escapeHtml(p.destino) + '</td>'
    + '<td>' + escapeHtml(formatarValor(p.valorTotal)) + '</td>'
    + '<td><button type="button" class="btn-detalhes">Detalhes</button></td>'
    + '</tr>';
}

// Agrupamento mensal dentro do ano selecionado — atende IN nº 11/2021/TCMPA, Anexo Único,
// Matriz de Fiscalização, item "DESPESAS / COMUM / Essencial / Despesas com Diárias"
// (peso 3): exige apresentação "mês a mês" e declaração expressa quando não houve diária
// no período. Para meses sem registro, exibe a declaração em vez de ocultar o mês.
function renderTabelaPortarias(lista) {
  var area = document.getElementById('area-tabela-portarias');

  var ano = anoPortariasAtivo;

  if (!lista || lista.length === 0) {
    if (DECLARACAO_ANO_SEM_INFO[ano]) {
      area.innerHTML = '<div class="aviso-sem-julgamento aviso-mes-vazio">'
        + 'A atual gestão municipal assumiu em 01/01/2025 e não possui informações sobre a concessão '
        + 'de diárias na gestão anterior, referente ao exercício de ' + ano + ', conforme declaração oficial abaixo.'
        + '<br><a href="' + encodeURI(DECLARACAO_ANO_SEM_INFO[ano]) + '" target="_blank" rel="noopener" class="btn-detalhes" '
        + 'style="display:inline-block;margin-top:10px;text-decoration:none;">📄 Abrir Declaração Oficial</a>'
        + '</div>';
    } else {
      area.innerHTML = '<div class="aviso-sem-julgamento">NÃO HOUVE PORTARIA DE DIÁRIA neste exercício.</div>';
    }
    _dadosExibidosAtualmente = [];
    return;
  }

  var porMes = {};
  lista.forEach(function(p, i) {
    var m = _mesDaDataPortaria(p.dataPortaria);
    if (m === null) return;
    if (!porMes[m]) porMes[m] = [];
    porMes[m].push(_linhaPortariaHtml(p, i, ano));
  });

  var indice = '<nav class="indice-meses" aria-label="Ir para o mês">';
  for (var mn = 0; mn < 12; mn++) {
    var temDados = !!(porMes[mn] && porMes[mn].length);
    indice += '<button type="button" class="indice-mes-item' + (temDados ? ' com-dados' : '') + '" '
      + 'onclick="irParaMesPortarias(\'mes-' + ano + '-' + mn + '\')">' + MESES_PORTARIAS[mn].substr(0, 3) + '</button>';
  }
  indice += '</nav>';

  var html = '';
  for (var mi = 0; mi < 12; mi++) {
    var linhasMes = porMes[mi];
    html += '<section class="mes-secao" id="mes-' + ano + '-' + mi + '">'
      + '<h3 class="mes-titulo">' + MESES_PORTARIAS[mi] + '/' + ano + '</h3>';
    if (linhasMes && linhasMes.length) {
      html += '<div class="processos-tabela-wrap"><table class="processos-tabela">'
        + _theadPortariasHtml() + '<tbody>' + linhasMes.join('') + '</tbody></table></div>';
    } else {
      var docsDeclaracao = DECLARACOES_MES_PORTARIAS[ano] && DECLARACOES_MES_PORTARIAS[ano][mi + 1];
      if (docsDeclaracao && docsDeclaracao.length) {
        var botoesDeclaracao = docsDeclaracao.map(function(doc) {
          var rotuloTexto = doc.rotulo ? ' — ' + escapeHtml(doc.rotulo) : '';
          return '<a href="' + encodeURI(doc.arquivo) + '" target="_blank" rel="noopener" class="btn-detalhes" '
            + 'style="display:inline-block;margin-top:8px;margin-right:8px;text-decoration:none;">📄 Abrir Declaração Oficial' + rotuloTexto + '</a>';
        }).join('');
        html += '<div class="aviso-sem-julgamento aviso-mes-vazio">Não houve concessão de diárias no mês de '
          + MESES_PORTARIAS[mi] + '/' + ano + ', conforme declaração oficial da Prefeitura Municipal.'
          + '<br>' + botoesDeclaracao
          + '</div>';
      } else {
        html += '<div class="aviso-mes-vazio aviso-mes-pendente">Portaria(s) de diária deste mês já emitida(s) pelo '
          + 'órgão, aguardando o recebimento da documentação oficial pela CONGEINFO para publicação neste portal.</div>';
      }
    }
    html += '</section>';
  }

  area.innerHTML = indice + html;
  _dadosExibidosAtualmente = lista;
}

function irParaMesPortarias(idSecao) {
  var el = document.getElementById(idSecao);
  if (!el) return;
  var offset = document.getElementById('header').offsetHeight + 36;
  var y = el.getBoundingClientRect().top + window.pageYOffset - offset - 12;
  window.scrollTo({ top: y, behavior: 'smooth' });
}

// ─── BUSCA AVANÇADA (Art. 8º, §3º, I, Lei 12.527/2011 — pesquisa em todo o site) ──

function parseDataBRparaISO(v) {
  if (!v) return '';
  var m = String(v).trim().match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
  if (m) return m[3] + '-' + m[2] + '-' + m[1];
  var m2 = String(v).trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (m2) return v;
  return '';
}

function parseValorBRparaNumero(v) {
  if (v === undefined || v === null || v === '') return null;
  var limpo = String(v).replace(/[^\d,.-]/g, '').trim();
  if (!limpo) return null;
  // remove separador de milhar (ponto) e troca vírgula decimal por ponto
  limpo = limpo.replace(/\./g, '').replace(',', '.');
  var n = parseFloat(limpo);
  return isNaN(n) ? null : n;
}

function limparFiltrosPortarias() {
  ['filtro-ano','filtro-numero','filtro-nome','filtro-cargo','filtro-destino','filtro-motivo',
   'filtro-inicio-viagem','filtro-fim-viagem','filtro-valor-min','filtro-valor-max',
   'filtro-qtd-min','filtro-qtd-max','filtro-data-de','filtro-data-ate'].forEach(function(id){
    document.getElementById(id).value = '';
  });
  renderTabelaPortarias(cachePortarias[anoPortariasAtivo] || portariasDoAno);
}

// Ignora acento, caixa e ordem: todas as palavras digitadas precisam aparecer no campo
function normalizarBusca(v) {
  return String(v || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
}

function casaPalavras(texto, busca) {
  var alvo = normalizarBusca(texto);
  return normalizarBusca(busca).split(/[^a-z0-9]+/).every(function(palavra){ return alvo.indexOf(palavra) !== -1; });
}

function pesquisarPortarias() {
  var fAno = document.getElementById('filtro-ano').value.trim();
  var fNumero = document.getElementById('filtro-numero').value.trim().toLowerCase();
  var fNome = document.getElementById('filtro-nome').value.trim().toLowerCase();
  var fCargo = document.getElementById('filtro-cargo').value.trim().toLowerCase();
  var fDestino = document.getElementById('filtro-destino').value.trim().toLowerCase();
  var fMotivo = document.getElementById('filtro-motivo').value.trim().toLowerCase();
  var fInicioViagem = document.getElementById('filtro-inicio-viagem').value;
  var fFimViagem = document.getElementById('filtro-fim-viagem').value;
  var fValorMin = parseValorBRparaNumero(document.getElementById('filtro-valor-min').value);
  var fValorMax = parseValorBRparaNumero(document.getElementById('filtro-valor-max').value);
  var fQtdMin = document.getElementById('filtro-qtd-min').value.trim();
  var fQtdMax = document.getElementById('filtro-qtd-max').value.trim();
  var fDataDe = document.getElementById('filtro-data-de').value;
  var fDataAte = document.getElementById('filtro-data-ate').value;

  var semFiltroNenhum = !fAno && !fNumero && !fNome && !fCargo && !fDestino && !fMotivo
    && !fInicioViagem && !fFimViagem && fValorMin === null && fValorMax === null
    && !fQtdMin && !fQtdMax && !fDataDe && !fDataAte;
  if (semFiltroNenhum) {
    renderTabelaPortarias(cachePortarias[anoPortariasAtivo] || portariasDoAno);
    irParaMesPortarias('area-tabela-portarias');
    return;
  }

  var qtdMinNum = fQtdMin !== '' ? parseFloat(fQtdMin.replace(',', '.')) : null;
  var qtdMaxNum = fQtdMax !== '' ? parseFloat(fQtdMax.replace(',', '.')) : null;

  var achados = [];
  ANOS_PORTARIAS.forEach(function(ano) {
    if (fAno && ano !== fAno) return;
    (cachePortarias[ano] || []).forEach(function(p, i) {
      if (fNumero && (p.numeroPortaria || '').toLowerCase().indexOf(fNumero) === -1) return;
      if (fNome && !casaPalavras(p.nome, fNome)) return;
      if (fCargo && !casaPalavras(p.cargo, fCargo)) return;
      if (fDestino && !casaPalavras(p.destino, fDestino)) return;
      if (fMotivo && !casaPalavras(p.motivo, fMotivo)) return;

      var dataISO = parseDataBRparaISO(p.dataPortaria);
      if (fDataDe && (!dataISO || dataISO < fDataDe)) return;
      if (fDataAte && (!dataISO || dataISO > fDataAte)) return;

      var inicioISO = parseDataBRparaISO(p.inicioViagem);
      if (fInicioViagem && (!inicioISO || inicioISO < fInicioViagem)) return;
      var fimISO = parseDataBRparaISO(p.fimViagem);
      if (fFimViagem && (!fimISO || fimISO > fFimViagem)) return;

      var valorNum = parseValorBRparaNumero(p.valorTotal);
      if (fValorMin !== null && (valorNum === null || valorNum < fValorMin)) return;
      if (fValorMax !== null && (valorNum === null || valorNum > fValorMax)) return;

      var qtdNum = parseFloat(String(p.qtdDiarias).replace(',', '.'));
      if (qtdMinNum !== null && (isNaN(qtdNum) || qtdNum < qtdMinNum)) return;
      if (qtdMaxNum !== null && (isNaN(qtdNum) || qtdNum > qtdMaxNum)) return;

      achados.push({ ano: ano, indice: i, p: p });
    });
  });

  var area = document.getElementById('area-tabela-portarias');

  if (!achados.length) {
    area.innerHTML = '<div class="aviso-sem-julgamento">Nenhuma portaria encontrada com esses filtros.</div>';
    _dadosExibidosAtualmente = [];
    irParaMesPortarias('area-tabela-portarias');
    return;
  }

  // Resultado da busca avançada é exibido como lista simples (não agrupado por mês):
  // a busca pode cruzar vários exercícios de uma vez, então o agrupamento mensal por
  // ano perderia sentido aqui. Mantém _dadosExibidosAtualmente como array plano, igual
  // ao usado pela exportação de dados.
  var linhas = achados.map(function(a) {
    return _linhaPortariaHtml(a.p, a.indice, a.ano);
  }).join('');

  area.innerHTML = '<div class="processos-tabela-wrap"><table class="processos-tabela" id="tabela-portarias-atual">'
    + _theadPortariasHtml()
    + '<tbody>' + linhas + '</tbody></table></div>';

  _dadosExibidosAtualmente = achados.map(function(a){ return a.p; });
  irParaMesPortarias('area-tabela-portarias');
}

document.querySelectorAll('.filtro-campo input').forEach(function(campo) {
  campo.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); pesquisarPortarias(); }
  });
});

// ─── EXPORTAR DADOS (Art. 8º, §3º, II, Lei 12.527/2011) ─────────────────────

// ─── BASE LEGAL — exibida a cada novo recurso (IN nº 11/2021/TCMPA) ─────────

var BASE_LEGAL_RECURSOS = {
  busca: {
    titulo: 'Ferramenta de Pesquisa no Site',
    html: '<strong>Base legal:</strong> Lei nº 12.527/2011 (LAI), art. 8º, § 3º, inciso I.<br>'
      + '<strong>Instrução Normativa:</strong> IN nº 11/2021/TCMPA, Anexo Único — Matriz de Fiscalização, '
      + 'item "Ferramenta de pesquisa no site" (Grupo Comum, Transparência Passiva, Obrigatório, peso 2).<br><br>'
      + '"A ferramenta de pesquisa deverá pesquisar todo e qualquer tema dentro do site... não serão '
      + 'considerados caso a informação direcione para a busca do Google."',
  },
  exportar: {
    titulo: 'Exportação de Relatórios em Formatos Eletrônicos',
    html: '<strong>Base legal:</strong> Lei nº 12.527/2011 (LAI), art. 8º, § 3º, inciso II.<br>'
      + '<strong>Instrução Normativa:</strong> IN nº 11/2021/TCMPA, Anexo Único — Matriz de Fiscalização, '
      + 'item "Gravação de relatórios em diversos formatos eletrônicos" (Grupo Comum, Transparência Passiva, '
      + 'Obrigatório, peso 2).<br><br>'
      + '"Possibilidade de gravar relatórios em diversos formatos eletrônicos, inclusive abertos e não '
      + 'proprietários, tais como planilhas e texto, de modo a facilitar a análise das informações." '
      + '<br><br><small style="color:#999">CSV e TXT são os formatos eletrônicos abertos citados no art. 3º, '
      + 'IX da Lei 12.527/2011 — XLSX e PDF são oferecidos como praticidade adicional.</small>',
  },
};

function mostrarBaseLegal(chave) {
  var info = BASE_LEGAL_RECURSOS[chave];
  if (!info) return;
  Swal.fire({
    icon: 'info',
    title: info.titulo,
    html: info.html,
    confirmButtonText: 'Fechar',
    confirmButtonColor: '#1a6b2e',
  });
}

function alternarMenuExportar() {
  var menu = document.getElementById('exportar-menu');
  menu.style.display = menu.style.display === 'none' ? 'flex' : 'none';
}

document.addEventListener('click', function(e) {
  var wrap = document.querySelector('.exportar-wrap');
  var menu = document.getElementById('exportar-menu');
  if (wrap && menu && !wrap.contains(e.target)) menu.style.display = 'none';
});

// Cabeçalho/rodapé institucional dos relatórios exportados — nunca dado pessoal do
// desenvolvedor, só o crédito profissional padrão em uma linha.
function _linhasCabecalhoRelatorio() {
  var agora = new Date();
  var dataHora = agora.toLocaleDateString('pt-BR') + ' ' + agora.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
  return [
    ['PREFEITURA MUNICIPAL DE SÃO JOÃO DA PONTA — PA'],
    ['Portal de Portarias de Diárias de Viagem'],
    ['Órgão Fiscalizador: Tribunal de Contas dos Municípios do Pará — TCM-PA'],
    ['Relatório exportado em: ' + dataHora],
    [],
  ];
}

function _linhasRodapeRelatorio() {
  return [
    [],
    ['Desenvolvedor: DEV PAULO CÉSAR — GESTOR DE INFORMAÇÃO — UFPA'],
  ];
}

function exportarDados(formato) {
  document.getElementById('exportar-menu').style.display = 'none';

  if (!_dadosExibidosAtualmente.length) {
    Swal.fire({ icon: 'info', title: 'Nada para exportar', text: 'Não há portarias na tabela atual.' });
    return;
  }

  var colunas = ['Nº Portaria', 'Data Portaria', 'Início Viagem', 'Fim Viagem', 'Qtd. Diárias', 'Nome', 'Cargo', 'Motivo', 'Destino', 'Valor Total'];
  var linhasDados = _dadosExibidosAtualmente.map(function(p) {
    return [
      p.numeroPortaria, p.dataPortaria, p.inicioViagem, p.fimViagem, p.qtdDiarias,
      p.nome, p.cargo, p.motivo, p.destino, formatarValor(p.valorTotal),
    ];
  });

  var nomeArquivo = 'portarias-diarias-sjp';

  if (formato === 'xlsx' || formato === 'csv') {
    var aoa = _linhasCabecalhoRelatorio().concat([colunas]).concat(linhasDados).concat(_linhasRodapeRelatorio());
    var ws = XLSX.utils.aoa_to_sheet(aoa);

    if (formato === 'xlsx') {
      var wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'Portarias');
      XLSX.writeFile(wb, nomeArquivo + '.xlsx');
    } else {
      var csv = XLSX.utils.sheet_to_csv(ws, { FS: ';' });
      baixarBlob(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }), nomeArquivo + '.csv');
    }
    return;
  }

  if (formato === 'txt') {
    var linhasTxt = _linhasCabecalhoRelatorio().map(function(l){ return l.join(''); })
      .concat([colunas.join('\t')])
      .concat(linhasDados.map(function(l){ return l.map(function(v){ return v || ''; }).join('\t'); }))
      .concat(_linhasRodapeRelatorio().map(function(l){ return l.join(''); }));
    baixarBlob(new Blob([linhasTxt.join('\n')], { type: 'text/plain;charset=utf-8' }), nomeArquivo + '.txt');
    return;
  }

  if (formato === 'pdf') {
    var doc = new window.jspdf.jsPDF({ orientation: 'landscape' });
    doc.setFontSize(12);
    doc.text('PREFEITURA MUNICIPAL DE SÃO JOÃO DA PONTA — PA', 14, 10);
    doc.setFontSize(9);
    doc.text('Portal de Portarias de Diárias de Viagem · Órgão Fiscalizador: Tribunal de Contas dos Municípios do Pará — TCM-PA', 14, 16);
    doc.autoTable({
      head: [colunas],
      body: linhasDados,
      startY: 22, styles: { fontSize: 7 }, headStyles: { fillColor: [26, 107, 46] },
      didDrawPage: function(dados) {
        var alturaPagina = doc.internal.pageSize.getHeight();
        doc.setFontSize(7);
        doc.setTextColor(120);
        doc.text('Desenvolvedor: DEV PAULO CÉSAR — GESTOR DE INFORMAÇÃO — UFPA', 14, alturaPagina - 8);
      },
    });
    doc.save(nomeArquivo + '.pdf');
    return;
  }
}

function baixarBlob(blob, nomeArquivo) {
  var url = URL.createObjectURL(blob);
  var a = document.createElement('a');
  a.href = url; a.download = nomeArquivo;
  document.body.appendChild(a); a.click(); document.body.removeChild(a);
  URL.revokeObjectURL(url);
}

// ─── MODAL DETALHES ──────────────────────────────────────────────────────────

function abrirModalDetalhes(ano, indice) {
  var lista = cachePortarias[ano] || portariasDoAno;
  var p = lista[indice];
  if (!p) return;

  var linkPdf = p.arquivo
    ? '<a class="btn-pdf-portaria" href="' + escapeHtml(p.arquivo) + '" target="_blank">📄 Abrir PDF da Portaria</a>'
    : '<p style="color:#999">Nenhum PDF anexado a esta portaria até o momento.</p>';

  document.getElementById('modal-detalhes-titulo').textContent = 'Portaria ' + p.numeroPortaria;
  document.getElementById('modal-detalhes-corpo').innerHTML =
      '<p><strong>Número da Portaria:</strong> ' + escapeHtml(p.numeroPortaria) + '</p>'
    + '<p><strong>Data da Portaria:</strong> ' + escapeHtml(p.dataPortaria) + '</p>'
    + '<p><strong>Início da Viagem:</strong> ' + escapeHtml(p.inicioViagem) + '</p>'
    + '<p><strong>Fim da Viagem:</strong> ' + escapeHtml(p.fimViagem) + '</p>'
    + '<p><strong>Quantidade de Diárias:</strong> ' + escapeHtml(p.qtdDiarias) + '</p>'
    + '<p><strong>Nome:</strong> ' + escapeHtml(p.nome) + '</p>'
    + '<p><strong>Cargo:</strong> ' + escapeHtml(p.cargo) + '</p>'
    + '<p><strong>Motivo:</strong> ' + escapeHtml(p.motivo) + '</p>'
    + '<p><strong>Destino:</strong> ' + escapeHtml(p.destino) + '</p>'
    + '<p><strong>Valor Total:</strong> ' + escapeHtml(formatarValor(p.valorTotal)) + '</p>'
    + (p.detalhes ? '<p><strong>Observações:</strong> ' + escapeHtml(p.detalhes) + '</p>' : '')
    + linkPdf;

  document.getElementById('modal-detalhes').classList.add('aberto');
}

function fecharModalDetalhes() {
  document.getElementById('modal-detalhes').classList.remove('aberto');
}

document.getElementById('modal-detalhes').addEventListener('click', function(e) {
  if (e.target === this) fecharModalDetalhes();
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') fecharModalDetalhes();
});

// ─── HEADER SCROLL ───────────────────────────────────────────────────────────

window.addEventListener('scroll', function() {
  var h = document.getElementById('header');
  if (window.scrollY > 10) h.classList.add('scrolled'); else h.classList.remove('scrolled');
});

// ─── SCROLL FADE-IN ──────────────────────────────────────────────────────────

function ativarFadeIn() {
  var obs = new IntersectionObserver(function(entries) {
    entries.forEach(function(e){ if(e.isIntersecting){ e.target.classList.add('visible'); obs.unobserve(e.target); } });
  }, {threshold:0.08});
  document.querySelectorAll('.fade-in:not(.visible)').forEach(function(el){ obs.observe(el); });
}

// ─── INIT ─────────────────────────────────────────────────────────────────────
(function() {
  var paramAno = new URLSearchParams(window.location.search).get('ano');
  trocarAnoPortarias(paramAno && ANOS_PORTARIAS.indexOf(paramAno) !== -1 ? paramAno : '2026');
})();
ativarFadeIn();
_prefetchTodosOsAnos();

// ─── BOTÃO VOLTAR AO TOPO ───────────────────────────────────────────────────
(function() {
  var btnTopo = document.getElementById('btn-voltar-topo');
  if (!btnTopo) return;
  window.addEventListener('scroll', function() {
    btnTopo.classList.toggle('visivel', window.scrollY > 400);
  });
  btnTopo.addEventListener('click', function() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
})();
</script>


<!-- CONGEINFO:WATERMARK:PORTARIAS-DIARIAS-SJP-2026:v1.0 -->
<div aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;font-size:1px;color:transparent;pointer-events:none;user-select:none">
  Desenvolvido por CONGEINFO © 2026 — congeinfo.br@gmail.com — Portal Portarias de Diárias de Viagem — Prefeitura Municipal de São João da Ponta - PA — Lei nº 9.610/1998
</div>
</body>
</html>
