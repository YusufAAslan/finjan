# Finjan website chat bot (100% local)

A chat widget on every public page (bottom corner) that answers customers in Syrian
dialect, MSA, English and Arabizi. It runs entirely inside the Laravel app: rules,
database keywords and fuzzy matching. **No AI provider, no external HTTP calls, no new
dependencies.** Customer text never leaves the server.

## How a message is answered

```
widget (resources/js/chat.js) ──POST /chat (CSRF, throttle 20/min)──► ChatController
  └► Bot::reply()
       ├─ quick-reply button?  → mapped straight to an intent (Bot::ACTIONS)
       ├─ Normalizer          → one canonical form for data and messages
       ├─ IntentMatcher       → best intent + confidence (keywords from DB)
       ├─ EntityExtractor     → products / categories mentioned (active only)
       ├─ Tools               → the only data access (menu, prices, points, rewards…)
       └─ lang/{ar,en}/bot.php → localized reply + buttons
```

| Piece | File |
|---|---|
| Normalizer (alef/ya/ta-marbuta/hamza, tashkeel, Arabic-Indic digits, `هلاااا`→`هلا`) | `app/Bot/NLP/Normalizer.php` |
| Arabizi → Arabic candidate (`shu 3ndkon` → `شو عندكن`) | `app/Bot/NLP/ArabiziTransliterator.php` |
| Multibyte Levenshtein (1 edit for 4–6 letters, 2 for 7+, none under 4) | `app/Bot/NLP/Fuzzy.php` |
| Cached snapshot of keywords, stopwords, product/category names + aliases | `app/Bot/NLP/Knowledge.php` |
| Intent scoring | `app/Bot/NLP/IntentMatcher.php` |
| Product/category detection | `app/Bot/NLP/EntityExtractor.php` |
| Data tools | `app/Bot/Tools.php` |
| Routing intent → reply | `app/Bot/Bot.php` |

### Scoring

Each active keyword is checked against the message (and its Arabizi transliteration):

| Match | Base score |
|---|---|
| `exact` – whole message equals the keyword | 4 |
| `phrase` – multi-word phrase appears in order | 3 |
| `word` – whole word present | 2 |
| `prefix` – a word starts with the keyword | 1.5 |
| fuzzy – an **unknown** word within the edit tolerance of a single-word keyword | 0.75 |

Score = base × keyword weight (+ a tiny bonus for longer phrases). Scores add up per
intent and are multiplied by `1 + priority/100`. Stopwords are ignored for word/fuzzy
matching only; phrases still see them. Confidence = score ÷ `bot.full_score` (3.0),
capped at 1. Below `bot.threshold` (0.3) the intent is `unknown`.

- A fuzzy hit alone never passes the threshold, its weight is capped at 1, and words that are
  already known (`قديش`, `تمام`) are never fuzzy-matched to other known words.
- Keywords of one intent that canonicalise to the same tokens (`بقديش` = `قديش`) count once.
- Messages with no letters or digits (`😂😂`, `...`, `؟؟؟`) are `empty_or_gibberish` straight away.

### Normalisation

Applied identically to keywords, names, aliases and messages:

- Spelling: alef/ya/ta-marbuta/hamza, tashkeel, tatweel, Arabic-Indic digits, `هلاااا`→`هلا`, `hiiii`→`hi`.
- Dialect suffixes (words of 4+ letters): plural waw `بتوصلوا`→`بتوصلو`, `عندكم/عندكو`→`عندكن`,
  doubled final letter `شكراا`→`شكرا`.
- Chat abbreviations: `pls/plz`→please, `thx/tnx`→thanks, `okay`→ok, `tmm`→tamam, `ya3ni`→يعني, `اوك`→اوكي.
- Articles `ال، بال، وال، فال، كال، عال، لل` are always stripped; a one-letter clitic
  (`و ب ف ل ك ع م`) only when the rest is a known word, so the original word stays when unsure.
