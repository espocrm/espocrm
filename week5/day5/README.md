# Week 5 Day 5 – AI Conversation Summarizer (Groq Integration in EspoCRM)

## 1. Project Overview
Implemented an authenticated, end-to-end **AI Conversation Summarizer** inside EspoCRM `10.1.5` powered by the **Groq Chat Completions API**. CRM users can summarize customer conversations (emails, call logs, meeting descriptions, case notes, or pasted transcripts) directly from CRM record views into eight structured, business-ready sections.

---

## 2. Problem Statement
Sales, account, and support teams spend significant time reading long email threads, call notes, and case histories before customer follow-ups. Without automated summarization, key requirements, unresolved pain points, decisions, and next actions are easily missed or inconsistently logged.

---

## 3. Why Groq is Used
- **Low-latency inference**: Groq LPU hardware executes open-weight LLMs (e.g., `openai/gpt-oss-20b`, `openai/gpt-oss-120b`, `qwen/qwen3.8-27b`) with fast turnaround suitable for interactive CRM modals.
- **OpenAI-compatible REST API**: Clean `POST /openai/v1/chat/completions` JSON interface with `response_format: {"type": "json_object"}` for deterministic schema parsing.
- **Configurable model & cost control**: Model name, timeout, and API URL are configurable via environment/server configuration without code edits.

---

## 4. AI Integration Architecture
```text
CRM User (Record / Activity Detail View)
   │  Clicks Actions -> "AI Summarize"
   ▼
EspoCRM Frontend (AMD Handler + Modal View)
   │  POST /api/v1/AiSummarizer/summarize (Session / X-Api-Key authenticated)
   ▼
Authenticated Custom API (Espo\Custom\Api\PostAiSummarize)
   │  Parses JSON body, validates fields, maps domain errors cleanly
   ▼
Conversation Summarization Service (Espo\Custom\Tools\AiSummarizer\SummarizationService)
   │  Checks User auth + entity/record read ACL, sanitizes text, enforces 20,000-char limit
   ▼
Groq HTTP Client (Espo\Custom\Tools\AiSummarizer\GroqClient)
   │  Uses Espo\Core\HttpClient\ClientFactory (HTTPS only, timeouts, Bearer auth)
   ▼
Groq Chat Completions API (https://api.groq.com/openai/v1/chat/completions)
   │  Returns structured JSON completion
   ▼
Response Validation & Normalization -> EspoCRM Modal (8 Sections + Copy Summary)
```

---

## 5. Backend Implementation
- [GroqConfig.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Tools/AiSummarizer/GroqConfig.php)
  - Resolves `GROQ_API_KEY`, `GROQ_MODEL`, `GROQ_API_URL`, and `GROQ_TIMEOUT_SECONDS` from OS/Apache environment variables, an optional gitignored local `.env` file, or EspoCRM's internal server config (`data/config-internal.php`).
  - Rejects placeholder keys (`your_groq_api_key_here`), enforces `https://` endpoint URLs, and clamps timeouts between `5` and `120` seconds.
- [GroqClient.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Tools/AiSummarizer/GroqClient.php)
  - Uses EspoCRM `10.1.5` core `Espo\Core\HttpClient\ClientFactory`, `RequestCreator`, and `Util::streamFor()`.
  - Handles timeouts (`504`), Groq authentication failures (`502` without exposing keys), rate limits (`429`), provider `5xx` errors (`503`), and malformed payloads (`502`).
- [SummarizationException.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Tools/AiSummarizer/SummarizationException.php)
  - Typed domain exceptions mapping error codes and HTTP status codes cleanly.
