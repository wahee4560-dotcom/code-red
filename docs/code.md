# Code overview
- `public/index.html`, `style.css`, `app.js`: presentation layer. `MODULES` in app.js describes each screen.
- `public/api.php`: web entry point (session, CSRF header, JSON).
- `src/app.php`: `handle()` routes a request; `add()` validates and saves; `act()` changes records; `listRows()` controls who sees what.
- `src/db.php`: `connect()`, `q()` (prepared statements), `setup()`.
- `database/schema.sql`: tables.