- English plural `s` is stripped when the singular is a known word (`cards`→`card`).
- Café synonyms in `config/bot.php` → `synonyms` map variants to the spelling used in product
  names (`شوكولاته`→`شوكولا`, `كابوتشينو`→`كابتشينو`, `ايس`→`ايسد`), so every product gets them for free.
- Arabizi: number-letters (`2 3 4 5 6 7 8 9`), digit-free words (`kadesh`, `andkon`, `ser`) and
  `bel/el` joining (`bel 3arabi`→`بالعربي`); plain English is never transliterated.

### Tie-breaking and multi-intent messages

1. Highest total score wins (priority breaks near-ties: allergy/insult 9, complaint, order status,
   special hours, loyalty info, language switch 8…).
2. **Social yield:** if a conversational intent wins (greeting, thanks, goodbye, confirmation,
   negation, positive feedback, smalltalk) but a request intent scores at least 75% of it *and*
   passes the threshold on its own, the request is answered. If the message also greeted, the
   reply is prefixed with a short greeting (`مرحبا، وين المحل؟` → `أهلين 👋 📍 عنواننا…`).
3. `unknown`, `confirmation` or `language_switch` + a mentioned product → product search
   (`تمام، بدي لاتيه`, `قهوة عربي`).
4. Follow-ups: the last products shown are kept in the session only. A short message with
   `هاد/هيدا/this/it` or `و/and` + a size word (`وهاد قديش؟`, `والكبير؟`, `and the large one?`)
   reuses them.

### Entities and routing

- Active products in active categories, their aliases, active categories and their aliases.
- Misspelled words are corrected to the nearest known name/alias word, then the longest
  exact name wins (`آيسد لاتيه` beats `لاتيه`). Failing that, products sharing the most
  words of their **official** name are suggested (`نوتيلا` → all Nutella items).
- If a product/category is mentioned and the intent is unknown, greeting, menu,
  price, product search or product details, the bot answers with names + live prices
  (+ descriptions for product details).
- Category aliases include group words listed under every category they cover
  (`مشروبات سخنه`, `cold drinks`, `حلويات`, `فطور`…).
- **Known but unavailable** items (`config/bot.php` → `unavailable`, keyed by category slug):
  `ماتشا`, `قهوة تركي`, `cheesecake`… get "not available right now" + up to 3 active items from
  that category + the menu link. The bot never invents products.

### Intents

| Group | Intents | Reply |
|---|---|---|
| Menu & products | menu, price_inquiry, product_search, product_details, recommendation | live data (recommendation = 3 active, featured first) |
| Membership | loyalty_points, loyalty_info, offers_discounts, account_help | session user only / static text + links |
| Café info | business_hours (+ open now), special_hours, address_location, phone_contact, facilities, delivery_inquiry, payment_methods, about_cafe, reservation, catering_events, gift_cards_vouchers, jobs | `config/business.php`; missing → contact details |
| Staff | human_support, complaint, order_status, dietary_allergy, insult_or_profanity, feedback_suggestion | contact block: phone, WhatsApp link, hours, open/closed now |
| Conversation | greeting, thanks, goodbye, confirmation, negation_or_cancel, positive_feedback, smalltalk, bot_identity, language_switch | lang text |
| Fallback | unknown, out_of_scope, empty_or_gibberish | nudge + buttons |

`dietary_allergy` **always** answers with a disclaimer and the staff contact — it never states
ingredients or allergens, even when a product is named. Insults are never echoed back.

### Reply language

Arabic script or Arabizi → Arabic. Plain Latin text → English. "english please" / "رد بالعربي"
(`language_switch`, words in `config/bot.php` → `language_words`) fixes the language for the rest
of the session. Quick-reply buttons and emoji-only messages use the session/site locale.

## Security & privacy

