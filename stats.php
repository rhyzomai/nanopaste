<?php
// ── Coleta de dados ───────────────────────────────────────────────────────────
$baseDir = __DIR__ . '/categorias';

$statsCat   = [];   // [cat => ['total' => int, 'dias' => [data => count]]]
$volumeDia  = [];   // [data => count]  — global, todos as categorias

if (is_dir($baseDir)) {
    $cats = array_filter(glob($baseDir . '/*') ?: [], 'is_dir');
    foreach ($cats as $catPath) {
        $cat   = basename($catPath);
        $total = 0;
        $dias  = [];

        $dataDirs = array_filter(glob($catPath . '/*') ?: [], 'is_dir');
        foreach ($dataDirs as $dataPath) {
            $data  = basename($dataPath);
            $arqs  = glob($dataPath . '/*.txt') ?: [];
            $count = count($arqs);
            if ($count > 0) {
                $total        += $count;
                $dias[$data]   = $count;
                $volumeDia[$data] = ($volumeDia[$data] ?? 0) + $count;
            }
        }

        if ($total > 0) {
            $statsCat[$cat] = ['total' => $total, 'dias' => $dias];
        }
    }
}

// Ordena categorias por total desc
uasort($statsCat, fn($a, $b) => $b['total'] - $a['total']);

// ── Métricas gerais ───────────────────────────────────────────────────────────
$totalGeral   = array_sum(array_column($statsCat, 'total'));
$totalCats    = count($statsCat);
$totalDias    = count($volumeDia);
$mediaDia     = $totalDias > 0 ? round($totalGeral / $totalDias, 1) : 0;
$pico         = $totalDias > 0 ? max($volumeDia) : 0;

// Categoria mais ativa
$catTop = '';
$catTopTotal = 0;
foreach ($statsCat as $c => $s) {
    if ($s['total'] > $catTopTotal) { $catTop = $c; $catTopTotal = $s['total']; }
}

// ── Gráfico: volume diário global (últimos 60 dias ou todos se < 60) ──────────
ksort($volumeDia);
$chartLabels = array_keys($volumeDia);
$chartData   = array_values($volumeDia);

// Formata labels para exibição (20251201 → 01/12)
$chartLabelsFormatted = array_map(function($d) {
    return strlen($d) === 8 ? substr($d,6,2).'/'.substr($d,4,2) : $d;
}, $chartLabels);

// ── Gráfico: top 8 categorias ─────────────────────────────────────────────────
$topCats   = array_slice($statsCat, 0, 8, true);
$barLabels = array_keys($topCats);
$barData   = array_map(fn($s) => $s['total'], $topCats);

// Paleta para barras
$barColors = ['#1a1916','#4a4843','#7a7770','#a0a09a','#c8c6c0','#dddbd5','#eceae4','#f5f4f0'];

// ── Média por dia por categoria ───────────────────────────────────────────────
foreach ($statsCat as $cat => &$s) {
    $d = count($s['dias']);
    $s['media'] = $d > 0 ? round($s['total'] / $d, 1) : 0;
}
unset($s);

// ── Data formatada ────────────────────────────────────────────────────────────
function fmt(string $d): string {
    return strlen($d) === 8
        ? substr($d,6,2).'/'.substr($d,4,2).'/'.substr($d,0,4)
        : $d;
}

