# Architecture

PinoMed has three layers.

- **Front end, coded by hand.** Plain HTML templates, one stylesheet and small vanilla JavaScript files; no framework, no bundler, no build step. A shared shell (header, bottom navigation, assistant chat, language and theme) loads on every page, and each page has its own script. Pages are rendered inside WordPress pages by the shortcode `[pinomed_page name="…"]` and talk to the REST API.
- **Back end, WordPress plus our core plugin.** The single plugin `pinomed-core` provides the REST API (`/wp-json/pinomed/v1/…`), accounts and roles, custom tables, admin screens and all security rules. WordPress supplies users, pages, media, email and the admin UI.
- **AI, a separate RAG agent.** A retrieval-augmented-generation service answers from uploaded documents and trolley data. The plugin only proxies to it ([contract](ai-service.md)).

Optional automation (n8n and a Telegram or Bale bot) handles account approvals.

```mermaid
flowchart TB
  subgraph Browser
    UI[Pages + shell<br/>assets/pinomed.js, pages/*.js]
    SW[Service worker<br/>public pages + trolley data]
  end
  subgraph WordPress["WordPress: pinomed-core"]
    REST[REST API pinomed/v1]
    DB[(Tables pm_*, post types, options)]
  end
  UI --> REST --> DB
  UI -. offline .-> SW
  REST -- "Bearer key" --> AI[AI retrieval service]
  REST -- "webhook + secret" --> N8N[n8n]
  N8N <--> BOT[Telegram / Bale bot]
  N8N -- "decide + secret" --> REST
```

## Source layout

| Path | Contents |
|---|---|
| `pinomed-core/pinomed-core.php` | Bootstrap: loads the classes, activation hook, upgrades |
| `includes/class-*.php` | One class per concern (below) |
| `templates/*.html` | Markup of each page and of the shell (header, bottom navigation, chat) |
| `assets/pinomed.js`, `pinomed.css` | Shared shell, translations (`tr()`), theme, navigation, chat |
| `assets/pages/*.js\|css` | One script and stylesheet per page |
| `assets/sw.js` | Service worker source (configuration is injected by `class-pwa.php`) |
| `assets/texts-catalog.json`, `pages-data.json` | Editable interface texts and long-page defaults |
| `assets/icons/` | Installable-app (PWA) icons |

## Classes

| Class | Responsibility |
|---|---|
| `PinoMed_Database` | Tables, upgrades, audit log |
| `PinoMed_Permissions` | Roles and capabilities; "member" check (approved, logged in) |
| `PinoMed_Post_Types` | Custom post types `pm_trolley` and `pm_exam` |
| `PinoMed_Trolleys`, `PinoMed_TrolleySync` | Trolley REST API (public, read-only) and sync of trolley text to the AI service |
| `PinoMed_Checklists` | Save, draft, list, review and export checklists |
| `PinoMed_Exams`, `PinoMed_Activity` | Question banks, attempts, progress and recent activity |
| `PinoMed_Auth`, `PinoMed_Registrations`, `PinoMed_N8N` | Login/registration, approval logic, messenger notifications and the decision endpoint |
| `PinoMed_AI`, `PinoMed_Chats`, `PinoMed_AIAdmin` | Proxy to the AI service, private chat history, admin screens for documents and feedback |
| `PinoMed_Pages`, `PinoMed_URLs`, `PinoMed_Frontend` | Page creation/repair, clean URLs, asset loading and shell |
| `PinoMed_PWA` | Manifest, service worker and offline page (virtual files) |
| `PinoMed_Texts`, `PinoMed_PageTexts` | Admin-editable interface and page texts |
| `PinoMed_Settings` | The Settings → PinoMed screen |

## Data

Custom tables (prefixed with `$wpdb->prefix . 'pm_'`): `checklists`, `checklist_items`, `audit`, `attempts`, `exam_attempts`, `chats`, `chat_messages`. Trolleys and exams are custom post types with metadata. Settings are options (`pm_registration`, `pm_api_url`, `pm_n8n_url`, …).

## Roles

| Role | Can |
|---|---|
| `pm_pending`, `pm_rejected` | Nothing: no data access, cannot use the app |
| `pm_staff` | Complete checklists, view own history, use exams and the AI assistant |
| `pm_supervisor` | Everything staff can, plus review checklists, view reports, manage trolleys and exams; supervisor-level AI answers |
| `administrator` | Everything, plus settings, documents and approvals |

## Security and privacy model

- State-changing browser requests use cookie + nonce; the messenger endpoint uses a shared-secret header compared in constant time, with rate limiting.
- The AI service key stays on the server; users reach the service only through WordPress, pseudonymised.
- Chats are private: there is deliberately no admin screen that shows question or answer text. Admins see only aggregate feedback and which documents were involved.
- The service worker stores only public data (guest copy of public pages, public trolley data, static files).
- Sensitive actions are recorded in the audit table (for example approvals, including `via: telegram`).