- **Identity** = the logged-in session only. Phone numbers or names typed in the chat are
  ignored (`نقاط رقم 0933…` never reveals someone else's points). Only active members see points.
- Only active products/categories are ever listed; prices come from the database.
- Message max 500 chars, `action` limited to the known buttons, CSRF, 20 requests/min per IP.
- Widget escapes all server text before adding links/newlines (no HTML injection).
- `BOT_LOG_UNMATCHED=false` by default. When `true`, only the **normalized** text and an
  HMAC (app key) of the visitor id are stored in `bot_unmatched_logs` — useful to find new
  keywords. Purge it periodically.

## Configuration

`.env` (all optional):

```
BOT_THRESHOLD=0.3        # raise to be stricter, lower to answer more
BOT_CACHE_TTL=600        # seconds; admin edits clear the cache immediately
BOT_LOG_UNMATCHED=false
BUSINESS_HOURS=          # e.g. "يومياً 9 صباحاً – 12 ليلاً"
BUSINESS_ADDRESS=
BUSINESS_PHONE=
BUSINESS_WHATSAPP=       # digits, e.g. 963933123456 → https://wa.me/963933123456
BUSINESS_MAPS_URL=
BUSINESS_OPENS_AT=       # 24h, e.g. 09:00   (both needed for "open now / closed now")
BUSINESS_CLOSES_AT=      # e.g. 00:00 (earlier than opens_at = after midnight)
BUSINESS_TIMEZONE=Asia/Damascus
```

`config/business.php` also holds bilingual texts to fill in (each marked `TODO fill`): special
hours, delivery (available/area/fee), payment and offers notes, facilities (true/false each),
loyalty redeem text, about text, reservations, catering, gift cards, jobs. Empty fields make the
bot say the information isn't available and give the contact details (or an in-store visit).

## Data

- Tables: `bot_intents`, `bot_keywords`, `product_aliases`, `category_aliases`,
  `bot_stopwords`, `bot_unmatched_logs`. Existing tables are unchanged.
- Seed data lives in `database/seeders/data/bot/` (`intents.php`, `aliases.php`,
  `stopwords.php`). Products are referenced by their English catalog name, categories by slug.
- Question words (`قديش، أديش، كم، بكم، وين، شو، ليش، متى`) must never be stopwords.
- A normalized phrase may belong to one intent only (DB unique + test).
- Ambiguous single words (`بدي`, `help`, `وين`…) get a low weight so they only count with other evidence.

### Admin

Admins: **Dashboard → Menu → Bot knowledge** (`/admin/bot`). Add/delete keywords
(intent, phrase, weight 0.1–3, match type) and product aliases. Duplicates are rejected after
normalization. Every change refreshes the bot immediately.

## Deploy (Hostinger)

```bash
php artisan migrate --force
php artisan db:seed --class=BotKnowledgeSeeder --force   # safe to re-run, never truncates
php artisan bot:rebuild-cache
```

Then build assets locally (`npm run build`) and upload `public/build` as usual.
**Do not** run a plain `php artisan db:seed` in production.

## Tests

```bash
php artisan test tests/Unit/Bot tests/Feature/Bot
```

- `tests/Fixtures/bot/sentences.php` — 134 tuning sentences (accuracy ≥ 90%; the three
  fallback intents count as one outcome).
- `tests/Fixtures/bot/heldout_sentences.php` — 314 **held-out** sentences, 8+ per intent, written
  before tuning. `HeldOutTest` prints per-intent accuracy and the top-20 confusions and fails under
  92% accuracy or at ≥ 3% confident-wrong (wrong café intent with confidence ≥ 0.5).
- `tests/Fixtures/bot/should_not_match.php` — off-topic / gibberish that must fall back.

Held-out workflow: never paste held-out sentences into keywords. When one fails, add a
*general* phrase or fix a weight, re-run, and check the other sets did not regress. Real misses
belong in `sentences.php` (or a new held-out batch written before tuning).

## Extending

- New phrasing → add a keyword in the admin (or `intents.php` + re-seed). Keep generic single
  words ≤ 0.6; very specific words may go up to 1.5 to beat generic ones.
- New nickname for a product → add an alias; a new spelling of a café word → `synonyms`.
- New intent → add it to `intents.php` and a reply under the same key in `lang/{ar,en}/bot.php`
  (`:contact` and `:url` are filled in automatically); add a `Bot::respond()` branch only if it
  needs data. Add ≥ 8 held-out sentences first.
