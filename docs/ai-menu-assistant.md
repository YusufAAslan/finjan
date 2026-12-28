# "Ask Finjan": AI menu assistant

Customers can ask about Finjan's menu in Arabic, English, or Turkish, get contextual recommendations, and continue a bounded conversation. The assistant uses Groq's OpenAI-compatible Chat Completions API through Laravel's HTTP client.

## Turning it on

```dotenv
GROQ_API_KEY=
GROQ_MODEL=openai/gpt-oss-120b   # optional
```

With an empty key, the widget is hidden in every environment and `POST /menu/assistant` answers 503. Set the key on the server and rebuild Laravel's config cache after changing `.env`.

## Architecture

| Piece | Role |
|---|---|
| `app/AI/MenuProductRetriever.php` | Searches current active, in-stock products and returns up to 12 relevant bilingual candidates |
| `app/AI/MenuAssistant.php` | Builds factual context, passes bounded history, and validates model product IDs against the retrieved set and live stock |
| `app/AI/GroqAssistantModel.php` | The only class that calls Groq: one Chat Completions request, strict JSON schema, short timeout |
| `app/AI/AssistantModel.php` | Provider boundary; tests use `tests/Fakes/FakeAssistantModel.php` and never call the network |
| `MenuAssistantController` + `AskMenuAssistantRequest` | `POST /menu/assistant`, JSON in and out, `throttle:10,1` per client; conversation state stays in the Laravel session |
| `resources/views/menu/assistant.blade.php`, `resources/js/menu-assistant.js` | Bilingual offcanvas chat, follow-up chips, and add-to-cart actions through the existing cart route |

Retrieval uses the existing database as the source of truth: bilingual product and category names, descriptions, prices, and stock. The SQL query only loads active, in-stock products matching query terms or their known aliases, selects the fields retrieval needs, and eager-loads categories; it does not hydrate the entire active catalog on each question. Candidate matching uses normalized tokens, safe Arabic clitic/article handling, product/category concepts, and a minimum-length token-prefix match for partial names. Name matches rank above category matches, which rank above description matches. Cold beverage intent is resolved across menu types, so it can include both an `Iced Coffee` category and `Chilled Soft Drinks` even when the Arabic wording does not literally occur in both category names. Explicit budget and cheapest requests are filtered/ranked using current prices. This is deterministic lexical retrieval, not embeddings, vector search, or LLM query rewriting. The prompt receives structured JSON for at most 12 candidates, not the full catalog. The response schema contains `reply`, integer `product_ids`, and `follow_ups`; Laravel drops IDs outside the candidate set and rechecks active status and stock before returning current product data and prices.

Up to eight user/assistant messages (four exchanges) and the last recommended product IDs are kept in the current Laravel session. They are sent as separate chat turns, never folded into system instructions. For a short contextual follow-up, retrieval carries forward the latest user question's intent rather than combining every prior question. This is short-lived, per-session context—not a permanent customer profile or cross-device history.

The product schema has no structured fields for sizes, customizations, ingredients, or allergens. The assistant may use only what a product description explicitly records; a listed recipe or an omitted ingredient does not prove a product is free from that ingredient. It must not infer allergy safety or invent missing details and should refer customers to staff. Recommendation cards use the existing cart endpoint, which revalidates availability and quantity.

The model may not call arbitrary SQL or PHP tools. Server-side retrieval is sufficient for the current catalog and keeps product, price, and availability decisions in Laravel.

## Free provider and models

| Provider | Endpoint | Accepted models |
|---|---|---|
| Groq | `https://api.groq.com/openai/v1/chat/completions` | `openai/gpt-oss-120b` (default), `openai/gpt-oss-20b` |

These are the only accepted model IDs. The integration makes one request to Groq and has no provider or model fallback. Use Groq's $0 Free plan; do not upgrade the account to a pay-per-token plan for this feature. Free-plan limits can change; see [Groq billing plans](https://console.groq.com/settings/billing/plans), [model availability](https://console.groq.com/docs/models) and [rate limits](https://console.groq.com/docs/rate-limits).

## Safety and cost

- **Grounded answers.** Only retrieved, active, in-stock items can be recommended. Laravel resolves stable product IDs and rechecks availability before returning them.
- **Current prices.** Prices are fetched from the database for each request and displayed from the server response; the model cannot set cart prices.
- **Prompt injection.** Customer history is sent only in user/assistant roles. Menu records and customer text are treated as data, and the reply is rendered with `textContent`.
- **No leaks.** Failures return one generic message. Logs contain safe HTTP status/error codes and token counts, never the key, question, or raw provider response.
- **Bounded usage.** Questions are capped at 300 characters, requests at 10 per minute per client, history at eight messages, candidate context at 12 products, completions at 700 tokens, and calls at a 25-second timeout.
- **Honest limits.** The assistant does not invent data absent from the product descriptions and points customers to staff for allergens or other unrecorded facts.

## Tests

```bash
php artisan test --filter='MenuAssistantTest|MenuProductRetrieverTest|GroqAssistantModelTest'
```

Provider tests use `Http::fake()`. Feature and retrieval tests cover bilingual matching, Arabic cold-temperature variants, broad cold-beverage/category searches, partial product names, budget/cheapest ranking, contextual intent carry-over, bounded history, product-ID validation, API failures, rate limits, and widget/cart UI data without network access.
