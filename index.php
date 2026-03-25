<?php
$mensagem    = '';
$tipoMensagem = '';
$linkArquivo  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoria = isset($_POST['categoria']) ? trim($_POST['categoria']) : '';
    $texto     = isset($_POST['texto'])     ? trim($_POST['texto'])     : '';

    // Validações
    if ($categoria === '' || $texto === '') {
        $mensagem = 'Preencha todos os campos.';
        $tipoMensagem = 'erro';
    } elseif (mb_strlen($categoria) > 50) {
        $mensagem = 'A categoria deve ter no máximo 50 caracteres.';
        $tipoMensagem = 'erro';
    } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $categoria)) {
        $mensagem = 'A categoria aceita apenas letras e números.';
        $tipoMensagem = 'erro';
    } elseif (mb_strlen($texto) > 500) {
        $mensagem = 'O texto deve ter no máximo 500 caracteres.';
        $tipoMensagem = 'erro';
    } else {
        // Monta caminhos
        $dataDir  = date('Ymd');
        $horaNome = date('His') . '_' . substr(microtime(false), 2, 3);
        $dir      = __DIR__ . '/categorias/' . $categoria . '/' . $dataDir;

        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $arquivo    = $dir . '/' . $horaNome . '.txt';
        $arquivoUrl = 'categorias/' . $categoria . '/' . $dataDir . '/' . $horaNome . '.txt';

        if (file_exists($arquivo)) {
            $mensagem = 'Arquivo já existe. Nenhum dado foi escrito.';
            $tipoMensagem = 'aviso';
        } else {
            $fp = fopen($arquivo, 'x');
            if ($fp !== false) {
                fwrite($fp, $texto);
                fclose($fp);
                $mensagem = 'Conteúdo salvo com sucesso!';
                $tipoMensagem = 'sucesso';
                $linkArquivo  = $arquivoUrl;
            } else {
                $mensagem = 'Erro ao criar o arquivo.';
                $tipoMensagem = 'erro';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registrar Conteúdo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@300;400;500&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --bg:       #f5f4f0;
    --surface:  #ffffff;
    --border:   #dddbd5;
    --text:     #1a1916;
    --muted:    #8a877f;
    --accent:   #1a1916;
    --sucesso:  #2d6a4f;
    --erro:     #9b2335;
    --aviso:    #7d5a00;
    --radius:   4px;
    --mono:     'DM Mono', monospace;
    --sans:     'DM Sans', sans-serif;
  }

  html, body {
    height: 100%;
  }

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

  /* ── Layout ── */
  main {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 3rem 1.5rem;
  }

  .card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 2.5rem 2.8rem;
    width: 100%;
    max-width: 480px;
  }

  /* ── Header do card ── */
  .card-header {
    margin-bottom: 2rem;
    border-bottom: 1px solid var(--border);
    padding-bottom: 1.25rem;
  }

  .card-header h1 {
    font-family: var(--mono);
    font-size: 1rem;
    font-weight: 500;
    letter-spacing: .04em;
    text-transform: uppercase;
  }

  .card-header p {
    color: var(--muted);
    font-size: .82rem;
    margin-top: .3rem;
    font-family: var(--mono);
  }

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

  /* ── Campos ── */
  .field {
    margin-bottom: 1.4rem;
  }

  label {
    display: block;
    font-family: var(--mono);
    font-size: .75rem;
    font-weight: 500;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: .45rem;
  }

  input[type="text"],
  textarea {
    width: 100%;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: .65rem .85rem;
    font-family: var(--sans);
    font-size: .9rem;
    color: var(--text);
    background: var(--bg);
    transition: border-color .15s, background .15s;
    outline: none;
    resize: none;
  }

  input[type="text"]:focus,
  textarea:focus {
    border-color: var(--accent);
    background: #fff;
  }

  textarea { height: 140px; }

  .counter {
    text-align: right;
    font-family: var(--mono);
    font-size: .72rem;
    color: var(--muted);
    margin-top: .3rem;
  }

  .counter.over { color: var(--erro); }

  /* ── Botão ── */
  button[type="submit"] {
    width: 100%;
    background: var(--accent);
    color: #fff;
    border: none;
    border-radius: var(--radius);
    padding: .75rem 1rem;
    font-family: var(--mono);
    font-size: .82rem;
    letter-spacing: .08em;
    text-transform: uppercase;
    cursor: pointer;
    transition: opacity .15s;
    margin-top: .3rem;
  }

  button[type="submit"]:hover { opacity: .8; }

  /* ── Mensagem de retorno ── */
  .msg {
    border-radius: var(--radius);
    padding: .7rem 1rem;
    font-family: var(--mono);
    font-size: .8rem;
    margin-bottom: 1.5rem;
    border-left: 3px solid;
  }

  .msg.sucesso { background: #edf7f2; color: var(--sucesso); border-color: var(--sucesso); }
  .msg.erro    { background: #fdf1f2; color: var(--erro);    border-color: var(--erro);    }
  .msg.aviso   { background: #fdf8ec; color: var(--aviso);   border-color: var(--aviso);   }

  .msg-link {
    display: inline-block;
    margin-top: .5rem;
    font-family: var(--mono);
    font-size: .78rem;
    color: inherit;
    text-decoration: underline;
    text-underline-offset: 3px;
    opacity: .85;
    transition: opacity .15s;
  }
  .msg-link:hover { opacity: 1; }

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

  footer a svg {
    width: 15px;
    height: 15px;
    flex-shrink: 0;
    fill: currentColor;
  }
</style>
</head>
<body>

<main>
  <div class="card">

    <div class="card-header">
      <h1>Registrar conteúdo</h1>
      <p><a class="nav-link" href="categorias.php">Categorias → </a> <a class="nav-link" href="stats.php">Stats → </a> <a class="nav-link" href="reply.php">Reply → </a> <a class="nav-link" href="README.txt">README → </a></p>
    </div>

    <?php if ($mensagem): ?>
      <div class="msg <?= htmlspecialchars($tipoMensagem) ?>">
        <?= htmlspecialchars($mensagem) ?>
        <?php if ($linkArquivo): ?>
          <a class="msg-link" href="<?= htmlspecialchars($linkArquivo) ?>" target="_blank" rel="noopener">
            ↗ Abrir arquivo
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="" novalidate>

      <div class="field">
        <label for="categoria">Categoria</label>
        <input
          type="text"
          id="categoria"
          name="categoria"
          maxlength="50"
          placeholder="somente letras e números"
          value="<?= isset($_POST['categoria']) ? htmlspecialchars($_POST['categoria']) : '' ?>"
          autocomplete="off"
          oninput="
            this.value = this.value.replace(/[^a-zA-Z0-9]/g, '');
            document.getElementById('cc').textContent = this.value.length + '/50';
            document.getElementById('cc').className = 'counter' + (this.value.length >= 50 ? ' over' : '');
          "
        >
        <div class="counter" id="cc">
          <?= isset($_POST['categoria']) ? mb_strlen(preg_replace('/[^a-zA-Z0-9]/','',$_POST['categoria'])) : 0 ?>/50
        </div>
      </div>

      <div class="field">
        <label for="texto">Texto</label>
        <textarea
          id="texto"
          name="texto"
          maxlength="500"
          placeholder="até 500 caracteres…"
          oninput="
            document.getElementById('tc').textContent = this.value.length + '/500';
            document.getElementById('tc').className = 'counter' + (this.value.length >= 500 ? ' over' : '');
          "
        ><?= isset($_POST['texto']) ? htmlspecialchars($_POST['texto']) : '' ?></textarea>
        <div class="counter" id="tc">
          <?= isset($_POST['texto']) ? mb_strlen($_POST['texto']) : 0 ?>/500
        </div>
      </div>

      <button type="submit">Salvar</button>

    </form>
  </div>
</main>

<footer>
  <!-- Substitua os hrefs pelos seus links reais -->
  <a href="https://filevenda.neocities.org/" target="_blank" rel="noopener">
    More
  </a>

  <a href="https://sourceforge.net/projects/nanopaste/" target="_blank" rel="noopener">
    Sourcecode
  </a>
</footer>

</body>
</html>