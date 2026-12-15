# CLAUDE.md — Portal Transparência · Portarias de Diárias de Viagem
*Projeto: Prefeitura Municipal de São João da Ponta — PA*
*Desenvolvido por: CONGEINFO | congeinfo.br@gmail.com | youtube.com/@CONGEINFO*
*Criado em: Agosto/2026 (a partir de clone do projeto EmendasParlamentares-sjp)*
*Status: EM PRODUÇÃO — https://portalpmc.com/portariasdiarias-sjp/ — publicado e testado 13/08/2026. Aguardando dados reais do cliente.*

> Padrão reutilizável extraído desta implementação: ver skill **`templates:sk-portal-tabela-admin-pdf`**
> (tabela plana + painel admin com senha + upload de 1 PDF por registro).

---

## 1) Objetivo

Página pública que lista as **Portarias de Diárias de Viagem** — atos administrativos que autorizam o
pagamento de diária a servidores da Prefeitura Municipal de São João da Ponta em viagens a serviço.
Cada registro representa **uma portaria com uma viagem** (estrutura de dado plana, um nível só —
diferente do projeto de Emendas Parlamentares, que tem documentos aninhados por emenda).

⚠️ **Este projeto é uma cópia do projeto EmendasParlamentares-sjp**, simplificada para o domínio de
Portarias de Diárias. Mecanismo de autenticação/sessão do painel, `.htaccess`, identidade visual e
pacote de acessibilidade foram reaproveitados 1:1; a lógica de "peças aninhadas" e importação de
relatório `.xls` do TCM **não** foi trazida — aqui existe apenas um cadastro simples por portaria,
com **1 PDF opcional anexado à própria portaria** (ver seção 4.1).

---

## 2) Stack

- **Frontend:** PHP único (`index.php`) — HTML + CSS + JS inline, sem frameworks, sem dependências locais
- **Dados:** `portarias.json` — base própria, sem banco de dados
- **Acessibilidade:** VLibras (Gov. Federal) + recursos eMAG nativos
- **Hospedagem:** Hostinger — subpasta própria em `portalpmc.com`
- **Design System:** mesmo padrão visual (BYD GOV) usado nos demais portais de transparência da CONGEINFO

---

## 3) Estrutura de Arquivos

```
PortariaDiarias-SJP/
├── index.php                  ← Página pública (CSS + JS inline) — único arquivo servido
├── api-portarias.php          ← API: GET público por ano · POST autenticado (grava portarias.json)
├── painel-portarias.php       ← Painel de admin (senha) — cadastra portaria + upload de PDF + deleta
├── portarias.json             ← Base de dados única (bloqueada por .htaccess, acesso só via API)
├── .htaccess                  ← Bloqueia .json/.md/.sh/.log/.bak/.sql/.txt, listagem de diretórios
├── CLAUDE.md                  ← Este arquivo
└── arquivos/
    └── {ano}/{numeroPortaria}/    ← PDFs enviados via painel-portarias.php (1 por portaria, mesmo
                                       padrão físico de arquivos/pecas-emendas/{ano}/{emenda}/ do
                                       projeto de Emendas — pasta acessível publicamente para download,
                                       .htaccess não bloqueia .pdf)
```

---

## 4) Estrutura de Dados (`portarias.json`)

Plana por ano (chips de exercício 2024–2028). Cada portaria tem os 11 campos exigidos pelo cliente +
`arquivo` (caminho do PDF) + `dataCriacao` (auditoria interna):

```json
{
  "2026": [
    {
      "numeroPortaria": "001/2026",
      "dataPortaria": "10/01/2026",
      "inicioViagem": "12/01/2026",
      "fimViagem": "14/01/2026",
      "qtdDiarias": "2",
      "nome": "FULANO DE TAL",
      "cargo": "SECRETÁRIO MUNICIPAL DE...",
      "motivo": "Participação em reunião...",
      "destino": "BELÉM/PA",
      "valorTotal": "1.200,00",
      "detalhes": "",
      "arquivo": "arquivos/2026/001_2026/20260110090000_portaria.pdf",
      "dataCriacao": "2026-01-10 09:00:00"
    }
  ]
}
```

