<?php

namespace App\Bot;

use App\Bot\NLP\EntityExtractor;
use App\Bot\NLP\IntentMatch;
use App\Bot\NLP\IntentMatcher;
use App\Bot\NLP\Normalizer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Website chat: quick-reply actions → or message → intent + entities → Tools → localized reply. */
class Bot
{
    /** Quick-reply buttons map straight to an intent, skipping text matching. */
    public const ACTIONS = ['welcome' => 'greeting', 'menu' => 'menu', 'points' => 'loyalty_points', 'contact' => 'human_support'];

    /** Intents where a mentioned product or category should be answered with prices. */
    private const PRODUCT_INTENTS = ['unknown', 'greeting', 'menu', 'price_inquiry', 'product_search', 'product_details'];

    /** Config text (business.<key>.<lang>) when filled in, otherwise the default reply + contact. */
    private const CONFIG_TEXT = [
        'reservation' => 'reservations', 'catering_events' => 'catering', 'gift_cards_vouchers' => 'gift_cards',
        'jobs' => 'jobs', 'about_cafe' => 'about', 'special_hours' => 'hours.special',
    ];

    private const FALLBACK = ['unknown', 'out_of_scope', 'empty_or_gibberish'];

    /** "وهاد قديش؟", "والكبير؟", "and the large one?" → refers to the last products shown. */
    private const FOLLOW_UP = '/(^| )و?(هاد|هادا|هيدا|هاي|هادي|هدا|this|that|it)( |$)|^(و|and (the )?)(ال)?(كبير|صغير|وسط|large|small|medium|big)/u';

    public function __construct(
        private IntentMatcher $matcher,
        private EntityExtractor $extractor,
        private Tools $tools,
    ) {}

    public function understand(string $text): IntentMatch
    {
        $match = $this->matcher->match($text)->withEntities($this->extractor->extract($text));

        // "ok, a latte" / "قهوة عربي": a confirmation or language word next to a product is a product request.
        return in_array($match->intent, ['unknown', 'confirmation', 'language_switch'], true) && $match->hasEntities()
            ? $match->withIntent('product_search') : $match;
    }

    /** @return array{text: string, buttons: list<array{id: string, label: string}>} */
    public function reply(?User $user, string $message, ?string $action = null, string $visitor = ''): array
    {
        $message = mb_substr(trim($message), 0, 500);

        if ($action !== null || $message === '') {
            return $this->respond(self::ACTIONS[$action] ?? 'greeting', new IntentMatch('', 1.0), $user, session('bot.lang', app()->getLocale()));
        }

        $match = $this->followUp($message, $this->understand($message));
        if ($match->intent === 'unknown') {
            $this->logUnmatched($message, $visitor);
        }

        $lang = $match->intent === 'language_switch' ? $this->switchLanguage($message, $match) : session('bot.lang', $this->language($message, $match));
        $reply = $this->respond($match->intent, $match, $user, $lang);

        if ($match->greeted && ! in_array($match->intent, self::FALLBACK, true)) {
            $reply['text'] = trans('bot.greeting_prefix', [], $lang).' '.$reply['text'];
        }

        return $reply;
    }

