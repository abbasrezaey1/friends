# Friends — Learn German (flashcards)

A lightweight **PHP + MySQL** web app for practicing German sentences with **swipe navigation**, **audio playback**, **recording**, and a small **PWA** install flow. Cards are ordered by `rank_order` (new cards are inserted at the top).

---

## Features

- Swipe left/right to move between cards (Hammer.js)
- Tap card or **replay** control to play audio (MP3 preferred when present, otherwise WebM)
- Record voice in the edit modal (WebM), optional MP3 legacy files
- Like / rank cards, add and delete cards from the UI
- HTTPS redirect rules in `.htaccess` (Apache)
- **Progressive Web App**: `manifest.json`, `sw.js`, icons under `img/`

---

## Requirements

| Component | Notes |
|-----------|--------|
| **PHP** | 7.4+ recommended (PDO MySQL) |
| **MySQL / MariaDB** | Database for cards |
| **Apache** | With `mod_rewrite` and `AllowOverride` so `.htaccess` applies |
| **HTTPS** | Strongly recommended (browser **autoplay** + **microphone** policies) |
| **Writable directory** | `audio/` must be writable by the web server for uploads/recordings |

---

## Quick start

### 1. Clone the repository

```bash
git clone https://github.com/abbasrezaey1/friends.git
cd friends
```

### 2. Database

Create a database and a table similar to:

```sql
CREATE TABLE `300friends` (
  `n` INT UNSIGNED NOT NULL PRIMARY KEY,
  `name` VARCHAR(512) NOT NULL,
  `meaning` VARCHAR(512) NOT NULL,
  `rank_order` INT NOT NULL DEFAULT 0,
  `is_liked` TINYINT(1) NOT NULL DEFAULT 0,
  KEY `idx_rank_n` (`rank_order`, `n`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

- **`n`**: stable card id (used for filenames `audio/{n}.mp3` / `audio/{n}.webm`)
- **`rank_order`**: lower values appear **first** when listing cards (new inserts use `MIN(rank_order) - 1`)
- **Images** (optional): stored on disk as `img/cards/{n}.jpg|png|webp|gif` (not a DB column)

Ensure `img/cards/` exists and is **writable** by PHP (same as `audio/`).

### 3. Configuration (secrets not in Git)

This repo **does not** commit `config/db.php`.

1. Copy the example file:

   ```bash
   cp config/db.example.php config/db.php
   ```

2. Edit `config/db.php` with your host, database name, user, and password.

### 4. Web server

- Point the document root to this project folder (or a vhost root that contains these paths).
- Ensure `audio/` exists and is **writable** by PHP.
- Enable **HTTPS** in production so PWA install and media recording behave reliably.

### 5. Routes (Apache)

`DirectoryIndex` and rewrites are in `.htaccess`. Typical entry URLs:

| URL | Purpose |
|-----|---------|
| `/` or `/learn` | Main learning UI (`pages/index.php`) |
| `/api/...` | JSON/API endpoints (see below) |

If rewrites do not run, check `AllowOverride All` for the vhost.

---

## Project layout

```
friends/
├── api/                 # PHP JSON/HTML endpoints
├── audio/               # Per-card audio files ({n}.mp3 / {n}.webm)
├── config/
│   ├── db.example.php   # Template (safe to commit)
│   └── db.php           # Local only — create from example (gitignored)
├── css/                 # Styles + fonts
├── img/                 # PWA / UI images
├── js/                  # learn.js, jQuery, Hammer
├── pages/               # index.php (app), policy.html
├── .htaccess            # Rewrites + HTTPS enforcement
├── manifest.json        # PWA manifest
├── sw.js                # Service worker (minimal)
└── README.md
```

---

## API overview

| Endpoint | Method | Role |
|----------|--------|------|
| `api/get_next_card.php` | POST | Next card (`n_next`) |
| `api/get_previous_card.php` | POST | Previous card (`n_previous`) |
| `api/create_card.php` | POST | Create card (+ optional `json=1`) |
| `api/update_card.php` | POST | Update text / voice |
| `api/delete_card.php` | POST | Delete card + audio files |
| `api/like_card.php` | POST | Like / bump rank |
| `api/card_audio_status.php` | POST | Whether `audio/{n}.mp3` or `.webm` exists |

Pretty URLs are also mapped in `.htaccess` (e.g. `api/cards/next`, `api/cards/create`).

---

## Security & privacy

- **Never commit** `config/db.php`. Use `config/db.example.php` only as a template.
- Run behind **HTTPS** in production.
- Restrict file permissions on `config/` and `audio/` as appropriate for your host.
- Review `pages/policy.html` and replace placeholder contact details if you publish the app.

---

## Development notes

- **Autoplay**: Browsers may block audio until the user interacts once; the app queues playback where possible.
- **Local HTTP**: If `.htaccess` forces HTTPS, local testing may need HTTPS locally or a temporary rule change.
- **Service worker**: Registered from `pages/index.php` as `/sw.js`; clear site data in DevTools after manifest/icon changes.

---

## License

Specify your license here (e.g. MIT, proprietary). If this is a private project, state “All rights reserved.”

---

## Author

Maintained by the project owner. Footer / attribution links may appear in the app or policy page as configured.