- Ano sem nenhuma portaria → tela mostra **"NÃO HOUVE PORTARIA DE DIÁRIA neste exercício"**.
- Dentro do ano selecionado, a tabela é dividida em **12 seções mensais** (Janeiro a Dezembro do
  exercício), agrupadas pelo mês de `dataPortaria`; mês sem registro exibe a declaração "Não houve
  concessão de diárias no mês de [Mês]/[Ano]." em vez de ficar oculto (ver seção 8.1, item 5).
- Colunas exibidas na tabela pública, nesta ordem exata (confirmado com o cliente): Número da
  Portaria, Data da Portaria, Início da Viagem, Fim da Viagem, Quantidade de Diárias, Nome, Cargo,
  Motivo, Destino, Valor Total, Detalhes (ação — abre modal). **Deletar** só aparece no painel admin.
- `portarias.json` está com **anos 2024–2028 vazios** (`[]`) — aguardando dados reais do cliente.

---

## 4.1) Upload de PDF por Portaria

**Adicionado na sessão de criação do projeto, a pedido do cliente**, reaproveitando exatamente o
mecanismo de upload de PDF de `painel-emendas.php` (função `validarUploadPdf` / `salvarPdf` do
projeto original, seção "peças"):

- Validação: extensão `.pdf` + MIME `application/pdf` (via `finfo`) + limite de **20MB**.
- Nome de arquivo seguro: `date('YmdHis') . '_' . nome sanitizado` (evita colisão e caracteres
  perigosos), salvo em `arquivos/{ano}/{numeroPortariaSanitizado}/`.
- Campo `arquivo` no upload é **opcional** — uma portaria pode ser cadastrada sem PDF e o valor fica
  `""` (o público vê "Nenhum PDF anexado a esta portaria até o momento." no modal Detalhes).
- **Diferença deliberada do projeto original:** aqui é **1 PDF por portaria** (campo único `arquivo`,
  não uma lista de "peças" como em Emendas). O cliente não indicou necessidade de múltiplos anexos
  por portaria nesta fase; se isso mudar, replicar o padrão de array `pecas[]` do projeto de Emendas.
- Upload acontece apenas no **cadastro** (`criar_portaria`) — ainda não há tela de edição de portaria
  existente nem de substituição de PDF após cadastrado (ver seção 6, pendências).
- `.htaccess` bloqueia `.json/.md/.sh/.log/.bak/.sql/.txt`, mas **não** bloqueia `.pdf` nem a pasta
  `arquivos/` — os PDFs ficam acessíveis publicamente por link direto, igual ao padrão de Emendas.

---

## 5) Painel Admin (`painel-portarias.php`)

- Login por senha única (hash bcrypt) + CSRF + rate limiting de login (5 tentativas / 10 min de
  bloqueio) — herdado 1:1 do padrão de `painel-emendas.php`.
- **Cadastrar portaria:** os 11 campos exigidos + upload de PDF opcional (ver 4.1).
- **Deletar portaria:** confirmação por digitação do número exato da portaria antes de excluir
  (`array_splice`, irreversível, sem soft-delete) — mesmo padrão da exclusão de emenda do projeto
  original.
- Acesso restrito por domínio (mesma lista de `$dominios_permitidos` do `index.php`).
- Aba "Acessos": total de visitas públicas + log de tentativas de login.

Senha real definida e hash bcrypt fixo hardcoded em `ADMIN_HASH` (13/08/2026) — placeholder removido.

---

## 6) Pendências