    private function respond(string $intent, IntentMatch $match, ?User $user, string $lang): array
    {
        $t = fn (string $key, array $replace = []) => trans("bot.$key", $replace, $lang);
        $menuUrl = route('menu', ['lang' => $lang]);
        $entities = $match->entities;

        if ($entities['products'] === [] && $entities['unavailable'] !== [] && in_array($intent, [...self::PRODUCT_INTENTS, 'recommendation'], true)) {
            $items = $this->tools->searchProducts([], $entities['unavailable'], $lang, 3);

            return $this->text($t($items === [] ? 'unavailable_plain' : 'unavailable', ['items' => $this->priceList($items), 'url' => $menuUrl]));
        }

        if ($match->hasEntities() && in_array($intent, self::PRODUCT_INTENTS, true)) {
            $items = $this->tools->searchProducts($entities['products'], $entities['categories'], $lang);
            if ($items !== []) {
                if ($entities['products'] !== []) {
                    session(['bot.products' => array_column($items, 'id')]);
                }

                return $this->text($t('products', [
                    'items' => $intent === 'product_details' || ($intent === 'menu' && $entities['products'] !== [])
                        ? $this->bullets(array_map(fn ($i) => trim("{$i['name']} — {$i['price']}\n  {$i['description']}"), $items))
                        : $this->priceList($items),
                    'url' => $menuUrl,
                ]));
            }
        }

        $contact = $this->contact($t);
        $note = fn (string $key) => config("business.$key.$lang");

        return match ($intent) {
            'greeting' => $this->text($t('welcome'), $lang),
            'menu' => $this->text($t('menu', ['categories' => $this->bullets(($menu = $this->tools->getMenu($lang))['categories']), 'url' => $menu['url']])),
            'price_inquiry', 'product_search', 'product_details' => $this->text($t($match->hasEntities() ? 'not_found' : 'ask_product', ['url' => $menuUrl])),
            'recommendation' => $this->text($t('recommendation', ['items' => $this->priceList($this->tools->recommendProducts($entities['categories'], $lang)), 'url' => $menuUrl])),
            'loyalty_points' => $this->text(($points = $this->tools->getLoyaltyPoints($user))['found']
                ? $t('points', ['name' => $points['name'], 'points' => number_format($points['points'])])
                : $t('points_login', ['url' => route('login', ['lang' => $lang])])),
            'loyalty_info' => $this->text(trim($t('loyalty_info', ['points' => config('business.loyalty_points_per_product'), 'url' => route('membership', ['lang' => $lang])])."\n".$note('loyalty_redeem'))),
            'account_help' => $this->text($t('account_help', [
                'login' => route('login', ['lang' => $lang]), 'register' => route('register', ['lang' => $lang]),
                'reset' => route('password.request', ['lang' => $lang]), 'contact' => $contact,
            ])),
            'business_hours' => $this->text(($hours = config('business.contact.opening_hours'))
                ? trim($t('hours', ['hours' => $hours])."\n".$this->openStatus($t))
                : $t('info_missing', ['contact' => $contact])),
            'address_location' => $this->text(($address = array_filter([config('business.contact.address'), config('business.contact.maps_url')]))
                ? $t('address', ['address' => implode("\n", $address)])
                : $t('info_missing', ['contact' => $contact])),
            'phone_contact' => $this->text(config('business.contact.phone') || config('business.contact.whatsapp') ? $contact : $t('info_missing', ['contact' => $contact])),
            'delivery_inquiry' => $this->text(match (config('business.delivery.available')) {
                true => trim($t('delivery_yes')."\n".implode("\n", array_filter([$note('delivery.area'), $note('delivery.fee')]))."\n".$contact),
                false => $t('delivery_no', ['url' => $menuUrl]),
                default => $t('delivery', ['contact' => $contact]),
            }),
            'payment_methods' => $this->text(trim($t('payment', ['methods' => implode('، ', $this->tools->getPaymentMethods($lang))])."\n".$note('payment_note'))),
            'offers_discounts' => $this->text(trim((($rewards = $this->tools->getRewards($lang)) !== []
                ? $t('offers', ['items' => $this->bullets(array_map(fn ($r) => $t('reward_line', $r), $rewards)), 'url' => route('membership', ['lang' => $lang])])
                : $t('no_offers', ['contact' => $contact]))."\n".$note('offers_note'))),
            'facilities' => $this->text(($list = array_filter(config('business.facilities'), 'is_bool'))
                ? $t('facilities', ['items' => $this->bullets(array_map(fn ($key, $yes) => ($yes ? '✅ ' : '❌ ').$t("facility.$key"), array_keys($list), $list))])
                : $t('info_missing', ['contact' => $contact])),
            'order_how' => $this->text($t('order_how', ['url' => $menuUrl, 'contact' => $contact])),
            'language_switch' => $this->text($t('language_switched'), $lang),
            'unknown', 'out_of_scope', 'empty_or_gibberish' => $this->text($t($intent === 'unknown' ? 'not_understood' : $intent), $lang),
            default => $this->text(($text = isset(self::CONFIG_TEXT[$intent]) ? $note(self::CONFIG_TEXT[$intent]) : null)
                ? trim($text."\n".($intent === 'about_cafe' ? '' : $contact))
                : $t($intent, ['contact' => $contact, 'url' => $menuUrl])),
        };
    }

