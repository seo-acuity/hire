# careers.seoacuity.com

Public jobs pages and practical test. PHP, no database, no secrets in the repo.

- Branch `careers` = the site (Hostinger pulls it). Branch `main` = GitHub Pages: only redirects the old test link.
- Jobs and core values are read live from the hiring system; applications and test steps are sent to it (`app/lib.php` → `hub()`), signed with a key made on the server on the first run and kept in `../careers-data/` next to the web root. `/key` shows its public half.
- `/test` = `assets/test.js`. Its calls go to `/test/api`, which passes them to the test engine (Google Apps Script, unchanged) and copies each step to the candidate's record. The questions live in the engine, not here.
- Steps that could not be delivered wait in `careers-data/queue/`; refused ones are kept in `careers-data/queue/failed/`.
- Local test: `careers-data/config.php` returning `['hub' => 'http://…/careers_api.php', 'engine' => 'http://…']`, then `PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8090 index.php` style router.
