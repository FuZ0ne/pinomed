# Security policy

PinoMed is used in healthcare settings, so please report security problems **privately**.

## Reporting a vulnerability

Use GitHub's **Security → Report a vulnerability** (private advisory) on this repository. Do not open a public issue for security problems.
<!-- Optionally add a contact email here. -->

Please include what you found, steps to reproduce, and the plugin version. You will get an answer as soon as possible; please allow time for a fix before disclosing.

## Supported versions

Only the latest release receives fixes.

## Important notes for operators

- **Never commit secrets.** API keys, bot tokens and the n8n shared secret belong in `wp-config.php` constants (`PINOMED_API_KEY`, `PINOMED_N8N_SECRET`, …) or in n8n credentials.
- **Trolley data is public read-only content.** It is readable without login and cached for offline use. Do not put confidential or patient information in trolley titles, items or photos.
- **Do not store patient data** in checklists, notes or chats. PinoMed is designed for equipment and training content.
- Use HTTPS everywhere (required for the PWA and for messenger webhooks).
- Keep the **admin allow-list** in the n8n workflow up to date; it decides who may approve accounts from the bot.
- Rotate the n8n shared secret if it may have leaked (empty the field in *Settings → PinoMed* and save, then update n8n).
