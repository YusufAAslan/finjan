---
name: bilingual-ui
description: Add or change user-facing text, Blade views or styles in Finjan so that they work in both Arabic (right-to-left) and English. Use whenever a change shows text to customers, members or staff, adds or edits a view, adds a validation message, or touches layout and CSS.
---

# Bilingual UI (Arabic and English)

Finjan serves every page in `ar` (RTL) and `en`. The layout sets `<html lang dir>` from `app()->getLocale()`. `SetLocale` switches the language with `?lang=ar` or `?lang=en` and remembers it in the session.

## Where text goes

| Text | File | In code |
|---|---|---|
| Module strings (checkout, shop, refunds, reports, loyalty, push, staff…) | `lang/en/<module>.php` and `lang/ar/<module>.php`; add a new module file in both | `__('checkout.title')` |
| Shared labels, navigation, flash messages | `lang/en.json` and `lang/ar.json`, keyed by the English text or by a dotted key (`nav.*`, `hero.*`, `messages.*`…). A dotted key needs an entry in both files | `__('Save')`, `__('messages.created')` |
| Validation messages and field names | `lang/{en,ar}/validation.php` (`attributes`), or `attributes()` in the FormRequest | automatic |
| Catalog data (products, categories) | `name_en` / `name_ar` (and `description_*`) columns | `$product->name`: the accessor picks the column for the current locale |
| Order history | `order_items.product_name_en` / `product_name_ar` snapshots | keep both when you create order items |

Rules:
- No user-facing literals in Blade, controllers, services, JavaScript or flash messages. JavaScript gets its strings from `data-*` attributes rendered with `__()`.
- Use placeholders (`:count`, `:name`) instead of joining strings: word order differs between Arabic and English.
- Show money the way existing views do: `{{ number_format($amount) }} {{ __('SYP') }}`.

## RTL and layout

- Prefer logical CSS properties (`margin-inline-start`, `padding-inline-end`, `inset-inline-start`, `text-align: start`) so a rule works in both directions.
- When a rule must differ by direction, add an override under `html[dir="rtl"]` in `resources/scss/app.scss`, next to the existing ones.
- Mirror direction icons (arrows, chevrons) in RTL. Never mirror logos, photos or numbers.
- Use the existing `--fg-*` color, radius and shadow variables. Don't introduce new hard-coded colors.

## Check before you finish

1. Run the parity script; it must print `OK`:

   ```bash
   php .claude/skills/verify-change/scripts/lang-parity.php
   ```

2. Open each changed page with `?lang=ar` and `?lang=en`, at phone width and at desktop width. Look for:
   - text that is still in the wrong language;
   - icons that point the wrong way;
   - overflow at phone width;
   - controls on the wrong side.
3. For views with tests, assert the translated text for at least one locale, for example with `->assertSee(__('checkout.title'))`.
4. If the change touched SCSS or JavaScript, run `npm run build`.
