# AI service contract

The assistant in PinoMed does not contain a language model. WordPress forwards each question to **your own retrieval service** (RAG: retrieval-augmented generation) and relays the answer. This repository does **not** include that service; any backend that implements the API below works.

```mermaid
sequenceDiagram
  participant B as Browser
  participant W as WordPress (pinomed-core)
  participant S as Your AI service
  B->>W: POST /wp-json/pinomed/v1/chat/stream (cookie + nonce)
  W->>W: member check, rate limit (20 messages/min)
  W->>S: POST /api/chat/stream (Bearer key, pseudonymous user id)
  S-->>W: SSE: delta ... done
  W-->>B: SSE: delta ... done (and saves the chat)
```

The browser never sees the API key. WordPress never sends names or emails: users are identified by `X-PM-User`, an HMAC of the user id.

## Authentication

Every request carries:

- `Authorization: Bearer <API key>`
- `X-PM-User: <32 hex characters>` (chat endpoints only; stable per user, not reversible without the site's salt)

## Chat

`POST /api/chat` (single JSON answer) and `POST /api/chat/stream` (Server-Sent Events). Request body:

```json
{
  "message": "What is in the airway shelf?",
  "language": "en",
  "conversation_id": "abc123 or null",
  "context": { "page": "trolleys", "trolley_id": 12 },
  "access": "staff"
}
```

- `language`: `fa` or `en`. `access`: `staff` or `supervisor`; the service must not use *supervisor-only* documents for `staff`.
- `message` is at most 2000 characters.

**`/api/chat` response (200):**

```json
{
  "answer": "…",
  "sources": [ { "title": "Airway trolley", "reference": "p. 3", "trolley_id": 12 } ],
  "conversation_id": "abc123"
}
```

**`/api/chat/stream`** answers with `text/event-stream`:

```
event: delta
data: {"t":"partial text"}

event: done
data: {"sources":[...],"conversation_id":"abc123"}

event: error
data: {"code":"timeout"}
```

Status codes the plugin understands: `429` (rate limited) and `504` (timeout); other failures are shown as "assistant unavailable".

## Document management (used by Settings → PinoMed documents)

| Method and path | Purpose |
|---|---|
| `GET /api/docs` | List documents and index state (`index.state`: `idle` / `building`, `index.error`) |
| `POST /api/docs?name=<file>&level=staff\|supervisor` | Upload a document. Body is the raw file (`application/octet-stream`); PDF, TXT or MD |
| `DELETE /api/docs?name=<file>&level=staff\|supervisor` | Delete a document |
| `GET /api/index` | Index information (`knowledge_base`) |
| `POST /api/index/rebuild?full=0\|1` | Re-index |

Errors should return JSON like `{"error":{"code":"…"}}` or `{"code":"…"}`.

## Trolley data sync

Whenever a trolley is saved, WordPress uploads a Markdown document named `trolley-<id>.md` with `level=staff` (and deletes it when the trolley is unpublished). The service should index it like any other document, and return `trolley_id` in `sources` so the chat can link to the trolley page.
