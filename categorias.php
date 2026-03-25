<?php

// ── Helpers ──────────────────────────────────────────────────────────────────

function listarDirs(string $path, int $limite = 100): array {

    if (!is_dir($path)) return [];

    $dirs = array_filter(glob($path . '/*'), 'is_dir');

    usort($dirs, fn($a, $b) => strcmp(basename($a), basename($b)));

    return array_slice(array_map('basename', $dirs), 0, $limite);

}

function dirExiste(string $base, string $nome): bool {

    if (!preg_match('/^[a-zA-Z0-9]+$/', $nome)) return false;

    return is_dir($base . '/' . $nome);

}

// ── Parâmetros da URL ─────────────────────────────────────────────────────────

$baseDir  = __DIR__ . '/categorias';

$busca    = isset($_GET['busca'])    ? trim($_GET['busca'])    : '';

$catSel   = isset($_GET['cat'])      ? trim($_GET['cat'])      : '';

$dataSel  = isset($_GET['data'])     ? trim($_GET['data'])     : '';

// Sanitize – apenas alfanumérico para categoria, apenas dígitos para data

if (!preg_match('/^[a-zA-Z0-9]*$/', $catSel))   $catSel  = '';

if (!preg_match('/^\d*$/',           $dataSel))  $dataSel = '';

// ── Lógica de visualização ────────────────────────────────────────────────────

$categorias   = listarDirs($baseDir);           // lista principal (máx 100)

$msgBusca     = '';

$subdirs      = [];

$arquivos     = [];

$conteudos    = [];

// Busca manual

if ($busca !== '') {

    if (!preg_match('/^[a-zA-Z0-9]+$/', $busca)) {

        $msgBusca = 'Use apenas letras e números na busca.';

    } elseif (dirExiste($baseDir, $busca)) {

        $catSel  = $busca;

        $dataSel = '';

    } else {

        $msgBusca = "Diretório \"" . htmlspecialchars($busca) . "\" não encontrado.";

    }

}

// Subdirectórios da categoria selecionada

if ($catSel !== '') {

    $subdirs = listarDirs($baseDir . '/' . $catSel);

    rsort($subdirs); // decrescente (data mais recente primeiro)

}

// Arquivos do subdiretório selecionado

if ($catSel !== '' && $dataSel !== '') {

    $dirArq = $baseDir . '/' . $catSel . '/' . $dataSel;

    if (is_dir($dirArq)) {

        $arquivos = array_filter(glob($dirArq . '/*.txt'), 'is_file');

        // ordem decrescente pelo nome do arquivo

        usort($arquivos, fn($a, $b) => strcmp(basename($b), basename($a)));

        foreach ($arquivos as $arq) {

            $conteudos[basename($arq)] = file_get_contents($arq);

        }

    }

}

// ── Breadcrumb helper ─────────────────────────────────────────────────────────

function qstr(array $params): string {

    return http_build_query(array_filter($params, fn($v) => $v !== ''));

}

?>

<!DOCTYPE html>

<html lang="pt-BR">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Explorar Categorias</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@300;400;500&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