- [SummarizationService.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Tools/AiSummarizer/SummarizationService.php)
  - Verifies an authenticated non-system `User` (`hasId()` and `!isSystem()`), and when `entityType` / `entityId` are supplied, enforces `Acl::checkScope(..., 'read')` and `Acl::checkEntityRead(...)`.
  - Strips unsafe control characters, rejects empty text (`400`), enforces `MAX_TEXT_LENGTH = 20000` (`400`), builds a strict anti-fabrication prompt, and validates all 8 output fields:
    1. `conversationSummary`
    2. `keyDiscussionPoints`
    3. `customerRequirements`
    4. `customerPainPoints`
    5. `decisionsMade`
    6. `pendingIssues`
    7. `actionItems`
    8. `suggestedFollowUp`
- [PostAiSummarize.php](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Api/PostAiSummarize.php) & [routes.json](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/routes.json)
  - Exposes authenticated route `POST /api/v1/AiSummarizer/summarize`.

---

## 6. Frontend Implementation
- [Global.json (clientDefs)](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/metadata/clientDefs/Global.json)
  - Appends `aiSummarize` to `detailActionList` using `"__APPEND__"` so existing core actions (`viewAuditLog`, `viewUserAccess`, `lock`, `unlock`) remain intact.
- [Global.json (i18n)](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/custom/Espo/Custom/Resources/i18n/en_US/Global.json)
  - Adds English UI labels while preserving `ActivityDashboard` translations from W5D4.
- [ai-summarizer.js (handler)](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/client/custom/src/handlers/ai-summarizer.js)
  - Shows **AI Summarize** in the record Actions dropdown for `Case`, `Account`, `Contact`, `Lead`, `Opportunity`, `Call`, `Meeting`, `Email`, and `Task` when the user is non-portal and has `read` ACL access.