| Item | Status |
|---|---|
| Dados reais das portarias (2024–2028 estão vazios) | ⏳ Aguardando cliente |
| Tela de edição de portaria existente / substituição de PDF já anexado | ⏳ Não implementado nesta fase |
| Confirmar se cliente precisa de múltiplos PDFs por portaria (hoje é só 1) | ⏳ Perguntar se necessidade aparecer |
| Criar pasta `arquivos/` no servidor e testar upload de PDF ponta a ponta em produção | ✅ Resolvido (PDFs de 14 e 18/08/2026 subiram pelo painel) |
| Publicação em produção | ✅ 13/08/2026 — https://portalpmc.com/portariasdiarias-sjp/ |
| **Cadastrar o novo lote de portarias (15/12/2026, junto com o Paulo)** | ⏳ Próxima sessão — ver seção 10 |
| Baixar `portarias.json` do servidor antes de comparar/commitar (a cópia local pode estar atrás) | ⏳ Fazer na próxima sessão |
| Conferir se o repositório GitHub ficou **Private** (o `gh` não está instalado nesta máquina) | ⏳ Conferir |
| Senha do painel em texto aberto no arquivo `apoio` (fora do git) — considerar guardar em gerenciador de senhas | ⏳ Decisão do Paulo |
| **Revisão LGPD (pedido do Paulo para 15/12/2026):** varrer os 52 PDFs publicados e os novos atrás de CPF, RG, matrícula, conta bancária, endereço, telefone (tarjar antes de publicar); conferir campos da tabela, logs (`visitas.txt`, `admin-acesso.log`) e aviso de privacidade da página | ⏳ Primeira tarefa amanhã, antes do lote |
| Iframe no site da Prefeitura (`saojoaodaponta.pa.gov.br/mapa_do_site/diarias/`) | ✅ 14/12/2026 — `.htaccess` libera `frame-ancestors` só para o `index.php` |

---

## 10) Sessão 14/12/2026 — GitHub, CR2 e fluxo de cadastro em lote

- **GitHub:** repositório privado `congeinfobr-cell/portarias-diarias-sjp` (branch `main`), primeiro
  commit e push feitos. `.gitignore` deixa fora: `apoio` (contém a senha do painel), `visitas.txt`,
  `*.log`, `.claude/`, `novas-portarias/`.
- **Portal CR2** (`portalcr2.com.br/diarias/diarias-sao-joao-da-ponta`) **não pode ser incorporado**
  por iframe: envia `X-Frame-Options: DENY` + `frame-ancestors 'none'`. Solução passada ao Paulo:
  página WordPress "Diárias – Portarias de Diárias de Viagem" com dois links (nosso portal + CR2).
- **Senha do painel** confirmada funcionando (está em `apoio`, linha 10). Criada para a Ariane
  (cliente), que não usa o painel; o Paulo/Claude fazem o cadastro como serviço extra.
- **Fluxo combinado para o lote de portarias (próxima sessão):**
  1. Paulo coloca os PDFs em `novas-portarias/` (pasta já criada).
  2. Claude lê os PDFs (OCR se escaneados) e monta tabela com os 11 campos para o Paulo conferir.
  3. Com o "pode", cadastra **1 portaria de teste** pelo `painel-portarias.php` via script
     (login + CSRF + upload do PDF) — nunca sobrescrever `portarias.json` do servidor.
  4. Paulo confere no site; depois cadastra o restante em lote.
  5. Baixar `portarias.json` atualizado do servidor, atualizar cópia local e fazer push no GitHub.
- Atenção no script: o painel tem rate limit de login (5 tentativas / 10 min) e restrição por
  domínio (`$dominios_permitidos`) — conferir no código antes do primeiro envio.

---

## 11) Sessão 15/12/2026 — lote 104-133 e ajustes da página

- **Cadastradas 18 portarias** (104, 105, 109, 110, 117-119, 121-124, 126, 128-133); 2026 com 38 no ar.
- **Aguardando correção da Ariane (10):** 106, 107, 108, 111, 112, 113, 114, 115, 116, 125. PDFs corrigidos
  vão em `novas-portarias/corrigidas/`. 120 e 127 não foram recebidas. Relatório em `relatorios/`.
