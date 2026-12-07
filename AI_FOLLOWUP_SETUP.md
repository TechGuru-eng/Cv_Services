# Gemini follow-up assistant

Add these settings to the hosting website's existing root `.env`, preserving
other settings. Never put the actual key into JavaScript or a public file.

```dotenv
GEMINI_API_KEY=YOUR_PRIVATE_KEY
GEMINI_FOLLOWUP_MODEL=gemini-2.5-flash
```

The existing `includes/ai-runtime.php` also supports the site's private settings
configuration. Upload `admin/api/ai-followup.php` and `admin/sms-panel.php`.
Keep the existing `includes/ai-runtime.php`, environment loader, order-resume
helper and prospect helper on the server. Enable PHP cURL and mbstring.

In the SMS panel, choose a recipient and level, click “Rédiger avec Gemini”,
edit the draft, and prepare it for approval. The existing SMS approval screen
still controls actual sending. Gemini generation does not send any SMS.

Google receives only the generic prospect situation and follow-up level. Names,
emails, phone numbers, CV files, private conversations and resume tokens are not
sent. The greeting and resume/payment link are added locally after generation.
No audit weaknesses are inferred from unavailable audit data.

The model is configurable because Gemini availability can vary by API account.
Provider failures show a recoverable error; standard level messages remain usable.