- [ai-summarizer.js (modal)](file:///C:/Users/VERSH/OneDrive/Desktop/Cynaris%20Solutions/espocrm/client/custom/src/views/modals/ai-summarizer.js)
  - Pre-fills record details (`name`/`subject`, `status`, `description`/`bodyPlain`/stripped `body`), supports loading recent Stream notes (`GET /:scope/:id/stream`), displays a character counter (`0 / 20,000`), shows a loading spinner, blocks duplicate submissions while in-flight, escapes all rendered AI text via `this.getHelper().escapeString(...)`, displays inline errors (`xhr.errorIsHandled = true`), and provides a **Copy Summary** button.

---

## 7. API Endpoint Documentation
- Endpoint: `POST /api/v1/AiSummarizer/summarize`
- Full specification, validation rules, and fictional examples: [Week5_Day5_API_Documentation.txt](./Week5_Day5_API_Documentation.txt).

---

## 8. Environment Configuration
1. Copy `.env.example` to `.env` in the repository root (already listed in `.gitignore`):
   ```powershell
   Copy-Item .env.example .env
   ```
2. Set your real Groq API key in `.env`:
   ```dotenv
   GROQ_API_KEY=gsk_your_real_key_here
   GROQ_MODEL=openai/gpt-oss-20b
   GROQ_API_URL=https://api.groq.com/openai/v1/chat/completions
   GROQ_TIMEOUT_SECONDS=30
   ```
   Alternatively, set `GROQ_API_KEY` as a Windows/Apache environment variable (`SetEnv GROQ_API_KEY "..."`), or add `'groqApiKey' => '...'` to `data/config-internal.php` (never `data/config.php` or frontend files).
3. **Windows PHP SSL CA Bundle (Required if cURL error 60 occurs)**:
   Ensure `curl.cainfo` and `openssl.cafile` in `C:\php\php.ini` point to a valid CA bundle (e.g., `C:\Program Files\Git\mingw64\etc\ssl\certs\ca-bundle.crt`) and restart Apache.

---

## 9. Installation Instructions
1. Pull/checkout branch `feat/w5d5-3m-iranna`.
2. Ensure Composer dependencies are installed (`composer install` if needed).
3. Configure `GROQ_API_KEY` as described in Section 8.
4. Clear EspoCRM cache and rebuild metadata/routes:
   ```powershell
   php command.php clear-cache
   php command.php rebuild
   ```
5. Ensure Apache is running and open `http://localhost/`.

---

## 10. Testing Instructions
All unit tests mock `Espo\Core\HttpClient\Client` and do **not** require a live Groq API key:
```powershell
php vendor/bin/phpunit tests/unit/Espo/Custom
php vendor/bin/phpstan analyse custom/Espo/Custom/Api/PostAiSummarize.php custom/Espo/Custom/Tools/AiSummarizer
```
Verified test coverage includes:
- Valid conversation -> 8-section structured summary
- Empty / whitespace-only conversation rejection (`400`)
- Oversized / invalid JSON / missing field request rejection (`400`)
- Groq authentication failure (`401`/`403` -> `502` without leaking secret)
- Groq API timeout (`504`)
- Groq rate-limit response (`429`)
- Malformed AI JSON or missing schema keys (`502`)
- Unauthenticated user, system user, denied scope ACL, denied record ACL (`403`), missing record (`404`)
- Zero credential leakage in API payloads or logs

---

## 11. Security Considerations
- **No hardcoded secrets**: API key is loaded only on the server via `GroqConfig`.
- **No secret exposure**: API key is never returned in JSON responses, headers, logs, or JavaScript files.
- **Git hygiene**: `/.env` and `/.env.*` (except `!.env.example`) are ignored in `.gitignore`.
- **Authentication & ACL**: Route requires EspoCRM authentication (`noAuth` is `false` by default) and `SummarizationService` enforces `Acl::checkScope` + `Acl::checkEntityRead` whenever `entityType`/`entityId` are provided.
- **Input & Output Safety**: Control characters stripped, 20,000-char max limit enforced, HTTPS-only Groq URL validated, and all rendered HTML escaped with `escapeString()`.
- **Privacy in Logs**: Raw conversation text is never written to EspoCRM logs.

---

## 12. Screenshots (How to Capture Genuine Evidence)
Store captured screenshots in `week5/day5/screenshots/`:
1. **Start Apache** (if not already running) and ensure `.env` contains a valid `GROQ_API_KEY`.
2. Open `http://localhost/` in your browser and sign in as `admin` (or a CRM user).
3. Open any **Case**, **Account**, **Lead**, **Opportunity**, **Call**, **Meeting**, or **Email** record.
4. Open the top-right **Actions (`...`)** menu -> click **AI Summarize**.
   - Capture `01-ai-summarizer-modal-input.png` showing the modal and conversation input.
5. Click **Generate Summary** (or paste a sample multi-turn customer conversation first).
   - Capture `02-ai-summarizer-output.png` showing the 8 structured summary sections and **Copy Summary** button.
6. Capture API evidence using PowerShell or Postman/Insomnia (replace `<YOUR_ESPO_API_KEY>` with a local EspoCRM user API key):
   ```powershell
   $headers = @{
       "X-Api-Key" = "<YOUR_ESPO_API_KEY>"
       "Content-Type" = "application/json"
   }
   $body = @{
       conversationText = "Customer Acme Corp requested SSO setup by Friday. Currently blocked on IdP metadata export."
   } | ConvertTo-Json
   Invoke-RestMethod -Uri "http://localhost/api/v1/AiSummarizer/summarize" -Method Post -Headers $headers -Body $body | ConvertTo-Json -Depth 6
   ```
   - Capture `03-api-request-response.png`.
7. (Optional) Submit empty text or temporarily test without a valid key to capture `04-error-handling.png`.

---

## 13. Known Limitations
- Summarization processes the text visible in the modal input (record fields + optional recent Stream notes); it does not automatically traverse binary attachments (PDF/DOCX) or all linked child emails in a single click.
- Requires outbound HTTPS connectivity from the PHP/Apache server to `api.groq.com` and a valid `GROQ_API_KEY`.
- Summaries are generated on demand and are not persisted to a dedicated database table unless copied by the user.
