# nanopaste

A minimalist, self-hosted content storage system built in PHP. Store text snippets and files, browse them by category, search full-text, and thread replies — all without a database. Everything lives on the filesystem.

---

## Overview

nanopaste uses **SHA-256 hashes as addresses**. Every piece of content — file or plain text — is identified by the hash of its own contents. Categories are also hashed, creating a flat, collision-resistant directory tree that is easy to back up, diff, and serve statically.

A second, simpler storage layer (`index.php` + `categorias.php`) saves raw `.txt` files organized by `category/date/time`, giving you a lightweight pastebin-style interface on top of the same server.

---

## Features

- **Paste text or upload files** — both stored by content hash
- **Categories** — plain-text or hash-addressed; auto-indexed on upload
- **Reply threading** — any content can be replied to via `?reply=<hash>`
- **Full-text search** — scans `.txt` files across all categories
- **Browse interface** — navigate categories → dates → files in a chat-like view
- **Statistics dashboard** — file counts, daily averages, top categories, volume chart
- **Optional metadata** — title, description, thumbnail URL, username per upload
- **Optional BTC/PIX address** — saved alongside content for attribution or payment
- **Session authentication** — login/logout with username stored in session
- **No database** — pure filesystem storage, portable and zero-dependency
- **Minimalist UI** — consistent design system across all scripts

---

## File structure

```
nanopaste/
│
├── index.php              # Simple text paste form (category + text → .txt file)
├── categorias.php         # Browse categories / dates / files; chat view at leaf level
├── reply.php              # Upload files or text, search by hash, reply to content
├── busca.php              # Full-text search across all .txt files
├── stats.php              # Statistics dashboard with charts
│
├── categorias/            # Storage root for index.php pastes
│   └── {category}/
│       └── {YYYYMMDD}/
│           └── {HHMMSSmmm}.txt
│
├── data/                  # Storage root for reply.php content
│   └── {sha256_hash}/
│       ├── index.html     # Auto-generated index for this hash
│       └── {file_hash}.{ext}   # Empty marker file (pointer)
│
├── files/                 # Actual file/text content, named by hash
│   └── {sha256_hash}.{ext}
│
├── owners/                # Optional BTC/PIX info, one file per content hash
│   └── {sha256_hash}
│
├── metadata/              # Optional JSON metadata per content hash
│   └── {sha256_hash}.json
│
├── login.php              # Session login (implement your own auth)
├── logout.php             # Session destroy
├── like.php               # Like/reaction handler
├── default.css            # Stylesheet injected into generated index.html files
├── default.js             # JS injected into generated index.html files
└── ads.js                 # Optional ads script injected into index.html files
```

---

## Scripts

### `index.php` — Quick paste

The simplest entry point. Accepts two fields and writes a `.txt` file to disk.

| Field | Rules |
|---|---|
| **Categoria** | Letters and numbers only · max 50 chars |
| **Texto** | Any text · max 500 chars |

**Storage path:**
```
categorias/{categoria}/{YYYYMMDD}/{HHMMSSmmm}.txt
```

- The filename is the submission timestamp (hours, minutes, seconds, milliseconds).
- If a file with that name already exists it is **not** overwritten.
- On success a direct link to the saved `.txt` file is shown.

---

### `categorias.php` — Browse

Three-level navigation driven entirely by URL parameters.

| URL | View |
|---|---|
| `categorias.php` | All categories (chips, max 100) |
| `categorias.php?cat=NAME` | Date subdirectories inside a category |
| `categorias.php?cat=NAME&data=YYYYMMDD` | Chat view — messages for that day |

**Search / existence check** — the search field on the root level accepts a category name and redirects to it if the directory exists, or shows a not-found message.

**Chat view (level 3)**

When a `cat` + `data` pair is selected the interface switches to a full-height chat layout:

- Messages are displayed as bubbles, oldest at the top, newest at the bottom.
- Files that contain `Username : Message text` are parsed: the username appears as a label above the bubble on the left side; files without that prefix appear as anonymous bubbles on the right.
- Each username is assigned a consistent colour derived from its name.
- A compose form at the bottom has a **Usuário** field (optional, max 50 chars) and a **Texto** field (max 500 chars). If a username is provided the file is saved as `Username : text`. **Enter** submits; **Shift+Enter** inserts a newline.
- The last used username is pre-filled on the next message.
- Each bubble has a `↗` link to open the raw `.txt` file.

---

### `reply.php` — Upload & reply

The full-featured upload interface backed by SHA-256 content addressing.

**Search**

The search bar at the top accepts either a plain keyword or a raw SHA-256 hash. Both are resolved to `data/{hash}/index.html`. If the keyword is not a valid 64-character hex string it is hashed before lookup.

**Upload flow**

1. Choose a **file** (any extension except `.php`) or type **text content** — not both.
2. Provide a **category** (plain text or hash).
3. Submit.

On success:

