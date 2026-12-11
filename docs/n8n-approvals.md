# Approve sign-ups from Telegram or Bale with n8n

New employees sign up on the site. A supervisor gets the request in a **Telegram or Bale bot** and approves or rejects it with one tap. The same decision can still be made in WordPress under **Users → PinoMed Requests**.

```mermaid
flowchart LR
  U[Visitor signs up] --> W[WordPress<br/>pinomed-core]
  W -- "1. webhook + secret" --> N1[n8n: Webhook]
  N1 -- "2. message with buttons" --> M[Telegram / Bale bot]
  M -- "3. supervisor taps a button" --> N2[n8n: Button callback]
  N2 -- "4. POST /registrations/decide + secret" --> W
  W -- "role set, email sent, audit log" --> N2
  N2 -- "5. message updated" --> M
```

- WordPress retries a failed notification (now, +1 min, +5 min, +15 min).
- Both directions are protected by one **shared secret** sent in the header `X-PinoMed-Token`.
- Only people on the workflow's **admin allow-list** can approve from the bot.
- Every decision is written to the audit log with `via: telegram` and the approver's name.

## Requirements

- PinoMed Core 1.9.5 or newer.
- An n8n instance reachable over **HTTPS** (n8n Cloud, or self-hosted behind a reverse proxy; self-hosted needs `WEBHOOK_URL=https://your-n8n-domain/`).
- A bot: **Telegram** (via @BotFather) or **Bale** (via BotFather in Bale).
- If you use Bale, Bale's servers must be able to reach your n8n.

| | Telegram | Bale |
|---|---|---|
| Bot API base | `https://api.telegram.org` | `https://tapi.bale.ai` |
| Create the bot | @BotFather → `/newbot` | BotFather inside Bale |

> **Important.** Do **not** use n8n's *Telegram Trigger* node. It is Telegram-specific and button presses from Bale never reach it. This workflow receives button presses with a normal **Webhook** node that you register with the messenger yourself (step 7). That also works for Telegram.

## Step 1. Create the bot

1. Create the bot and copy its **token** (keep it private).
2. Open your bot and press **Start**. For a group of supervisors: create a group, add the bot and the supervisors.
3. Find the **chat ID**: send any message to the bot, then open
   `<API base>/bot<TOKEN>/getUpdates` in a browser and read `chat` → `id` (groups are negative numbers). Do this **before** step 7; `getUpdates` stops working once a webhook is set.

## Step 2. Generate the shared secret in WordPress

**Settings → PinoMed → Approvals from Telegram / Bale (n8n)**: leave *Shared secret* empty and press **Save changes**. A random 40-character secret is created and shown. Copy it. (Or define `PINOMED_N8N_SECRET` in `wp-config.php`.)

## Step 3. Create the credentials in n8n

1. **Header Auth**: name `PinoMed token`, header name `X-PinoMed-Token`, value = the secret.
2. **Telegram API**: name `PinoMed bot`, access token = the bot token, and for Bale set **Base URL** to `https://tapi.bale.ai`.

## Step 4. Import the workflow

**Workflows → Import from file →** `n8n/pinomed-approvals.json`, then set:

| Node | Setting |
|---|---|
| **Webhook** | Credential: Header Auth `PinoMed token`. Keep path `pinomed-registration`. |
| **Send request**, **Send test** | Credential `PinoMed bot`; replace `YOUR_ADMIN_CHAT_ID` with your chat ID. |
| **Button callback** | Change the path `pinomed-callback-REPLACE-WITH-RANDOM` to a long random string, for example `pinomed-callback-9f3a1c7e52b04d18`. This secret path is the only protection of this URL. |
| **Allowed admin?** | Put the user IDs of the people allowed to approve (see step 8). |
| **WordPress decide** | URL `https://YOUR-SITE/wp-json/pinomed/v1/registrations/decide` (shown in Settings → PinoMed); Header Auth `PinoMed token`. |
| **Edit message**, **Answer OK**, **Answer failed**, **Answer not allowed** | Credential `PinoMed bot`. |

## Step 5. Activate and copy the two production URLs

Switch the workflow to **Active**. Copy the **Production URL** (it contains `/webhook/`, not `/webhook-test/`) of:

- the **Webhook** node, used in step 6;
- the **Button callback** node, used in step 7.

## Step 6. Connect WordPress to n8n

Paste the Webhook node's production URL into **Settings → PinoMed → n8n webhook URL**, save, and press **Send a test message to the bot**. A message should arrive in your chat.

