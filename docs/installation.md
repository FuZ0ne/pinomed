# Installation and configuration

## Requirements

- WordPress with **pretty permalinks** enabled (Settings → Permalinks → anything except "Plain").
- PHP **7.4 or newer**.
- **HTTPS**. Required for installing the app on phones (PWA), the offline service worker and the messenger webhooks.
- Working outgoing email if you want approval and rejection emails to reach users (use an SMTP plugin if your host's mail is unreliable).
- Optional: an AI retrieval service ([contract](ai-service.md)) and an n8n instance ([guide](n8n-approvals.md)).

## Install

1. Download `pinomed-core-X.Y.Z.zip` from the [latest release](../../../releases/latest).
2. **Plugins → Add New → Upload Plugin**, choose the zip, install, **Activate**.
   Activation creates the database tables and the roles `PinoMed Staff`, `PinoMed Supervisor`, `PinoMed Pending Approval` and `PinoMed Registration Rejected`.
3. Go to **Settings → PinoMed**.

### Updating
Upload the newer zip over the old plugin (WordPress offers "Replace current"). Database tables are upgraded automatically and your content and settings are kept.

## First-time setup (Settings → PinoMed)

| Section | What to do |
|---|---|
| **Pages** tool (bottom of the screen) | Creates or repairs the pages the app needs (Home, Trolleys, Checklists, Exams, Login/Register, Profile, Settings, How to Use, Privacy Policy, Contact Us, About Us). Each page contains the shortcode `[pinomed_page name="…"]`. Set the Home page as the site's static front page (Settings → Reading). |
| **Checklists** | Enter your hospital's *escalation instructions* (Persian and English). They are shown when a checklist has missing, damaged, expired or mismatched items. Nothing is pre-filled. |
| **Accounts → Registration** | *Open*: new accounts must be approved. *Closed*: administrators create accounts. Requests appear under **Users → PinoMed Requests**. |
| **Contact details** | Official email shown on the Contact page. |
| **AI assistant** | API base URL and key of your retrieval service. Leave empty to disable the assistant. |
| **Approvals from Telegram / Bale (n8n)** | Webhook URL and shared secret, see [n8n-approvals.md](n8n-approvals.md). |

Then add content:

- **Trolleys** (admin menu): create a trolley, its shelves and items (with photos). Published trolleys are public read-only content and are cached for offline use.
- **Exams**: create an exam with a question bank, *pass mark*, *questions per attempt* (random draw) and *shuffle options*.
- **Settings → PinoMed documents**: upload PDF, TXT or MD files for the AI assistant (staff-level or supervisor-only).
- **Settings → PinoMed texts** and **PinoMed page texts**: change any interface text or the About, Contact, How-to and Privacy pages in both languages.
- **Settings → PinoMed app**: installable-app (PWA) options and status. **Settings → PinoMed AI feedback**: thumbs up/down totals per document.

## Configuration constants (recommended for secrets)

Put these in `wp-config.php` instead of storing secrets in the database. A constant overrides the setting.

```php
define( 'PINOMED_API_URL',     'https://rag.example.org' );
define( 'PINOMED_API_KEY',     'long-random-key' );
define( 'PINOMED_N8N_URL',     'https://n8n.example.org/webhook/pinomed-registration' );
define( 'PINOMED_N8N_SECRET',  'at-least-20-random-characters' );
```

## Installable app and offline mode

PinoMed serves a web app manifest (`/pinomed-manifest.webmanifest`), a service worker (`/pinomed-sw.js`) and an offline page (`/pinomed-offline.html`). They are virtual files answered by WordPress; nothing is written to the server.

- Users open the site on their phone and choose **Add to Home screen / Install**.
- After the first visit, the **public pages and public trolley data** work offline and refresh in the background (at most every 6 hours).
- **Never cached:** checklists, exams, profile, chats and anything that needs an account.

If a cache or security plugin interferes, exclude these three URLs from caching and minification.

## Fonts

The interface uses the **Vazirmatn** font, loaded from Google Fonts by default. If your site must not contact Google (privacy rules, or the service is blocked), self-host it: download the font files, host a stylesheet with `@font-face` rules on your own server, and point the plugin at it from a small snippet in your theme or a must-use plugin:

```php
add_filter( 'pinomed_font_url', function () {
    return home_url( '/wp-content/uploads/fonts/vazirmatn.css' );
} );
```

Without the font the site falls back to Tahoma and system fonts, so nothing breaks.

## Uninstalling

Deactivating keeps all data. The plugin does not delete its tables when removed, so records are never lost by accident. To remove everything, drop the tables with the `pm_` suffix (see [architecture](architecture.md)) after taking a backup.
