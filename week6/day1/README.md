# Week 6 Day 1 – Smart Reminders: Automation Rules + AI-Suggested Timing

## 1. Feature Overview
Implemented an end-to-end **Smart Reminders** system for **Leads** in EspoCRM `10.1.5`, combining:
1. **Automated Inactivity Reminders:** A scheduled automation job (`ProcessSmartLeadReminders`) that detects active, assigned Leads uncontacted for `>= 3` days (configurable) and dispatches idempotent reminder emails to the assigned salesperson.
2. **AI-Suggested Follow-Up Timing:** An authenticated API and **Smart Reminder** Lead side panel powered by the existing W5D5 **Groq AI** integration (`openai/gpt-oss-20b`), analyzing real CRM activity history (`Call`, `Meeting`, `Email`, `Task`, `Note`) to suggest optimal follow-up timing, confidence, reason, and next action with deterministic fallback support.

---

## 2. Problem Statement
Sales representatives frequently lose track of warm Leads when no manual follow-up task is created after initial outreach. Reviewing every inactive Lead manually is error-prone, while static follow-up reminders lack context about past interactions and optimal outreach timing.

---

## 3. Architecture

### Native Workflow vs. Supported Scheduled Job Decision
EspoCRM `10.1.5` Community Edition does **not** include the commercial Advanced Pack `Workflow` module. Rather than inventing unsupported Workflow metadata APIs, Feature A implements EspoCRM's native **Scheduled Job** and **EmailSender** architecture (`Espo\Core\Job\JobDataLess` registered in `scheduledJobs.json`).

```text
[Cron / cron.bat] -> Scheduled Job: ProcessSmartLeadReminders
                        │
                        ▼
               SmartReminderService
       ┌────────────────┼────────────────┐
       ▼                ▼                ▼
  LeadHistoryReader   Conditions     EspoReminderEmailDispatcher
  (Calls/Meetings/    - Active/!Conv  (EmailSender + CRM SMTP
   Emails/Tasks/Notes)- Assigned Rep   respect + retry strategy)
                      - Valid Email
                      - >= 3 Days Inactive
                      - Idempotent Reference Key

[Lead Detail View -> Smart Reminder Panel]
       │  GET  /api/v1/SmartReminder/status?leadId=...
       │  POST /api/v1/SmartReminder/suggestTiming
       ▼
  FollowUpRecommendationService
       ├─ Reads Lead + Real History (LeadHistoryReader, ACL enforced)
       ├─ Calls existing W5D5 GroqClient + GroqConfig (openai/gpt-oss-20b)
       ├─ Validates JSON schema + strictly future ISO-8601 date
       └─ Deterministic Fallback if Groq unavailable / timed out / rate-limited
```

---

## 4. Automation Rule: Trigger -> Condition -> Action

| Stage | Behavior |
|---|---|
| **Trigger** | Scheduled Job `ProcessSmartLeadReminders` (`0 * * * *`) checks active Leads where `now - referenceDate >= 3 days` (72 hours, configurable via `smartReminderInactivityDays` or `SMART_REMINDER_INACTIVITY_DAYS`). `referenceDate` is the latest completed contact activity (`Held` Call/Meeting, `Sent`/`Archived` Email, `Completed` Task) or `Lead.createdAt` if never contacted. |
| **Conditions** | 1. Lead is not `deleted`.<br>2. Lead `status` is not `Converted`, `Recycled`, or `Dead`, and `convertedAt` is `null`.<br>3. Lead has an active assigned salesperson (`assignedUserId`) with a valid email address.<br>4. CRM outbound email/SMTP is configured (`EmailSender::hasSystemSmtp()`).<br>5. Lead has not already been reminded for the same inactivity reference (`smartReminderLastContactReference`). |
| **Action** | Sends an HTML reminder email to the assigned salesperson containing Lead name, Company name (`accountName` if set), Lead email (or `Not provided`), Last contacted date, Inactive days, Suggested next action, and direct CRM link (`#Lead/view/{id}`), then updates Lead tracking fields (`smartReminderStatus = Reminded`, `smartReminderLastSentAt`, `smartReminderLastContactReference`). |

---

## 5. Backend Components
* `custom/Espo/Custom/Tools/SmartReminder/SmartReminderConfig.php` – Threshold (`3` days default), retry count (`2`), batch size (`50`), site URL, and timezone resolution.
* `custom/Espo/Custom/Tools/SmartReminder/LeadHistoryReader.php` – Reads real `Call`, `Meeting`, `Email`, `Task`, and `Note` records linked to the Lead without fabricating history.
* `custom/Espo/Custom/Tools/SmartReminder/ReminderEmailDispatcherInterface.php` & `EspoReminderEmailDispatcher.php` – Clean wrapper around `Espo\Core\Mail\EmailSender`.
* `custom/Espo/Custom/Tools/SmartReminder/SmartReminderService.php` – Evaluates eligibility, enforces idempotency, retries transient `SendingError`s, and formats reminder emails.
* `custom/Espo/Custom/Jobs/ProcessSmartLeadReminders.php` – Native `JobDataLess` scheduled job.
* `custom/Espo/Custom/Tools/SmartReminder/FollowUpRecommendationService.php` – Reuses W5D5 `GroqClient` and `GroqConfig`, enforces user auth and `Lead` read ACL, minimizes PII sent to Groq, validates ISO-8601 dates and JSON schema, and provides deterministic fallback.
* `custom/Espo/Custom/Api/PostSmartReminderSuggestTiming.php` & `GetSmartReminderStatus.php` – Authenticated API actions mapped in `custom/Espo/Custom/Resources/routes.json`.

