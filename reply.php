<?php

session_start();

// Max size of each HTML page
$sizeLimit = 100 * 1024; // 100KB in bytes

// Allow finding pages based in the file extension and words in the filename
$morePages = 1; 

if (empty($_GET) && empty($_POST)) {
    // Auth display handled in HTML below
}

function sha256($message) {
    return hash('sha256', $message);
}

function performSearch() {
    if (isset($_GET['search'])) {
        $searchInput = trim($_GET['search']);
        if (empty($searchInput)) return;

        $isValidHash = preg_match('/^[a-fA-F0-9]{64}$/', $searchInput);
        $hash = $isValidHash ? $searchInput : sha256($searchInput);

        if (file_exists("data/$hash/index.html")) {
            header("Location: data/$hash/index.html");
            exit();
        } else {
            return 'not_found';
        }
    }
}

$searchError = '';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['search'])) {
    $result = performSearch();
    if ($result === 'not_found') {
        $searchError = 'No page found for that hash or keyword.';
    }
}

function check_sha256(string $input): string {
    $sha256_regex = '/^[a-f0-9]{64}$/';
    return preg_match($sha256_regex, $input) ? $input : hash('sha256', $input);
}

$reply = isset($_GET['reply']) ? $_GET['reply'] : '';

// ── POST handling ─────────────────────────────────────────────────────────────
$postMsg     = '';
$postMsgType = '';
$postLink    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $uploadDirBase = 'data';
    $ownersDir     = 'owners';
    $metadataDir   = 'metadata';
    $filesDir = 'files';

    foreach ([$uploadDirBase, $ownersDir, $metadataDir, $filesDir] as $d) {
        if (!is_dir($d)) mkdir($d, 0777, true);
    }

    if (isset($_POST['category']) && !empty($_POST['category'])) {
        $categoryText    = strtolower($_POST['category']);
        $fileContent     = null;
        $originalFileName = null;
        $fileExtension   = 'txt';
        $isTextContent   = false;

        if (isset($_FILES['uploaded_file']) && $_FILES['uploaded_file']['error'] === UPLOAD_ERR_OK) {
            $uploadedFile    = $_FILES['uploaded_file'];
            $fileContent     = file_get_contents($uploadedFile['tmp_name']);
            $originalFileName = strtolower($uploadedFile['name']);
            $fileExtension   = pathinfo($originalFileName, PATHINFO_EXTENSION);
            $isTextContent   = false;
        } elseif (isset($_POST['text_content']) && !empty($_POST['text_content'])) {
            $fileContent  = $_POST['text_content'];
            $date         = date("Y.m.d H:i:s");
            $originalFileName = htmlspecialchars(substr($fileContent, 0, 50)) . " ($date)";
            $isTextContent = true;
        }

        if ($fileContent !== null) {
            if (strtolower($fileExtension) === 'php') {
                $postMsg = 'Error: PHP files are not allowed!';
                $postMsgType = 'erro';
            } elseif ($_POST['category'] == ($_POST['text_content'] ?? '')) {
                $postMsg = "Error: Category can't be the same as text content.";
                $postMsgType = 'erro';
            } else {
                $fileHash     = hash('sha256', $fileContent);
                $categoryHash = check_sha256($categoryText);
                $fileNameWithExtension = $fileHash . '.' . $fileExtension;

                $fileUploadDir = $uploadDirBase . '/' . $fileHash;
                $categoryDir   = $uploadDirBase . '/' . $categoryHash;

                if (!is_dir($fileUploadDir)) mkdir($fileUploadDir, 0777, true);
                if (!is_dir($categoryDir))   mkdir($categoryDir,   0777, true);

                $destinationFilePath = 'files' . '/' . $fileNameWithExtension;

                if (file_exists($destinationFilePath)) {
                    $postMsg     = 'Error: File already exists!';
                    $postMsgType = 'erro';
                } else {
                    if ($isTextContent) {
                        $file = fopen($destinationFilePath, 'w');
                        fwrite($file, $fileContent);
                        fclose($file);
                        $fileSaved = true;
                    } else {
                        $fileSaved = move_uploaded_file($uploadedFile['tmp_name'], $destinationFilePath);
                    }

                    if ($fileSaved) {
                        // BTC / PIX
                        if (isset($_POST['btc']) && !empty($_POST['btc'])) {
                            $btcFilePath = $ownersDir . '/' . $fileHash;
                            if (!file_exists($btcFilePath)) {
                                $file = fopen($btcFilePath, 'w');
                                fwrite($file, $_POST['btc']);
                                fclose($file);
                            }
                        }

                        // Metadata
                        if (!empty($_POST['user']) && !empty($_POST['title']) &&
                            !empty($_POST['description']) && !empty($_POST['url'])) {
                            $metadata = [
                                'user'        => $_POST['user'],
                                'title'       => $_POST['title'],
                                'description' => $_POST['description'],
                                'url'         => $_POST['url'],
                            ];
                            $metadataFilePath = $metadataDir . '/' . $fileHash . '.json';
                            if (!file_exists($metadataFilePath)) {
                                $file = fopen($metadataFilePath, 'w');
                                fwrite($file, json_encode($metadata, JSON_PRETTY_PRINT));
                                fclose($file);
                            }
                        }

                        // Empty file in category folder
                        $categoryFilePath = $categoryDir . '/' . $fileNameWithExtension;
                        if (touch($categoryFilePath)) {

                            $contentHead = "<link rel='stylesheet' href='../../default.css'>"
                                         . "<script src='../../default.js'></script>"
                                         . "<script src='../../ads.js'></script>"
                                         . "<div id='ads' name='ads' class='ads'></div>"
                                         . "<div id='default' name='default' class='default'></div>";

                            // ── File hash folder index ──
                            $indexPathFileFolder = $fileUploadDir . '/index.html';
                            if (file_exists($indexPathFileFolder) && filesize($indexPathFileFolder) > $sizeLimit) {
                                $indexPathFileFolder = $fileUploadDir . '/index_' . date('Ymd') . '.html';
                            }
                            if (!file_exists($indexPathFileFolder)) {
                                $file = fopen($indexPathFileFolder, 'a');
                                fwrite($file, $contentHead);
                                fclose($file);
                            }

                            $fileImage = '';
                            $fileImageCategory = '';
                            if (isset($_POST['url']) && !empty($_POST['url'])) {
                                $fileImage         = '<a href="../../files/' . htmlspecialchars($_POST['url']) . '"><img src="../../files/' . htmlspecialchars($_POST['url']) . '" width="100%"></a><br>';
                                $fileImageCategory = $fileImage;
                            }
                            if (in_array(strtolower($fileExtension), ['jpg','png'])) {
                                $fileImage         = '<a href="../../files/' . htmlspecialchars($fileNameWithExtension) . '"><img src="../../files/' . htmlspecialchars($fileNameWithExtension) . '" width="100%"></a><br>';
                                $fileImageCategory = '<a href="../../files/' . htmlspecialchars($fileNameWithExtension) . '"><img src="../../files/' . htmlspecialchars($fileNameWithExtension) . '" width="100%"></a><br>';
                            }

                            $linkLike    = $fileImage . '<a href="../../like.php?reply=' . htmlspecialchars($fileHash) . '">Like</a> / ';
                            $linkReply   = $linkLike  . '<a href="../../reply.php?reply=' . htmlspecialchars($fileHash) . '">Reply</a> / ';
                            $linkToHash  = $linkReply . '<a href="../../files/' . htmlspecialchars($fileHash) . '/index.html">Open</a> : ';
                            $linkToFileFolderIndex = $linkToHash . '<a href="../../files/' . htmlspecialchars($fileNameWithExtension) . '">' . htmlspecialchars($originalFileName) . '</a><br>';

                            $indexContentFileFolder = file_get_contents($indexPathFileFolder);
                            if (strpos($indexContentFileFolder, $linkToFileFolderIndex) === false) {
                                $file = fopen($indexPathFileFolder, 'w');
                                fwrite($file, $indexContentFileFolder . $linkToFileFolderIndex);
                                fclose($file);
                            }

                            // ── Category folder index ──
                            $indexPathCategoryFolder = $categoryDir . '/index.html';
                            if (file_exists($indexPathCategoryFolder) && filesize($indexPathCategoryFolder) > $sizeLimit) {
                                $indexPathCategoryFolder = $categoryDir . '/index_' . date('Ymd') . '.html';
                            }
                            if (!file_exists($indexPathCategoryFolder)) {
                                $file = fopen($indexPathCategoryFolder, 'a');
                                fwrite($file, $contentHead);
                                fclose($file);
                            }

                            $categoryLike    = $fileImageCategory . '<a href="../../like.php?reply=' . htmlspecialchars($fileHash) . '">Like</a> / ';
                            $categoryReply   = $categoryLike      . '<a href="../../reply.php?reply=' . htmlspecialchars($fileHash) . '">Reply</a> / ';
                            $linkToHashCat   = $categoryReply     . '<a href="../' . htmlspecialchars($fileHash) . '/index.html">Open</a> : ';
                            $linkToCategoryFolderIndex = $linkToHashCat . '<a href="../../files/' . htmlspecialchars($fileNameWithExtension) . '">' . htmlspecialchars($originalFileName) . '</a><br>';

                            $indexContentCategoryFolder = file_get_contents($indexPathCategoryFolder);
                            if (strpos($indexContentCategoryFolder, $linkToCategoryFolderIndex) === false) {
                                $file = fopen($indexPathCategoryFolder, 'w');
                                fwrite($file, $indexContentCategoryFolder . $linkToCategoryFolderIndex);
                                fclose($file);
                            }

                            // ── Session user file ──
                            if (isset($_SESSION['user'])) {
                                $fileUserFolder = 'files';
                                if (!is_dir($fileUserFolder)) mkdir($fileUserFolder, 0777, true);
                                $usernameFilePath = $fileUserFolder . '/' . $fileHash . '.txt';
                                $file = fopen($usernameFilePath, 'w');
                                fwrite($file, hash('sha256', $_SESSION['user']));
                                fclose($file);
                            }

                            // ── morePages: index per word/extension ──
                            if ($morePages == 1) {
                                $originalFileNameNorm = strtolower($originalFileName);
                                if (isset($_SESSION['user'])) {
                                    $originalFileNameNorm .= '_' . strtolower($_SESSION['user']);
                                }
                                $originalFileNameNorm = str_replace([' ', '.'], '_', $originalFileNameNorm);
                                $pages = array_map('trim', explode('_', $originalFileNameNorm));

                                foreach ($pages as $page) {
                                    $pageHash   = hash('sha256', $page);
                                    $folder     = 'data/' . $pageHash;
                                    $folderFile = $folder . '/index.html';

                                    if (file_exists($folderFile) && filesize($folderFile) > $sizeLimit) {
                                        $folderFile = $folder . '/index_' . date('Ymd') . '.html';
                                    }
                                    if (!is_dir($folder)) mkdir($folder, 0777, true);

                                    $file = fopen($folderFile, 'w');
                                    fwrite($file, $indexContentCategoryFolder . $linkToCategoryFolderIndex);
                                    fclose($file);
                                }
                            }

                            $postMsg     = 'Content processed successfully!';
                            $postMsgType = 'sucesso';
                            $postLink    = $indexPathCategoryFolder;

                        } else {
                            $postMsg     = 'Error creating file in category folder.';
                            $postMsgType = 'erro';
                        }
                    } else {
                        $postMsg     = 'Error saving content.';
                        $postMsgType = 'erro';
                    }
                }
            }
        } else {
            $postMsg     = 'Please select a file or enter text content and provide a category.';
            $postMsgType = 'erro';
        }
    } else {
        $postMsg     = 'Please provide a category.';
        $postMsgType = 'erro';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upload · File & Text</title>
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

  /* ── Auth bar ── */
  .auth-bar {
    border-bottom: 1px solid var(--border);
    background: var(--surface);
    padding: .45rem 1.5rem;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: .75rem;
    font-family: var(--mono);
    font-size: .75rem;
  }

  .auth-bar span { color: var(--muted); }

  .auth-bar a {
    color: var(--text);
    text-decoration: none;
    border-bottom: 1px solid var(--border);
    transition: border-color .15s;
  }

  .auth-bar a:hover { border-color: var(--text); }

  /* ── Main layout ── */
  main {
    flex: 1;
    padding: 3rem 1.5rem;
    max-width: 520px;
    margin: 0 auto;
    width: 100%;
  }

  /* ── Page header ── */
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

  /* ── Reply badge ── */
  .reply-badge {
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: .35rem .75rem;
    font-family: var(--mono);
    font-size: .75rem;
    color: var(--muted);
    margin-bottom: 1.5rem;
  }

  .reply-badge strong { color: var(--text); word-break: break-all; }

  /* ── Search ── */
  .search-wrap {
    margin-bottom: 2rem;
  }

  .search-label {
    font-family: var(--mono);
    font-size: .72rem;
    letter-spacing: .09em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: .5rem;
    display: block;
  }

  .search-row {
    display: flex;
    gap: .5rem;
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

  /* ── Mensagens de resultado ── */
  .msg {
    border-radius: var(--radius);
    padding: .65rem 1rem;
    font-family: var(--mono);
    font-size: .8rem;
    margin-bottom: 1.5rem;
    border-left: 3px solid;
  }

  .msg.erro    { background: #fdf1f2; color: var(--erro);    border-color: var(--erro);    }
  .msg.aviso   { background: #fdf8ec; color: var(--aviso);   border-color: var(--aviso);   }
  .msg.sucesso { background: #edf7f2; color: var(--sucesso); border-color: var(--sucesso); }

  .msg-link {
    display: inline-block;
    margin-top: .4rem;
    font-size: .78rem;
    color: inherit;
    text-decoration: underline;
    text-underline-offset: 3px;
    opacity: .8;
  }

  /* ── Divisor ── */
  .section-divider {
    border: none;
    border-top: 1px solid var(--border);
    margin: 1.8rem 0;
  }

  /* ── Labels e campos ── */
  .field { margin-bottom: 1.3rem; }

  label, .field-label {
    display: block;
    font-family: var(--mono);
    font-size: .72rem;
    font-weight: 500;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: .45rem;
  }

  input[type="text"],
  input[type="url"],
  textarea {
    width: 100%;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: .65rem .85rem;
    font-family: var(--sans);
    font-size: .9rem;
    color: var(--text);
    background: var(--bg);
    outline: none;
    transition: border-color .15s, background .15s;
    resize: none;
  }

  input[type="text"]:focus,
  input[type="url"]:focus,
  textarea:focus {
    border-color: var(--accent);
    background: #fff;
  }

  input[readonly] {
    background: var(--bg);
    color: var(--muted);
    cursor: not-allowed;
  }

  textarea { min-height: 110px; }

  /* ── File input ── */
  .file-field {
    border: 1px dashed var(--border);
    border-radius: var(--radius);
    padding: .85rem 1rem;
    background: var(--bg);
    transition: border-color .15s;
    cursor: pointer;
    position: relative;
  }

  .file-field:hover { border-color: var(--accent); }

  .file-field input[type="file"] {
    position: absolute;
    inset: 0;
    opacity: 0;
    cursor: pointer;
    width: 100%;
    height: 100%;
  }

  .file-placeholder {
    font-family: var(--mono);
    font-size: .8rem;
    color: var(--muted);
    pointer-events: none;
    text-align: center;
  }

  .file-placeholder strong { color: var(--text); display: block; }

  /* ── Separator "or" ── */
  .or-row {
    display: flex;
    align-items: center;
    gap: .75rem;
    margin: 1rem 0;
  }

  .or-row::before, .or-row::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
  }

  .or-row span {
    font-family: var(--mono);
    font-size: .7rem;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--muted);
  }

  /* ── More options toggle ── */
  .toggle-link {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    font-family: var(--mono);
    font-size: .75rem;
    color: var(--muted);
    cursor: pointer;
    text-decoration: none;
    border: none;
    background: none;
    padding: 0;
    letter-spacing: .04em;
    transition: color .15s;
    margin-bottom: 1rem;
  }

  .toggle-link:hover { color: var(--text); }

  .toggle-link .arrow {
    display: inline-block;
    transition: transform .2s;
    font-style: normal;
  }

  .toggle-link.open .arrow { transform: rotate(90deg); }

  /* ── Optional fields panel ── */
  .optional-panel {
    display: none;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1.2rem;
    background: var(--surface);
    margin-bottom: 1.3rem;
  }

  .optional-panel.visible { display: block; }

  .optional-panel .field:last-child { margin-bottom: 0; }

  /* ── Submit ── */
  .submit-btn {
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
  }

  .submit-btn:hover { opacity: .8; }

  /* ── Footer ── */
  footer {
    border-top: 1px solid var(--border);
    padding: 1.1rem 1.5rem;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 2rem;
  }

  .footer-copy {
    font-family: var(--mono);
    font-size: .72rem;
    color: var(--muted);
    letter-spacing: .04em;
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

<!-- Auth bar -->
<div class="auth-bar">
  <?php if (isset($_SESSION['user'])): ?>
    <span><?= htmlspecialchars($_SESSION['user']) ?></span>
    <a href="logout.php">Logout</a>
  <?php else: ?>
    <a href="index.php">Index</a>
  <?php endif; ?>
</div>

<main>

  <div class="page-header">
    <h1>Upload · File &amp; Text</h1>
    <p>Store content indexed by category hash</p>
  </div>

  <!-- Reply badge -->
  <?php if ($reply !== ''): ?>
    <div class="reply-badge">
      ↩ Replying to <strong><?= htmlspecialchars($reply) ?></strong>
    </div>
  <?php endif; ?>

  <!-- Feedback POST -->
  <?php if ($postMsg !== ''): ?>
    <div class="msg <?= htmlspecialchars($postMsgType) ?>">
      <?= htmlspecialchars($postMsg) ?>
      <?php if ($postLink !== ''): ?>
        <a class="msg-link" href="<?= htmlspecialchars($postLink) ?>" target="_blank" rel="noopener">↗ Open category index</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <!-- Search -->
  <div class="search-wrap">
    <span class="search-label">Search by hash or keyword</span>
    <form method="GET" action="" class="search-row">
      <input
        type="text"
        name="search"
        placeholder="SHA-256 hash or plain text…"
        value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>"
        autocomplete="off"
      >
      <button type="submit">Search</button>
    </form>
    <?php if ($searchError): ?>
      <div class="msg erro" style="margin-top:.75rem;margin-bottom:0"><?= htmlspecialchars($searchError) ?></div>
    <?php endif; ?>
  </div>

  <hr class="section-divider">

  <!-- Upload form -->
  <form
    action="<?= htmlspecialchars($_SERVER['PHP_SELF']) . ($reply !== '' ? '?reply=' . urlencode($reply) : '') ?>"
    method="POST"
    enctype="multipart/form-data"
  >
    <!-- File upload -->
    <div class="field">
      <label>File</label>
      <div class="file-field" id="fileField">
        <input type="file" name="uploaded_file" id="uploaded_file"
               onchange="document.getElementById('filePlaceholder').innerHTML =
                 '<strong>' + (this.files[0] ? this.files[0].name : 'Choose a file') + '</strong>'">
        <div class="file-placeholder" id="filePlaceholder">
          <strong>Choose a file</strong>
          click to browse
        </div>
      </div>
    </div>

    <div class="or-row"><span>or</span></div>

    <!-- Text content -->
    <div class="field">
      <label for="text_content">Text content</label>
      <textarea
        name="text_content"
        id="text_content"
        placeholder="Paste or type text content here…"
      ></textarea>
    </div>

    <!-- Category -->
    <div class="field">
      <label for="category">Category <span style="font-weight:300;text-transform:none;letter-spacing:0">(required)</span></label>
      <input
        type="text"
        name="category"
        id="category"
        value="<?= $reply !== '' ? htmlspecialchars($reply) : '' ?>"
        placeholder="Category name or hash"
        <?= $reply !== '' ? 'readonly' : '' ?>
        required
      >
    </div>

    <!-- More options toggle -->
    <button type="button" class="toggle-link" id="toggleBtn" onclick="toggleOptions()">
      <i class="arrow">›</i> More options
    </button>

    <div class="optional-panel" id="optionalPanel">
      <div class="field">
        <label for="btc">BTC / PIX address</label>
        <input type="text" name="btc" id="btc" placeholder="Optional payment address">
      </div>
      <div class="field">
        <label for="user">Username</label>
        <input type="text" name="user" id="user" placeholder="Optional username">
      </div>
      <div class="field">
        <label for="title">Title</label>
        <input type="text" name="title" id="title" placeholder="Optional content title">
      </div>
      <div class="field">
        <label for="description">Description</label>
        <input type="text" name="description" id="description" placeholder="Optional description">
      </div>
      <div class="field">
        <label for="url">Thumbnail image URL</label>
        <input type="url" name="url" id="url" placeholder="https://…">
      </div>
    </div>

    <button type="submit" class="submit-btn">SEND</button>
  </form>

</main>

<footer>
  <span class="footer-copy">All rights reserved</span>
</footer>

<script>
  function toggleOptions() {
    const panel = document.getElementById('optionalPanel');
    const btn   = document.getElementById('toggleBtn');
    const open  = panel.classList.toggle('visible');
    btn.classList.toggle('open', open);
    btn.querySelector('.arrow').textContent = open ? '›' : '›';
    btn.childNodes[1].textContent = open ? ' Less options' : ' More options';
  }
</script>
</body>
</html>