$jsonLabelsLine = json_encode($chartLabelsFormatted);
$jsonDataLine   = json_encode($chartData);
$jsonLabelsBar  = json_encode($barLabels);
$jsonDataBar    = json_encode(array_values($barData));
$jsonColors     = json_encode(array_slice($barColors, 0, count($barLabels)));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Estatísticas</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@300;400;500&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --bg:      #f5f4f0;
    --surface: #ffffff;
    --border:  #dddbd5;
    --text:    #1a1916;
    --muted:   #8a877f;
    --accent:  #1a1916;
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
    max-width: 760px;
    margin: 0 auto;
    width: 100%;
  }

  /* ── Cabeçalho ── */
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

  /* ── Nav ── */
  .nav-links {
    display: flex;
    gap: 1.5rem;
    margin-bottom: 2rem;
  }

  .nav-link {
    font-family: var(--mono);
    font-size: .78rem;
    color: var(--muted);
    text-decoration: none;
    border-bottom: 1px solid var(--border);
    transition: color .15s;
  }

  .nav-link:hover { color: var(--text); }

  /* ── Cards de métricas ── */
  .metrics {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: .75rem;
    margin-bottom: 2.5rem;
  }

  .metric {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1.1rem 1.2rem;
  }

  .metric-value {
    font-family: var(--mono);
    font-size: 1.9rem;
    font-weight: 500;
    line-height: 1;
    letter-spacing: -.02em;
  }

  .metric-label {
    font-family: var(--mono);
    font-size: .7rem;
    letter-spacing: .07em;
    text-transform: uppercase;
    color: var(--muted);
    margin-top: .4rem;
  }

  /* ── Seção ── */
  .section {
    margin-bottom: 2.5rem;
  }

  .section-label {
    font-family: var(--mono);
    font-size: .72rem;
    letter-spacing: .09em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: .9rem;
  }

  /* ── Gráficos ── */
  .chart-wrap {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1.4rem 1.4rem 1rem;
  }

  .chart-wrap canvas {
    max-height: 220px;
    width: 100% !important;
  }

  /* ── Tabela de categorias ── */
  .table-wrap {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
  }

  table {
    width: 100%;
    border-collapse: collapse;
  }

  thead tr {
    background: var(--bg);
    border-bottom: 1px solid var(--border);
  }

  th {
    font-family: var(--mono);
    font-size: .7rem;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--muted);
    padding: .6rem 1rem;
    text-align: left;
    font-weight: 500;
  }

  th.r, td.r { text-align: right; }

  td {
    font-family: var(--mono);
    font-size: .82rem;
    padding: .6rem 1rem;
    border-bottom: 1px solid var(--border);
    color: var(--text);
  }

  tr:last-child td { border-bottom: none; }

  tr:hover td { background: var(--bg); }

  /* ── Barra de progresso inline ── */
  .bar-cell {
    display: flex;
    align-items: center;
    gap: .7rem;
  }

  .bar-track {
    flex: 1;
    height: 4px;
    background: var(--border);
    border-radius: 2px;
    overflow: hidden;
    min-width: 60px;
  }

  .bar-fill {
    height: 100%;
    background: var(--accent);
    border-radius: 2px;
    transition: width .4s ease;
  }

  .bar-num {
    font-size: .78rem;
    color: var(--muted);
    min-width: 2.5rem;
    text-align: right;
  }

  /* ── Rank badge ── */
  .rank {
    color: var(--muted);
    font-size: .75rem;
  }

  .rank-1 { color: var(--text); font-weight: 500; }

  /* ── Link categoria ── */
  td a {
    color: var(--text);
    text-decoration: none;
    border-bottom: 1px solid var(--border);
    transition: border-color .15s;
  }

  td a:hover { border-color: var(--text); }

  /* ── Empty state ── */
  .empty {
    font-family: var(--mono);
    font-size: .85rem;
    color: var(--muted);
    padding: 2rem 0;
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
</style>
</head>
<body>
<main>

  <div class="page-header">
    <h1>Estatísticas</h1>
    <p>Volume, médias e categorias mais ativas</p>
  </div>

  <div class="nav-links">
    <a class="nav-link" href="index.php">← Novo registro</a>
    <a class="nav-link" href="categorias.php">← Explorar categorias</a>
    <a class="nav-link" href="busca.php">← Busca</a>
  </div>

  <?php if ($totalGeral === 0): ?>
    <p class="empty">Nenhum dado encontrado em /categorias.</p>
  <?php else: ?>

  <!-- ── Métricas gerais ── -->
  <div class="section">
    <div class="section-label">Visão geral</div>
    <div class="metrics">
      <div class="metric">
        <div class="metric-value"><?= number_format($totalGeral) ?></div>
        <div class="metric-label">Arquivos total</div>
      </div>
      <div class="metric">
        <div class="metric-value"><?= $totalCats ?></div>
        <div class="metric-label">Categorias</div>
      </div>
      <div class="metric">
        <div class="metric-value"><?= $totalDias ?></div>
        <div class="metric-label">Dias com registro</div>
      </div>
      <div class="metric">
        <div class="metric-value"><?= $mediaDia ?></div>
        <div class="metric-label">Média / dia</div>
      </div>
      <div class="metric">
        <div class="metric-value"><?= $pico ?></div>
        <div class="metric-label">Pico diário</div>
      </div>
    </div>
  </div>

  <!-- ── Gráfico: volume diário ── -->
  <?php if (!empty($chartData)): ?>
  <div class="section">
    <div class="section-label">Volume diário — todos as categorias</div>
    <div class="chart-wrap">
      <canvas id="chartLine"></canvas>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── Gráfico: top categorias ── -->
  <?php if (count($statsCat) > 1): ?>
  <div class="section">
    <div class="section-label">Top categorias por volume</div>
    <div class="chart-wrap">
      <canvas id="chartBar"></canvas>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── Tabela detalhada ── -->
  <div class="section">
    <div class="section-label">Detalhamento por categoria</div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Categoria</th>
            <th class="r">Arquivos</th>
            <th class="r">Dias</th>
            <th class="r">Média/dia</th>
            <th>Participação</th>
          </tr>
        </thead>
        <tbody>
          <?php $rank = 1; foreach ($statsCat as $cat => $s):
            $pct = $totalGeral > 0 ? round($s['total'] / $totalGeral * 100, 1) : 0;
          ?>
          <tr>
            <td><span class="rank rank-<?= $rank ?>"><?= $rank ?></span></td>
            <td><a href="categorias.php?cat=<?= urlencode($cat) ?>"><?= htmlspecialchars($cat) ?></a></td>
            <td class="r"><?= number_format($s['total']) ?></td>
            <td class="r"><?= count($s['dias']) ?></td>
            <td class="r"><?= $s['media'] ?></td>
            <td>
              <div class="bar-cell">
                <div class="bar-track">
                  <div class="bar-fill" style="width:<?= $pct ?>%"></div>
                </div>
                <span class="bar-num"><?= $pct ?>%</span>
              </div>
            </td>
          </tr>
          <?php $rank++; endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php endif; ?>
</main>

<footer>
  <a href="https://wa.me/SEU_NUMERO" target="_blank" rel="noopener">
    <svg viewBox="0 0 24 24"><path d="M20.52 3.48A11.93 11.93 0 0 0 12 0C5.37 0 0 5.37 0 12c0 2.11.55 4.16 1.6 5.97L0 24l6.22-1.57A11.94 11.94 0 0 0 12 24c6.63 0 12-5.37 12-12 0-3.21-1.25-6.22-3.48-8.52zM12 22c-1.85 0-3.66-.5-5.24-1.44l-.37-.22-3.69.93.99-3.58-.24-.38A9.94 9.94 0 0 1 2 12C2 6.48 6.48 2 12 2s10 4.48 10 10-4.48 10-10 10zm5.44-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.47-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.6-.92-2.2-.24-.57-.49-.5-.67-.51l-.57-.01c-.2 0-.52.07-.79.37-.27.3-1.03 1.01-1.03 2.46s1.06 2.85 1.2 3.05c.15.2 2.08 3.18 5.04 4.46.7.3 1.25.48 1.68.62.7.22 1.34.19 1.85.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35z"/></svg>
    WhatsApp
  </a>
  <a href="https://facebook.com/SUA_PAGINA" target="_blank" rel="noopener">
    <svg viewBox="0 0 24 24"><path d="M24 12.07C24 5.41 18.63 0 12 0S0 5.41 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.04V9.41c0-3.02 1.8-4.7 4.54-4.7 1.31 0 2.68.24 2.68.24v2.97h-1.51c-1.49 0-1.95.93-1.95 1.88v2.27h3.32l-.53 3.49h-2.79V24C19.61 23.1 24 18.1 24 12.07z"/></svg>
    Facebook
  </a>
</footer>

<script>
Chart.defaults.font.family = "'DM Mono', monospace";
Chart.defaults.color = '#8a877f';

const gridColor  = '#dddbd5';
const accentColor = '#1a1916';

// ── Gráfico de linha — volume diário ─────────────────────────────────────────
const lineCtx = document.getElementById('chartLine');
if (lineCtx) {
  new Chart(lineCtx, {
    type: 'line',
    data: {
      labels: <?= $jsonLabelsLine ?>,
      datasets: [{
        data: <?= $jsonDataLine ?>,
        borderColor: accentColor,
        backgroundColor: 'rgba(26,25,22,0.06)',
        borderWidth: 1.5,
        pointRadius: <?= count($chartData) > 30 ? 0 : 3 ?>,
        pointHoverRadius: 4,
        pointBackgroundColor: accentColor,
        tension: 0.3,
        fill: true,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#ffffff',
          borderColor: gridColor,
          borderWidth: 1,
          titleColor: accentColor,
          bodyColor: '#8a877f',
          padding: 10,
          callbacks: {
            title: ctx => ctx[0].label,
            label: ctx => ctx.parsed.y + ' arquivo' + (ctx.parsed.y !== 1 ? 's' : ''),
          }
        }
      },
      scales: {
        x: {
          grid: { color: gridColor, drawBorder: false },
          ticks: {
            maxTicksLimit: 10,
            maxRotation: 0,
            font: { size: 10 },
          }
        },
        y: {
          grid: { color: gridColor, drawBorder: false },
          ticks: {
            stepSize: 1,
            font: { size: 10 },
          },
          beginAtZero: true,
        }
      }
    }
  });
}

// ── Gráfico de barras — top categorias ───────────────────────────────────────
const barCtx = document.getElementById('chartBar');
if (barCtx) {
  new Chart(barCtx, {
    type: 'bar',
    data: {
      labels: <?= $jsonLabelsBar ?>,
      datasets: [{
        data: <?= $jsonDataBar ?>,
        backgroundColor: <?= $jsonColors ?>,
        borderRadius: 3,
        borderSkipped: false,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#ffffff',
          borderColor: gridColor,
          borderWidth: 1,
          titleColor: accentColor,
          bodyColor: '#8a877f',
          padding: 10,
          callbacks: {
            label: ctx => ctx.parsed.y + ' arquivo' + (ctx.parsed.y !== 1 ? 's' : ''),
          }
        }
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: { font: { size: 10 }, maxRotation: 30 }
        },
        y: {
          grid: { color: gridColor, drawBorder: false },
          ticks: { stepSize: 1, font: { size: 10 } },
          beginAtZero: true,
        }
      }
    }
  });
}
</script>
</body>
</html>