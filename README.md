# PinoMed

**A hospital-ward web app that replaces paper checklists, teaches staff what is inside every emergency trolley (even offline), answers medical questions with an AI assistant, and keeps skills fresh with exams.**

PinoMed has a hand-coded front end (HTML, CSS, JavaScript), a WordPress back end built around our own core plugin (`pinomed-core`), and a RAG-based AI assistant. The interface is mobile-first and installable (PWA), in **Persian (RTL) and English**, with light and dark themes.

<!-- Add screenshots to docs/images/ and uncomment:
<p align="center"><img src="docs/images/home.png" width="260"> <img src="docs/images/trolleys.png" width="260"> <img src="docs/images/assistant.png" width="260"></p>
-->

> **Medical disclaimer.** The AI assistant answers from the documents your organisation uploads. It supports learning and reference; it is **not** a substitute for clinical judgement, hospital protocols or a physician. Always follow your institution's policies.

## What it does

| For | Feature |
|---|---|
| **Employees** | Fill in the daily trolley **checklists** on a phone instead of paper forms. Drafts are saved, missing/damaged/expired items trigger your escalation instructions, and everyone can see their own history. |
| **Learners** | Browse **trolleys, shelves and items** (with photos) and **search inside trolleys**: type an item name and see which trolley and shelf holds it. Public trolley data works **offline** once visited. |
| **Learners** | Ask the **AI assistant** any medical or equipment question. Answers come from your approved documents and trolley data, with sources. Chats are private to each user. |
| **Learners** | Take **exams** from a question bank (random draw, shuffled options, pass mark) to learn and review, with attempt history and progress. |
| **Supervisors** | **Approve or reject sign-ups with one tap in Telegram or Bale** (via n8n), or in WordPress. Review checklists and manage trolleys and exams. |
| **Everyone** | **QR codes** on trolleys open the trolley page directly, which is also the easiest first-time entry point (see [QR codes](docs/qr-codes.md)). |

## Highlights

- **Approval-based accounts.** New users are *pending* until approved. Roles: `PinoMed Staff` and `PinoMed Supervisor`.
- **Telegram / Bale approvals through n8n.** A request appears in your bot with *Approve – Staff / Approve – Supervisor / Reject*. Secured with a shared secret, an admin allow-list and audit logging. See [docs/n8n-approvals.md](docs/n8n-approvals.md).
- **Offline mode (PWA).** Installable on phones. Public pages and public trolley data are cached for offline use. **Nothing personal is ever cached** (checklists, exams, profile and chats need a connection).
- **AI assistant with RAG.** Talks to a separate retrieval service ([contract](docs/ai-service.md)); trolley data is synced to it automatically; streaming answers; thumbs up/down feedback for admins without exposing private chats.
- **Editable texts.** Admins can change interface texts and the About / Contact / How-to / Privacy pages from wp-admin, in both languages.
- **Privacy by design.** The API key never reaches the browser, users are pseudonymised towards the AI service, and members can delete their chats.

## How it is built

PinoMed has four parts that work together:

| Part | Technology | Notes |
|---|---|---|
| **Front end** | Hand-written **HTML, CSS and vanilla JavaScript**: no framework, no build step | Mobile-first and installable (PWA). Persian (RTL) and English (LTR), light and dark themes, a service worker for offline use. Each page is a small script in `pinomed-core/assets/pages/`. |
| **Back end** | **WordPress** with our own **core plugin** (`pinomed-core`, PHP 7.4+) | Provides the REST API, accounts and roles, custom tables for checklists, exams and chats, admin screens, and the security rules. WordPress also hosts the pages and media. |
| **AI assistant** | A **RAG agent** (retrieval-augmented generation), a separate service | Answers from the documents you upload and from the trolley data, and shows its sources. Not part of this repository; the plugin talks to it through a small API ([contract](docs/ai-service.md)). |
| **Automation** | **n8n** with a **Telegram or Bale** bot | Sends sign-up requests to supervisors and carries their Approve / Reject decision back to WordPress. |

```mermaid
flowchart LR
  P["Phone / browser<br/>HTML + CSS + JS (PWA)"] <--> W["WordPress + pinomed-core<br/>REST API, accounts, data"]
  W <-- "questions, answers, sources" --> R["RAG agent<br/>(separate service)"]
  W <-- "sign-up requests, decisions" --> N["n8n"] <--> B["Telegram / Bale bot"]
```

### How the AI assistant works

1. Admins upload approved documents (PDF, TXT, MD) in **Settings → PinoMed documents**, marked for *staff* or *supervisors only*. Trolley contents are synced to the agent automatically whenever a trolley is saved.
2. When a user asks a question, WordPress checks the user, rate-limits (20 messages per minute) and forwards it to the RAG agent with the language, the page the user is on and their access level.
3. The agent **retrieves** the most relevant passages, **generates** an answer from them and returns it with **sources**; the answer streams into the chat as it is produced, and sources link to the trolley when relevant.
4. Chats are saved privately per user. Admins only see aggregate thumbs-up/down feedback and which documents were involved, never the conversations.

The agent receives a pseudonymous user ID, never names or emails, and its API key stays on the server.

## FAQ

**Does it store patient data?** No, and it must not be used for that. It is meant for equipment, checklists and training content.
**What works offline?** The public pages and trolley data you have already opened. Checklists, exams, profile and chats need a connection (they contain personal data, so they are never cached).
**Who can approve new accounts?** WordPress administrators in the admin screen, and the people on the allow-list of your n8n workflow from Telegram or Bale.
**Is the AI reliable?** It answers only from your documents and shows its sources, but it can still be wrong. Treat it as a study and reference aid.
**Does it call outside services?** The font is loaded from Google Fonts by default (can be self-hosted), and the AI agent and n8n are services you run or choose yourself.

## Quick start

1. Download `pinomed-core-X.Y.Z.zip` from the [latest release](../../releases/latest).
2. WordPress admin → **Plugins → Add New → Upload Plugin** → activate.
3. **Settings → PinoMed** → create the pages, choose registration mode, connect the AI service and (optionally) n8n.

Full instructions: [docs/installation.md](docs/installation.md).

## Documentation

| Guide | What is in it |
|---|---|
| [Installation & configuration](docs/installation.md) | Requirements, setup, `wp-config.php` constants |
| [Approvals via Telegram / Bale + n8n](docs/n8n-approvals.md) | Step-by-step guide, importable workflow, troubleshooting |
| [AI service contract](docs/ai-service.md) | The API the assistant expects from your RAG backend |
| [QR codes for trolleys](docs/qr-codes.md) | Link format and printing tips |
| [Architecture](docs/architecture.md) | Components, data model, roles, security model |
| [Contributing](CONTRIBUTING.md) · [Security](SECURITY.md) · [Changelog](CHANGELOG.md) · [Third-party credits](THIRD-PARTY.md) | |

## Repository layout

```
pinomed/
├── pinomed-core/      the WordPress core plugin: back end + the coded front end (this folder is what gets installed)
├── n8n/               importable n8n workflow for messenger approvals
├── docs/              guides
├── scripts/           maintenance scripts (version check)
└── .github/           CI, release automation, issue templates
```

## Development

```bash
docker compose up -d          # WordPress on http://localhost:8080 with the plugin mounted
./scripts/check-version.sh    # all version numbers must match before a release
```

See [CONTRIBUTING.md](CONTRIBUTING.md).

## Status

Current version: see [CHANGELOG.md](CHANGELOG.md). The AI retrieval service is a separate project and is not part of this repository.

## License

[MIT](LICENSE). Third-party credits (font, icons) are in [THIRD-PARTY.md](THIRD-PARTY.md).