---

## 6. Frontend Integration
* `custom/Espo/Custom/Resources/metadata/clientDefs/Lead.json` – Appends the **Smart Reminder** side panel on Lead `detail` and `detailSmall` views (`"__APPEND__"`).
* `client/custom/src/views/lead/record/panels/smart-reminder.js` – Displays Lead name, Last Contacted date, Inactivity duration, Reminder status badge, **"Suggest Follow-up Time"** button, loading spinner, inline error handling, and AI recommendation details (`suggested_follow_up`, `confidence`, `recommended_action`, `reason`, and fallback indicator).

---

## 7. API Documentation
Full endpoint specifications, validation rules, and sample requests/responses are documented in [Week6_Day1_API_Documentation.txt](./Week6_Day1_API_Documentation.txt).

Endpoints:
- `GET /api/v1/SmartReminder/status?leadId=<LEAD_ID>`
- `POST /api/v1/SmartReminder/suggestTiming`

---

## 8. Groq Integration
Reuses W5D5 [`GroqConfig.php`](../../custom/Espo/Custom/Tools/AiSummarizer/GroqConfig.php) and [`GroqClient.php`](../../custom/Espo/Custom/Tools/AiSummarizer/GroqClient.php) with model `openai/gpt-oss-20b`.
- API key is read strictly on the server via `.env`, OS/Apache environment variables, or `data/config-internal.php` — never exposed to JavaScript or logs.
- Only sanitized Lead metadata (status, source, industry, `doNotCall`, history timestamps, activity type/status, short subject) is sent to Groq.
- Prompt explicitly prohibits fabricating interaction history or ungrounded time-of-day preferences.

---

## 9. Installation & Configuration
1. Checkout branch `feat/w6d1-3m-iranna`.
2. Ensure `.env` has a valid `GROQ_API_KEY` and `GROQ_MODEL=openai/gpt-oss-20b` (see `.env.example`).
3. Configure outbound SMTP in EspoCRM **Administration → Outbound Emails** for live reminder delivery.
4. Ensure a Scheduled Job record for `ProcessSmartLeadReminders` exists and is **Active** in **Administration → Scheduled Jobs** (hourly cron via `cron.bat` / `cron.php`).
5. Clear cache and rebuild metadata/schema:
   ```powershell
   php command.php clear-cache
   php command.php rebuild
   ```

---

## 10. Testing Instructions
All unit tests mock `EmailSender` delivery and Groq HTTP calls (no live emails sent, no live API key required):
```powershell
php vendor/bin/phpunit tests/unit/Espo/Custom
php vendor/bin/phpstan analyse --level=5 custom/Espo/Custom/Api/PostSmartReminderSuggestTiming.php custom/Espo/Custom/Api/GetSmartReminderStatus.php custom/Espo/Custom/Jobs/ProcessSmartLeadReminders.php custom/Espo/Custom/Tools/SmartReminder
```

Verified automated test coverage (`55 tests, 276 assertions` across W5D4, W5D5, and W6D1):
1. Lead uncontacted for 3 days -> reminder sent & state saved.
2. Lead contacted `< 3` days ago -> skipped (`below_inactivity_threshold`).
3. Lead / assigned salesperson without valid email -> safe handling without crashes or invalid sends.
4. Lead already converted -> skipped (`converted_or_inactive_status`).
5. Duplicate reminder prevention -> idempotent `smartReminderLastContactReference` prevents repeat sends for same inactivity period.
6. Retry recovery -> transient `SendingError` retried cleanly.
7. Timezone & exact 72-hour boundary handling (`UTC` vs `Asia/Kolkata`).
8. AI recommendation success -> validated JSON schema & zero PII/secret leakage.
9. Groq API failure (`429`/timeout/unavailable) -> deterministic fallback returned.
10. Invalid AI JSON & past timestamp -> rejected cleanly by validator; deterministic fallback returned in default mode.
11. Missing lead history -> passed honestly (`hasInteractionHistory: false`) without fabrication.
12. Invalid Lead ID / missing Lead / ACL permission checks (`Forbidden`, `NotFound`, `BadRequest`).

---

## 11. Screenshots
Save screenshots in `week6/day1/screenshots/`:
1. `01-scheduled-job-config.png` – Administration → Scheduled Jobs showing `Process Smart Lead Reminders`.
2. `02-smart-reminder-panel.png` – Lead Detail View showing the Smart Reminder side panel (Lead name, last contacted date, inactivity duration, status).
3. `03-ai-suggested-timing.png` – Result after clicking **Suggest Follow-up Time** with AI timing, confidence, explanation, and recommended action.
4. `04-phpunit-test-output.png` – Successful `phpunit` and `phpstan` terminal execution output.

---

## 12. Known Limitations
- Because EspoCRM `10.1.5` Community Edition does not bundle the commercial Workflow module, automated inactivity tracking uses EspoCRM's native Scheduled Job + Cron runner (`cron.bat` / `cron.php`).
- Outbound reminder email delivery requires valid SMTP settings under EspoCRM **Administration → Outbound Emails**; when unconfigured, the job logs a warning and safely skips sending without corrupting Lead state.
- AI timing recommendations depend on Groq API availability; when Groq is unreachable or returns malformed output, the service safely falls back to a deterministic next-business-hour recommendation (`confidence: "low"`).