<style>

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {

    --bg:      #f5f4f0;

    --surface: #ffffff;

    --border:  #dddbd5;

    --text:    #1a1916;

    --muted:   #8a877f;

    --accent:  #1a1916;

    --erro:    #9b2335;

    --aviso:   #7d5a00;

    --sucesso: #2d6a4f;

    --radius:  4px;

    --mono:    'DM Mono', monospace;

    --sans:    'DM Sans', sans-serif;

  }

  html, body { height: 100%; }

  body {

    font-family: var(--sans);

    background: var(--bg);

    color: var(--text);

    display: flex;

    flex-direction: column;

    min-height: 100vh;

    font-size: 15px;

    line-height: 1.6;

  }

  main {

    flex: 1;

    padding: 3rem 1.5rem;

    max-width: 680px;

    margin: 0 auto;

    width: 100%;

  }

  /* ── Cabeçalho da página ── */

  .page-header {

    margin-bottom: 2rem;

    border-bottom: 1px solid var(--border);

    padding-bottom: 1.25rem;

  }

  .page-header h1 {

    font-family: var(--mono);

    font-size: 1rem;

    font-weight: 500;

    letter-spacing: .04em;

    text-transform: uppercase;

  }

  .page-header p {

    color: var(--muted);

    font-size: .82rem;

    margin-top: .3rem;

    font-family: var(--mono);

  }

  /* ── Busca ── */

  .search-row {

    display: flex;

    gap: .6rem;

    margin-bottom: 1.8rem;

  }

  .search-row input {

    flex: 1;

    border: 1px solid var(--border);

    border-radius: var(--radius);

    padding: .6rem .85rem;

    font-family: var(--sans);

    font-size: .9rem;

    color: var(--text);

    background: var(--surface);

    outline: none;

    transition: border-color .15s;

  }

  .search-row input:focus { border-color: var(--accent); }

  .search-row button {

    background: var(--accent);

    color: #fff;

    border: none;

    border-radius: var(--radius);

    padding: .6rem 1.1rem;

    font-family: var(--mono);

    font-size: .78rem;

    letter-spacing: .07em;

    text-transform: uppercase;

    cursor: pointer;

    transition: opacity .15s;

    white-space: nowrap;

  }

  .search-row button:hover { opacity: .8; }

  /* ── Mensagem ── */

  .msg {

    border-radius: var(--radius);

    padding: .65rem 1rem;

    font-family: var(--mono);

    font-size: .8rem;

    margin-bottom: 1.4rem;

    border-left: 3px solid;

  }

  .msg.erro   { background: #fdf1f2; color: var(--erro);   border-color: var(--erro);   }

  .msg.aviso  { background: #fdf8ec; color: var(--aviso);  border-color: var(--aviso);  }

  .msg.info   { background: #edf7f2; color: var(--sucesso);border-color: var(--sucesso);}

  /* ── Breadcrumb ── */

  .breadcrumb {

    display: flex;

    align-items: center;

    gap: .4rem;

    font-family: var(--mono);

    font-size: .78rem;

    color: var(--muted);

    margin-bottom: 1.2rem;

    flex-wrap: wrap;

  }

  .breadcrumb a {

    color: var(--text);

    text-decoration: none;

    border-bottom: 1px solid var(--border);

    transition: border-color .15s;

  }

  .breadcrumb a:hover { border-color: var(--text); }

  .breadcrumb .sep { color: var(--border); }

  .breadcrumb .current { color: var(--text); font-weight: 500; }

  /* ── Seção de bloco ── */

  .section-label {

    font-family: var(--mono);

    font-size: .72rem;

    letter-spacing: .09em;

    text-transform: uppercase;

    color: var(--muted);

    margin-bottom: .75rem;

  }

  /* ── Grade de diretórios / chips ── */

  .dir-grid {

    display: flex;

    flex-wrap: wrap;

    gap: .5rem;

    margin-bottom: 2rem;

  }

  .dir-chip {

    display: inline-block;

    background: var(--surface);

    border: 1px solid var(--border);

    border-radius: var(--radius);

    padding: .4rem .85rem;

    font-family: var(--mono);

    font-size: .8rem;

    color: var(--text);

    text-decoration: none;

    transition: background .15s, border-color .15s;

    cursor: pointer;

  }

  .dir-chip:hover,

  .dir-chip.ativo {

    background: var(--accent);

    border-color: var(--accent);

    color: #fff;

  }

  .empty {

    font-family: var(--mono);

    font-size: .82rem;

    color: var(--muted);

    margin-bottom: 2rem;

  }

  /* ── Arquivos + conteúdo ── */

  .file-list { margin-bottom: 2rem; }

  .file-item {

    border: 1px solid var(--border);

    border-radius: var(--radius);

    background: var(--surface);

    margin-bottom: .75rem;

    overflow: hidden;

  }

  .file-item-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    padding: .65rem 1rem;

    border-bottom: 1px solid var(--border);

    background: var(--bg);

  }

  .file-name {

    font-family: var(--mono);

    font-size: .8rem;

    color: var(--muted);

  }

  .file-link {

    font-family: var(--mono);

    font-size: .75rem;

    color: var(--muted);

    text-decoration: none;

    border-bottom: 1px solid var(--border);

    transition: color .15s, border-color .15s;

  }

  .file-link:hover { color: var(--text); border-color: var(--text); }

  .file-content {

    padding: .85rem 1rem;

    font-family: var(--sans);

    font-size: .88rem;

    color: var(--text);

    white-space: pre-wrap;

    word-break: break-word;

    line-height: 1.65;

  }

  /* ── Footer ── */

  footer {

    border-top: 1px solid var(--border);

    padding: 1.1rem 1.5rem;

    display: flex;

    justify-content: center;

    gap: 2rem;

  }

  footer a {

    font-family: var(--mono);

    font-size: .78rem;

    letter-spacing: .05em;

    text-transform: uppercase;

    text-decoration: none;

    color: var(--muted);

    display: flex;

    align-items: center;

    gap: .45rem;

    transition: color .15s;

  }

  footer a:hover { color: var(--text); }

  footer a svg { width: 15px; height: 15px; flex-shrink: 0; fill: currentColor; }

  /* ── Link de navegação entre páginas ── */

  .nav-link {

    display: inline-block;

    font-family: var(--mono);

    font-size: .78rem;

    color: var(--muted);

    text-decoration: none;

    border-bottom: 1px solid var(--border);

    margin-bottom: 1.8rem;

    transition: color .15s;

  }

  .nav-link:hover { color: var(--text); }

</style>

</head>

<body>

<main>

  <div class="page-header">

    <h1>Explorar Categorias</h1>

    <p>Listagem de diretórios · máx. 100 resultados</p>

  </div>

  <a class="nav-link" href="index.php">← Novo registro</a>

  <!-- Busca -->

  <form method="GET" action="">

    <div class="search-row">

      <input

        type="text"

        name="busca"

        placeholder="verificar se uma categoria existe…"

        value="<?= htmlspecialchars($busca) ?>"

        maxlength="50"

        autocomplete="off"

        oninput="this.value = this.value.replace(/[^a-zA-Z0-9]/g, '')"

      >

      <button type="submit">Buscar</button>

    </div>

  </form>

  <!-- Mensagem de busca -->

  <?php if ($msgBusca): ?>

    <div class="msg erro"><?= $msgBusca ?></div>

  <?php endif; ?>

  <!-- Breadcrumb -->

  <?php if ($catSel !== ''): ?>

    <nav class="breadcrumb">

      <a href="categorias.php">categorias</a>

      <?php if ($dataSel !== ''): ?>

        <span class="sep">/</span>

        <a href="categorias.php?<?= qstr(['cat' => $catSel]) ?>"><?= htmlspecialchars($catSel) ?></a>

        <span class="sep">/</span>

        <span class="current"><?= htmlspecialchars($dataSel) ?></span>

      <?php else: ?>

        <span class="sep">/</span>

        <span class="current"><?= htmlspecialchars($catSel) ?></span>

      <?php endif; ?>

    </nav>

  <?php endif; ?>

  <!-- ── Nível 1: lista de categorias ── -->

  <?php if ($catSel === ''): ?>

    <div class="section-label">Categorias<?= count($categorias) > 0 ? ' (' . count($categorias) . ')' : '' ?></div>

    <?php if (empty($categorias)): ?>

      <p class="empty">Nenhuma categoria encontrada em /categorias.</p>

    <?php else: ?>

      <div class="dir-grid">

        <?php foreach ($categorias as $cat): ?>

          <a class="dir-chip" href="categorias.php?<?= qstr(['cat' => $cat]) ?>">

            <?= htmlspecialchars($cat) ?>

          </a>

        <?php endforeach; ?>

      </div>

    <?php endif; ?>

  <!-- ── Nível 2: subdirectórios da categoria ── -->

  <?php elseif ($dataSel === ''): ?>

    <div class="section-label">Datas em "<?= htmlspecialchars($catSel) ?>"<?= count($subdirs) > 0 ? ' (' . count($subdirs) . ')' : '' ?></div>

    <?php if (empty($subdirs)): ?>

      <p class="empty">Nenhum subdiretório encontrado.</p>

    <?php else: ?>

      <div class="dir-grid">

        <?php foreach ($subdirs as $sub): ?>

          <a class="dir-chip" href="categorias.php?<?= qstr(['cat' => $catSel, 'data' => $sub]) ?>">

            <?= htmlspecialchars($sub) ?>

          </a>

        <?php endforeach; ?>

      </div>

    <?php endif; ?>

  <!-- ── Nível 3: arquivos do subdiretório ── -->

  <?php else: ?>

    <div class="section-label">

      Arquivos em "<?= htmlspecialchars($catSel) ?>/<?= htmlspecialchars($dataSel) ?>"<?= count($arquivos) > 0 ? ' (' . count($arquivos) . ')' : '' ?>

    </div>

    <?php if (empty($arquivos)): ?>

      <p class="empty">Nenhum arquivo encontrado.</p>

    <?php else: ?>

      <div class="file-list">

        <?php foreach ($arquivos as $arq):

          $nome = basename($arq);

          $urlArq = 'categorias/' . urlencode($catSel) . '/' . urlencode($dataSel) . '/' . urlencode($nome);

        ?>

          <div class="file-item">

            <div class="file-item-header">

              <span class="file-name"><?= htmlspecialchars($nome) ?></span>

              <a class="file-link" href="reply.php?reply=<?= htmlspecialchars($urlArq) ?>" target="_blank" rel="noopener">↗ reply</a>

            </div>

            <div class="file-content"><?= htmlspecialchars($conteudos[$nome] ?? '') ?></div>

          </div>

        <?php endforeach; ?>

      </div>

    <?php endif; ?>

  <?php endif; ?>

</main>

<footer>

  <a href="https://wa.me/SEU_NUMERO" target="_blank" rel="noopener">

    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">

      <path d="M20.52 3.48A11.93 11.93 0 0 0 12 0C5.37 0 0 5.37 0 12c0 2.11.55 4.16 1.6 5.97L0 24l6.22-1.57A11.94 11.94 0 0 0 12 24c6.63 0 12-5.37 12-12 0-3.21-1.25-6.22-3.48-8.52zM12 22c-1.85 0-3.66-.5-5.24-1.44l-.37-.22-3.69.93.99-3.58-.24-.38A9.94 9.94 0 0 1 2 12C2 6.48 6.48 2 12 2s10 4.48 10 10-4.48 10-10 10zm5.44-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.47-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.6-.92-2.2-.24-.57-.49-.5-.67-.51l-.57-.01c-.2 0-.52.07-.79.37-.27.3-1.03 1.01-1.03 2.46s1.06 2.85 1.2 3.05c.15.2 2.08 3.18 5.04 4.46.7.3 1.25.48 1.68.62.7.22 1.34.19 1.85.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35z"/>

    </svg>

    WhatsApp

  </a>

  <a href="https://facebook.com/SUA_PAGINA" target="_blank" rel="noopener">

    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">

      <path d="M24 12.07C24 5.41 18.63 0 12 0S0 5.41 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.04V9.41c0-3.02 1.8-4.7 4.54-4.7 1.31 0 2.68.24 2.68.24v2.97h-1.51c-1.49 0-1.95.93-1.95 1.88v2.27h3.32l-.53 3.49h-2.79V24C19.61 23.1 24 18.1 24 12.07z"/>

    </svg>

    Facebook

  </a>

</footer>

</body>

</html>