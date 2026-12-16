# "Ask Finjan": AI menu assistant

A chat panel on `/menu` where customers ask about the menu in Arabic or English ("Something strong without milk?") and get a short answer with up to three suggested items. It runs on Claude through the official Anthropic PHP SDK (`anthropic-ai/sdk`).

## Turning it on

```dotenv
ANTHROPIC_API_KEY=sk-ant-...
ANTHROPIC_MODEL=claude-opus-5-5   # optional
```

With an empty key the feature is off: the menu page shows no widget and `POST /menu/assistant` answers 503. After changing `.env` in production, run `php artisan optimize` again.

## How it works

| Piece | Role |
|---|---|
| `app/AI/MenuAssistant.php` | Builds the instructions and the live menu (active products only), asks the model, and validates the answer |
| `app/AI/ClaudeAssistantModel.php` | The only class that talks to Claude: one Messages API call, structured JSON output, short timeout |
| `app/AI/AssistantModel.php` | Interface between the two, so tests use `tests/Fakes/FakeAssistantModel.php` and never call the network |
| `MenuAssistantController` + `AskMenuAssistantRequest` | `POST /menu/assistant`, JSON in and out, `throttle:10,1` per client |
| `resources/views/menu/assistant.blade.php`, `resources/js/menu-assistant.js` | Bootstrap offcanvas chat; bilingual strings in `lang/{ar,en}/assistant.php` |

## Safety and cost

- **Grounded answers.** The model sees only the active menu. Every product id it returns is checked against that menu; unknown, inactive and sold-out ids are dropped, and at most three are kept.
- **Prompt injection.** The customer's text goes in the user turn, apart from the instructions, and the model must answer in a fixed JSON schema (`reply`, `product_ids`). The reply is shown with `textContent`, never as HTML.
- **No leaks.** Failures (API error, refusal, malformed output) return one generic message. The log records the reason, never the question.
- **Bounded spend.** Questions are capped at 300 characters, requests at 10 per minute per client, and the call uses `effort: low` with a 25-second timeout and one retry. The instructions and menu are sent as a cacheable system block.
- **Refusals.** The request opts into the API's server-side fallback (`fallbacks: "default"`), so a policy decline is retried on the fallback model instead of failing.
- **Honest limits.** The assistant says it does not know when the menu is silent (allergens, calories, hours) and points to the staff; the panel says answers are AI-generated.

## Tests

```bash
php artisan test --filter='MenuAssistantTest|ClaudeAssistantModelTest'
```

`ClaudeAssistantModelTest` runs the real SDK against a mocked Guzzle transport, so it checks the exact request (model, JSON schema, effort, fallback header) and each failure path offline. `MenuAssistantTest` covers menu grounding, id filtering, validation, the 503 paths, the rate limit and the widget on the menu page.