    /** A short reference to the last products shown ("وهاد قديش؟") reuses them; session only. */
    private function followUp(string $message, IntentMatch $match): IntentMatch
    {
        $last = session('bot.products', []);
        $normalized = Normalizer::normalize($message);

        if ($last === [] || $match->entities['products'] !== [] || substr_count($normalized, ' ') > 4
            || ! in_array($match->intent, ['unknown', 'price_inquiry', 'product_search', 'product_details'], true)
            || ! preg_match(self::FOLLOW_UP, $normalized)) {
            return $match;
        }

        $match = $match->withEntities(['products' => $last, 'categories' => [], 'unavailable' => []]);

        return $match->intent === 'unknown' ? $match->withIntent('price_inquiry') : $match;
    }

    /** Remembers the requested reply language for the session; with no language named, flips it. */
    private function switchLanguage(string $message, IntentMatch $match): string
    {
        $tokens = explode(' ', Normalizer::normalize($message));
        $lang = collect(config('bot.language_words'))
            ->search(fn ($words) => array_intersect($tokens, array_map(Normalizer::normalize(...), $words)) !== [])
            ?: (session('bot.lang', $this->language($message, $match)) === 'ar' ? 'en' : 'ar');
        session(['bot.lang' => $lang]);

        return $lang;
    }

    /** Phone, WhatsApp, hours and whether the team can answer right now. */
    private function contact(callable $t): string
    {
        $info = $this->tools->getBusinessInformation();
        $lines = array_filter([
            isset($info['phone']) ? $t('contact_phone', ['phone' => $info['phone']]) : null,
            isset($info['whatsapp']) ? $t('contact_whatsapp', ['url' => $info['whatsapp']]) : null,
            isset($info['opening_hours']) ? $t('contact_hours', ['hours' => $info['opening_hours']]) : null,
            isset($info['phone']) || isset($info['whatsapp']) ? $this->openStatus($t) : null,
        ]);

        return $lines === [] ? $t('contact_visit') : implode("\n", $lines);
    }

    private function openStatus(callable $t): string
    {
        return match ($this->tools->isOpen()) {
            true => $t('open_now'),
            false => $t('closed_now'),
            null => '',
        };
    }

    /** Arabic script or Arabizi → Arabic; plain Latin → English; otherwise the site locale. */
    private function language(string $message, IntentMatch $match): string
    {
        return match (true) {
            (bool) preg_match('/\p{Arabic}/u', $message), $match->arabizi => 'ar',
            (bool) preg_match('/[a-z]/i', $message) => 'en',
            default => app()->getLocale(),
        };
    }

    /** Passing a language adds the quick-reply buttons in that language. */
    private function text(string $body, ?string $buttonsLang = null): array
    {
        return [
            'text' => $body,
            'buttons' => $buttonsLang === null ? [] : collect(trans('bot.buttons', [], $buttonsLang))
                ->map(fn ($label, $id) => ['id' => $id, 'label' => $label])->values()->all(),
        ];
    }

    private function priceList(array $items): string
    {
        return $this->bullets(array_map(fn ($i) => "{$i['name']} — {$i['price']}", $items));
    }

    private function bullets(array $lines): string
    {
        return implode("\n", array_map(fn ($line) => "• $line", $lines));
    }

    private function logUnmatched(string $message, string $visitor): void
    {
        if (config('bot.log_unmatched') && $visitor !== '') {
            DB::table('bot_unmatched_logs')->insert([
                'text_normalized' => mb_substr(Normalizer::normalize($message), 0, 500),
                'sender_hash' => hash_hmac('sha256', $visitor, (string) config('app.key')),
                'created_at' => now(),
            ]);
        }
    }
}
