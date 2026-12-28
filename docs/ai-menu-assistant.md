# "Ask Finjan": AI menu assistant

A chat panel where customers ask about the menu in Arabic, Turkish or English ("Something strong without milk?") and get a short answer with up to three suggested items. It calls Groq's OpenAI-compatible Chat Completions API through Laravel's HTTP client.

## Turning it on

```dotenv
GROQ_API_KEY=
GROQ_MODEL=openai/gpt-oss-120b   # optional
```

With an empty key, the widget is hidden outside the local environment and `POST /menu/assistant` answers 503. In local, the widget is visible on pages using the public layout so it can be tested; getting an answer still requires a key. After changing `.env`, run `php artisan config:clear`.

## How it works

| Piece | Role |
|---|---|
| `app/AI/MenuAssistant.php` | Builds the short instructions and compact menu (available products only), asks the model, and validates recommendations |
| `app/AI/GroqAssistantModel.php` | The only class that calls Groq: one Chat Completions request, strict JSON schema, short timeout |
| `app/AI/AssistantModel.php` | Interface between the two, so tests use `tests/Fakes/FakeAssistantModel.php` and never call the network |
| `MenuAssistantController` + `AskMenuAssistantRequest` | `POST /menu/assistant`, JSON in and out, `throttle:10,1` per client |
| `resources/views/menu/assistant.blade.php`, `resources/js/menu-assistant.js` | Bootstrap offcanvas chat; bilingual strings in `lang/{ar,en}/assistant.php` |

Groq's OpenAI-compatible strict `json_schema` response format is used for structured answers. The application parses the returned JSON and matches each recommended `{name, category}` pair against available products before returning the existing product objects to the UI. The model receives one compact line per available product in the form `name | category | price | short tags`; tags are a maximum 24-character snippet of the current locale's description. IDs, images, timestamps, long descriptions and duplicate translations are omitted. Only the current question is sent; previous chat turns are not sent.

The request caps completions at 700 tokens and sets `reasoning_effort: low`. Successful provider responses log `usage.prompt_tokens` and `usage.completion_tokens`.

## Free provider and models

| Provider | Endpoint | Free-tier models |
|---|---|---|
| Groq | `https://api.groq.com/openai/v1/chat/completions` | `openai/gpt-oss-120b` (default), `openai/gpt-oss-20b` |

These are the only accepted model IDs. The integration makes one request to Groq and has no provider or model fallback. Use Groq's $0 Free plan; do not upgrade the account to a pay-per-token plan for this feature. Free-plan limits can change; see [Groq billing plans](https://console.groq.com/settings/billing/plans), [model availability](https://console.groq.com/docs/models) and [rate limits](https://console.groq.com/docs/rate-limits).

## Safety and cost

- **Grounded answers.** The model sees only available products. Recommendations are matched against that menu; unknown, inactive and sold-out items are dropped, and at most three are kept.
- **Intent matching.** The prompt directs the assistant to match typos, informal spelling, transliteration and synonyms; Turkish tea recommendations should use the closest available menu item rather than refusing because wording differs.
- **Prompt injection.** The customer's text goes in the user turn, apart from the instructions, and the model must answer with a JSON object containing `reply` and `products` (name/category pairs). The reply is shown with `textContent`, never as HTML.
- **No leaks.** Failures (API error, refusal, malformed output) return one generic message. Logs include the HTTP status or safe error code and token usage counts, never the key, question or raw provider response.
- **Bounded usage.** Questions are capped at 300 characters, requests at 10 per minute per client, completions at 700 tokens, and each call has a 25-second timeout. Previous chat history is not sent. Only the two free-tier model IDs above are accepted.
- **Honest limits.** The assistant says it does not know when the menu is silent (allergens, calories, hours) and points to the staff; the panel says answers are AI-generated.

## Tests

```bash
php artisan test --filter='MenuAssistantTest|GroqAssistantModelTest'
```

`GroqAssistantModelTest` uses `Http::fake()` to check the request, token usage logging, JSON parsing, API failures and timeouts without network access. `MenuAssistantTest` covers compact menu grounding, recommendation matching, validation, the 503 paths, the rate limit and widget visibility.