- **Página:** linha da tabela abre os detalhes; Pesquisar/Enter desce até os resultados; busca ignora
  acento e ordem das palavras; botão voltar ao topo corrigido (ficava antes dele no DOM, depois do script).
- **Cabeçalho:** o banner grande (hero) foi removido; título, descrição e selos ficam no cabeçalho verde
  fixo (sticky). Abaixo de 1200px, descrição e selos vão para `.faixa-info`, que rola com a página.

---

## 7) Identidade Visual

Idêntica ao padrão BYD GOV usado no CTJ-SJP e EmendasParlamentares-sjp (mesmo cliente):

| Token | Hex | Uso |
|---|---|---|
| Verde principal | `#1a6b2e` | Header tabela, botões, bordas |
| Vermelho brasão | `#c0392b` | Alertas |
| Amarelo/dourado | `#d4a017` / `#f5c842` | Destaques, badges LAI |
| Azul profundo | `#1a3a6b` | Gradiente hero, links PDF |
| Preto texto | `#252728` | Texto principal |

**Brasão:** `https://portalpmc.com/wp-content/uploads/2026/07/Captura-de-tela-2026-07-03-094002.png`

---

## 8) Acessibilidade (eMAG + Lei 13.146/2015)

Idêntico ao pacote padrão CONGEINFO (herdado do projeto de Emendas, sem alterações): Libras (VLibras
widget oficial), fonte A−/A/A+, alto contraste, baixa visão, TEA, dislexia, filtros de daltonismo,
pular conteúdo, foco visível, preferências salvas em `localStorage`.

---

## 8.1) Conformidade IN nº 11/2021/TCMPA (skill `core:sk-intcm`)

Adicionado em 14/08/2026, seguindo o padrão da skill **`core:sk-intcm`** (mesma implementação de
referência validada em `EmendasParlamentares-sjp`, adaptada ao domínio de portarias):

1. **Busca Avançada** (substituiu o campo único `busca-portaria-input`) — painel com: Ano, Número da
   Portaria, Nome do Servidor, Cargo, Destino, Motivo da Viagem (parcial), faixa de Início/Fim da
   Viagem (De/Até), faixa de Valor Total (De/Até, `R$`) e faixa de Quantidade de Diárias (De/Até), além
   da faixa de Data da Portaria (De/Até) já existente. Botões **Limpar** e **Pesquisar** explícitos
   (sem filtro ao digitar). A busca varre **todos os anos** via `_prefetchTodosOsAnos()` (prefetch em
   background de `api-portarias.php` para 2024–2028), não só o ano/chip ativo. Base legal: Art. 8º,
   § 3º, I, Lei 12.527/2011 + item "Ferramenta de pesquisa no site" da Matriz de Fiscalização da IN
   11/2021/TCMPA.
   - **Layout refinado em 14/08/2026** a pedido do cliente: faixas de Valor Total e Quantidade de
     Diárias trocadas de igualdade/substring para **intervalo min/máx** — `parseValorBRparaNumero()`
     converte `"1.200,00"` (string do JSON) para número (remove separador de milhar, troca vírgula por
     ponto) antes de comparar; lado vazio da faixa não restringe. Campos Início/Fim da Viagem adicionados
     como faixa de data própria (`parseDataBRparaISO()` sobre `inicioViagem`/`fimViagem`), independente
     da faixa de Data da Portaria, que foi mantida como estava.
2. **Exportar Dados** (XLSX/TXT/CSV/PDF) — exporta exatamente o que está visível na tabela no momento
   (`_dadosExibidosAtualmente`, atualizada a cada render/filtro), colunas iguais às da tabela pública
   (sem a coluna de ação "Detalhes"). Cabeçalho institucional (Prefeitura + nome do portal + TCM-PA +
   data/hora) e rodapé padrão (`Desenvolvedor: DEV PAULO CÉSAR — GESTOR DE INFORMAÇÃO — UFPA`, sem dado
   pessoal) em todos os formatos; no PDF o rodapé repete em toda página via `didDrawPage` do
   jsPDF-autoTable. Bibliotecas via CDN: `xlsx@0.18.5`, `jspdf@2.5.1`, `jspdf-autotable@3.8.2`. Base
   legal: Art. 8º, § 3º, II, Lei 12.527/2011 + item "Gravação de relatórios em diversos formatos
   eletrônicos" da Matriz.