## Step 7. Register the button callback with the messenger

Open this in a browser (token and URL replaced):

```
<API base>/bot<TOKEN>/setWebhook?url=<production URL of the Button callback node>
```

Telegram example: `https://api.telegram.org/bot123:ABC/setWebhook?url=https://n8n.example.org/webhook/pinomed-callback-9f3a1c7e52b04d18`
Bale example: `https://tapi.bale.ai/bot123:ABC/setWebhook?url=https://n8n.example.org/webhook/pinomed-callback-9f3a1c7e52b04d18`

The answer must contain `"ok":true`. Check with `<API base>/bot<TOKEN>/getWebhookInfo`. Run `setWebhook` again whenever the URL changes.

## Step 8. Fill the admin allow-list

Press a button on a test request. The first press stops at **Allowed admin?** (you see "Not allowed"). Open the execution in n8n → **Button callback** → copy `body → callback_query → from → id`, and put it into the expression of **Allowed admin?**:

```
{{ ['1234567890','9876543210'].includes(String($json.body.callback_query.from.id)) }}
```

User IDs on Bale differ from Telegram IDs. Add one per supervisor, save, and test again with a **new** sign-up.

## Step 9. Try the real flow

Sign up in a private window. The bot shows the request with **Approve – Staff**, **Approve – Supervisor** and **Reject**. After a tap, the message shows the result and the buttons disappear; a second press on an old message says the request was already decided.

## Security

- The shared secret and the callback path are passwords. Rotate the secret by clearing the field in WordPress, saving, and updating the n8n credential.
- Keep **Allowed admin?** current. Anyone in a group can press buttons; this node decides who counts.
- The endpoint only touches accounts that are *pending* or *rejected*; administrators and approved users are never changed. Wrong secrets are rate-limited (20 failures per 10 minutes per IP).
- Use HTTPS on all sides. Never commit tokens or secrets.

## Troubleshooting

| Symptom | Check |
|---|---|
| Test message: HTTP 404 | You used the *Test URL* or the workflow is inactive. Use the Production URL and activate. |
| Test message: HTTP 403 | Header Auth value in n8n differs from the secret in WordPress. |
| "Last delivery: HTTP 0" | WordPress cannot reach n8n (host, firewall, certificate). |
| Test works, real sign-ups send nothing | WP-Cron is disabled or blocked. Trigger `wp-cron.php` from a real cron every minute. |
| Message arrives, buttons do nothing, no execution | `setWebhook` (step 7) not done, wrong URL, workflow inactive, or a Telegram Trigger node still exists and overwrote it. Check `getWebhookInfo`. |
| Execution stops at **Allowed admin?** | Your ID is not in the list (step 8). |
| "Invalid token." pop-up | **WordPress decide** uses a different secret. |
| 401/403 from WordPress | A security plugin or Cloudflare blocks `POST /wp-json/pinomed/v1/registrations/decide`. Allow it. |
| "Too many attempts." | Rate limit after wrong secrets; wait 10 minutes. |
| Edit/Answer nodes fail on Bale | The answer nodes are set to continue on error; the decision itself is still saved in WordPress. |

## Reference

**Webhook sent by WordPress** (`POST` JSON; headers `X-PinoMed-Token`, `X-PinoMed-Event`). In n8n the body is under `$json.body`:

```json
{
  "event": "registration.requested",
  "site": { "name": "...", "url": "https://..." },
  "sent_at": "2026-11-18T10:00:00+00:00",
  "data": {
    "user_id": 42, "username": "...", "email": "...", "hospital": "...",
    "requested_at": "2026-11-18 13:30",
    "review_url": "https://.../wp-admin/users.php?page=pinomed-requests",
    "text": "ready-made plain-text message"
  }
}
```

The settings page sends `"event": "test"` from its test button.

**Decision endpoint:** `POST /wp-json/pinomed/v1/registrations/decide`, header `X-PinoMed-Token`, body `{ "user_id": 42, "decision": "approve" | "reject", "role": "pm_staff" | "pm_supervisor", "by": "Name" }`.

- Success: `{ "ok": true, "decision": "approve", "role": "pm_staff", "role_label": "PinoMed Staff", "username": "…" }`
- Business problems (HTTP 200): `{ "ok": false, "reason": "already_decided" | "not_found", "message": "…" }`
- Errors: 400 bad input · 401 wrong token · 429 rate limited · 503 not configured.