- The content is written to `files/{sha256_hash}.{ext}`.
- An empty marker file is created at `data/{category_hash}/{file_hash}.{ext}`.
- `data/{file_hash}/index.html` and `data/{category_hash}/index.html` are created or appended with a link row containing like, reply, open, and filename links.
- If `$morePages = 1` (default), every word and extension token in the original filename is also hashed and an entry is appended to `data/{token_hash}/index.html`, making the content discoverable by partial filename.
- If an `index.html` exceeds `$sizeLimit` (100 KB default) a new dated file (`index_YYYYMMDD.html`) is started automatically.

**Reply threading**

Any content can be used as a category for new content by visiting:
```
reply.php?reply={sha256_hash}
```
The category field is pre-filled with the hash and locked to read-only, ensuring the new content is indexed under the original content's hash folder.

**Optional fields** (revealed via "More options")

| Field | Purpose |
|---|---|
| **BTC / PIX** | Saved to `owners/{hash}` for attribution or payment |
| **Username** | Stored in metadata JSON |
| **Title** | Stored in metadata JSON |
| **Description** | Stored in metadata JSON |
| **Thumbnail URL** | Stored in metadata JSON; also rendered as `<img>` in the index |

Metadata is only written if all four fields (user, title, description, url) are provided.

---

### `busca.php` — Full-text search

Scans up to 200 `.txt` files (configurable via `$maxResults`) stored under `categorias/` and returns every file whose content contains the search term.

- Minimum 2 characters required.
- Case-insensitive, UTF-8 aware (`mb_stripos`).
- Results are sorted newest-first.
- Each result shows a **category tag**, **date**, **filename**, contextual **excerpts** with the term highlighted in yellow, a link to the enclosing date folder in `categorias.php`, and a direct `↗` link to the raw file.
- A row of **category filter chips** lets you restrict the search to a single category without retyping the query.

---

### `stats.php` — Statistics

Reads the `categorias/` tree and computes aggregate metrics entirely from the filesystem — no counters are stored anywhere.

| Metric | Description |
|---|---|
| Total files | Sum of all `.txt` files across all categories |
| Categories | Number of top-level directories |
| Days with records | Number of unique date directories that contain at least one file |
| Average / day | Total files ÷ days with records |
| Daily peak | Highest single-day file count |

Two charts are rendered with **Chart.js** (loaded from cdnjs):

- **Line chart** — global daily volume over time. Points are hidden when there are more than 30 days of data to keep the chart readable.
- **Bar chart** — top 8 categories by total file count, using a greyscale palette.

A detailed table lists every category with rank, total files, active days, daily average, and a proportional progress bar showing its share of the total.

---

## Installation

```bash
git clone https://github.com/youruser/nanopaste.git
cd nanopaste
```

Serve with any PHP-capable web server. Apache example:

```apache
<VirtualHost *:80>
    DocumentRoot /var/www/nanopaste
    <Directory /var/www/nanopaste>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Or with the built-in PHP server for local use:

```bash
php -S localhost:8000
```

Make sure the web server user has write permission on the directories that nanopaste creates:

```bash
chmod -R 775 .
chown -R www-data:www-data .
```

No database, no composer, no build step required.

---

## Configuration

All configuration is done by editing constants at the top of each script.

### `reply.php`

```php
$sizeLimit = 100 * 1024;  // Max bytes per index.html before a new dated file is created
$morePages = 1;            // 1 = also index content by each word/token in the filename
```

### `busca.php`

```php
$maxResults = 200;   // Max number of .txt files scanned per search
$excerptLen = 120;   // Characters of context shown around each match
```

---

## How content addressing works

nanopaste derives storage paths deterministically from content:

```
content  ──SHA-256──▶  hash  ──▶  files/{hash}.{ext}
                                   data/{hash}/index.html

category ──SHA-256──▶  hash  ──▶  data/{category_hash}/index.html
                                   data/{category_hash}/{file_hash}.{ext}  (empty marker)
```

Because the address is derived from the content itself:

- The same content uploaded twice produces the same hash and is deduplicated automatically (`file_exists` check before writing).
- You can address any content directly if you know its hash, without navigating the UI.
- Content is immutable by design — changing content changes its hash and therefore its address.

---

## Security notes

- `.php` files are explicitly rejected on upload.
- Category and username inputs used in filesystem paths are sanitised (alphanumeric-only regex for `index.php` / `categorias.php`; SHA-256 hashing for `reply.php`).
- All user-supplied strings rendered in HTML are passed through `htmlspecialchars`.
- The `owners/` and `metadata/` directories store sensitive optional data; consider restricting direct HTTP access to them via `.htaccess` or Nginx config if you expose nanopaste publicly.
- `reply.php` has no rate limiting by default. Add one at the web server level for public deployments.
- Session-based auth (`login.php` / `logout.php`) is referenced but not included — implement your own according to your security requirements.

---

## Design system

All scripts share a consistent visual language:

- **Palette** — warm off-white background `#f5f4f0`, white surface `#ffffff`, charcoal text `#1a1916`
- **Typography** — `DM Mono` for labels, metadata, and UI chrome; `DM Sans` for body text and inputs
- **Components** — 4 px border-radius, 1 px `#dddbd5` borders, no shadows, no gradients
- **Status colours** — green `#2d6a4f` (success), amber `#7d5a00` (warning), red `#9b2335` (error)

---

## License

MIT