3. **Botão "❓ Base legal"** — ao lado da Busca Avançada e do Exportar Dados, abre `Swal.fire()`
   (SweetAlert2, CDN `sweetalert2@11` adicionado ao `<head>`) citando o artigo da LAI + o ponto de
   controle correspondente da Matriz de Fiscalização.
4. Verificado: `php -l` sem erros; nenhuma referência residual a "emenda"/domínio de Emendas
   Parlamentares no código copiado (só o link legítimo de navegação cruzada entre portais no bloco
   "Transparência PSJP").
5. **Agrupamento mensal dentro do ano** (adicionado 14/08/2026) — ponto de controle exato que motivou:
   IN nº 11/2021/TCMPA, Anexo Único — Matriz de Fiscalização, item **"DESPESAS / COMUM / Essencial /
   Despesas com Diárias" (peso 3)**, que exige apresentar as informações de diárias **"mês a mês"**
   (beneficiário, período, destino, valor) e, quando não houver diária no período, **"declaração
   informando tal situação"**. Implementação em `renderTabelaPortarias()`: ao trocar o chip de ano, a
   tabela é dividida em 12 `<section class="mes-secao">` (Janeiro a Dezembro do ano ativo); o mês de
   cada registro é extraído de `dataPortaria` (`_mesDaDataPortaria()`, regex sobre `dd/mm/aaaa`) — a
   data de publicação da portaria, por ser o dado mais estável dos 16 registros já validados. Mês sem
   registro mostra `.aviso-mes-vazio` com o texto "Não houve concessão de diárias no mês de
   [Mês]/[Ano]." em vez de ficar omitido. A mensagem de ano inteiro vazio ("NÃO HOUVE PORTARIA DE
   DIÁRIA neste exercício") foi mantida sem alteração — cobre a declaração anual sem precisar listar
   os 12 meses individualmente.
   - **Decisão sobre Busca Avançada + agrupamento mensal:** o resultado da busca (`pesquisarPortarias`)
     **não** foi agrupado por mês — continua como lista simples em uma única tabela, via as mesmas
     funções auxiliares (`_linhaPortariaHtml()`, `_theadPortariasHtml()`) reaproveitadas de
     `renderTabelaPortarias()`. Motivo: a busca cruza vários exercícios ao mesmo tempo (via
     `_prefetchTodosOsAnos()`), então "mês/ano" deixaria de ser uma chave única de agrupamento
     coerente. `_dadosExibidosAtualmente` continua um array plano nos dois fluxos (ano completo
     agrupado por mês, ou busca filtrada em lista simples), então a Exportação de Dados (XLSX/TXT/
     CSV/PDF) não precisou de nenhuma alteração — sempre exporta a lista plana de portarias
     correspondente ao que está visível.

Decisões de adaptação:
- Campo "Status" do modelo de Emendas (calculado) não se aplica a portarias — não foi trazido.
- Faixa de data (Data da Portaria) usa `<input type="date">` comparando com `dataPortaria` (formato
  `dd/mm/aaaa` no cadastro) convertido para ISO via `parseDataBRparaISO()`.
- Export de valores usa `formatarValor()` já existente no portal (prefixo `R$`, formato pt-BR).

---

## 9) Base Legal

- Lei nº 12.527/2011 — Lei de Acesso à Informação (LAI)
- Lei Complementar nº 101/2000 — Lei de Responsabilidade Fiscal
- Lei nº 13.146/2015 — Lei Brasileira de Inclusão (acessibilidade)
- eMAG — Modelo de Acessibilidade em Governo Eletrônico

---

*Memória Central do Projeto · Analista: Claude Sênior (CONGEINFO)*
