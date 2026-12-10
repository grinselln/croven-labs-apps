# Mobile-first PHP shell

Main page with a dropdown (filled from MariaDB) and a stack of modules.
Designed first for a Samsung Galaxy S25 Ultra (about 412 CSS px wide).

## Setup
1. Create a MariaDB database, then run `sql/001_selector_items.sql` in it.
2. Copy `app/config.sample.php` to `app/config.php` and fill in credentials.
3. Point your web server's document root at `public/`.
   Quick local test: `php -S 0.0.0.0:8000 -t public`, then open
   `http://YOUR-PC-IP:8000` on the phone (same Wi-Fi).

## Map of the project
| Path | What it is |
|---|---|
| `public/index.php` | The main page. Read top to bottom: `[PAGE-1]` to `[PAGE-4]` |
| `public/assets/css/app.css` | All styling. Change the look in `[CSS-1]` |
| `public/assets/js/app.js` | Optional enhancements |
| `app/bootstrap.php` | Startup: paths, config, error mode, includes |
| `app/config.php` | Your local settings (git-ignored) |
| `app/db.php` | Shared PDO connection |
| `app/selector_repo.php` | SQL for the dropdown (only place that knows the table) |
| `app/modules/registry.php` | The module list. Add a module here |
| `app/modules/*.php` | One file per module |
| `templates/layout_top.php`, `layout_bottom.php` | Page frame and top bar |
| `sql/` | Numbered SQL scripts, run in order |

## Conventions
- Every file starts with a header block: FILE, PURPOSE, and what uses it.
- Sections carry a tag like `[PAGE-2]`, `[SEL-LIST]`, `[CSS-4]`.
  Search the project for a tag to jump straight to it.
- Only `*_repo.php` files write SQL. Pages and modules call repo functions.
- Escape every dynamic value with `e()` when printing HTML.
- Modules draw only their inside; the card frame comes from `module_render()`.
- New SQL changes get a new numbered file, never an edit to an old one.

## Adding a module
1. Copy `app/modules/example_a.php` to `app/modules/my_module.php`.
2. Add one line to `modules_list()` in `app/modules/registry.php`.
