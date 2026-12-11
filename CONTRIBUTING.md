# Contributing to PinoMed

Thank you for helping. PinoMed is used by hospital staff, so reliability, privacy and simplicity matter more than cleverness.

## Set up a local site

```bash
docker compose up -d      # http://localhost:8080, finish the WordPress installer
```

The `pinomed-core/` folder is mounted into `wp-content/plugins/`, so edits show up immediately. Activate **PinoMed Core**, then open **Settings → PinoMed** and create the pages.

For the AI assistant you need a service that implements [docs/ai-service.md](docs/ai-service.md); without it the assistant simply reports "not configured". For approvals you need n8n ([docs/n8n-approvals.md](docs/n8n-approvals.md)).

## Rules of the project

- **Privacy first.** Never cache personal data in the service worker. Never log or store question text in admin screens. Never commit secrets or real hospital data.
- **Two languages everywhere.** Every visible string exists in Persian and English. The interface must work in RTL and LTR, in light and dark theme, from 320 px wide up.
- **Dark theme colours and established icons are intentional.** Ask before changing the look of existing screens.
- **WordPress conventions.** Tabs in PHP, escape output (`esc_html`, `esc_attr`), sanitise input, check capabilities and nonces, and use `$wpdb->prepare`.
- **Plain, dependency-free front end.** No build step; scripts are small files in `pinomed-core/assets/`.
- **Long text must not break layouts.** Test with very long trolley, shelf and item names.

## Workflow

1. Fork, create a branch (`fix/...`, `feat/...`).
2. Make the change; run `./scripts/check-version.sh`; CI also lints PHP (7.4 to 8.3), JavaScript and JSON.
3. Open a pull request using the template and describe how you tested.

## Releasing (maintainers)

1. Bump the version in **four** places: `pinomed-core/pinomed-core.php` (header and `PINOMED_VERSION`), `pinomed-core/readme.txt`, `pinomed-core/assets/pinomed.js`, and add a section to `CHANGELOG.md`.
2. `./scripts/check-version.sh`
3. Commit, then tag and push: `git tag v1.9.7 && git push origin main --tags`.
4. The **Release** workflow checks the tag, builds `pinomed-core-1.9.7.zip` and publishes the release.
