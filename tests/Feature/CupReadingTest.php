<?php

namespace Tests\Feature;

use App\AI\CupReader;
use App\Enums\CupReadingStatus;
use App\Models\CupReading;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AuditTestCase;

class CupReadingTest extends AuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.hostinger_ai.key' => 'test-key',
            'services.hostinger_ai.model' => 'gpt-6-luna',
            'services.hostinger_ai.cup_credit_limit' => 50,
        ]);
        Http::preventStrayRequests();
    }

    private function fakeAnswer(array $answer = [], ?array $usage = ['prompt_tokens' => 1000, 'completion_tokens' => 500]): void
    {
        Http::fake(['router.hostinger.com/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode($answer + [
                'is_cup' => true,
                'shapes' => ['a bear in the middle'],
                'title_ar' => 'دب رايق',
                'title_en' => 'A chilled bear',
                'reading_ar' => 'في دب رايق بنص الفنجان.',
                'reading_en' => 'There is a chilled bear in the cup.',
                'item' => '',
            ])]]],
            'usage' => $usage,
        ])]);
    }

    private function send(?User $user, ?string $key = null, ?UploadedFile $photo = null): TestResponse
    {
        if ($user) {
            $this->actingAs($user);
        }

        return $this->postJson(route('cup-reading.store'), [
            'idempotency_key' => $key ?? (string) Str::uuid(),
            'photo' => $photo ?? UploadedFile::fake()->image('cup.jpg', 600, 600),
        ]);
    }

    private function spend(float $credits, ?User $user = null, array $attributes = []): CupReading
    {
        return CupReading::forceCreate($attributes + [
            'user_id' => ($user ?? $this->makeUser())->id,
            'idempotency_key' => (string) Str::uuid(),
            'status' => CupReadingStatus::NotACup,
            'credits' => $credits,
        ]);
    }

    // ── Access ───────────────────────────────────────────────────────────────

    public function test_guests_cannot_request_a_reading(): void
    {
        $this->fakeAnswer();

        $this->send(null)->assertUnauthorized();

        Http::assertNothingSent();
    }

    #[DataProvider('refusedUsers')]
    public function test_only_verified_members_can_request_a_reading(array $attributes): void
    {
        $this->fakeAnswer();

        $response = $this->send($this->makeUser($attributes));

        $this->assertFalse($response->isSuccessful());
        $this->assertDatabaseCount('cup_readings', 0);
        Http::assertNothingSent();
    }

    public static function refusedUsers(): array
    {
        return [
            'staff' => [['role' => 'staff']],
            'admin' => [['role' => 'admin']],
            'unverified member' => [['email_verified_at' => null]],
        ];
    }

    // ── Reading ──────────────────────────────────────────────────────────────

    public function test_a_member_gets_a_reading_with_its_real_cost(): void
    {
        $product = $this->makeProduct(25000, ['name_en' => 'Mint Tea', 'name_ar' => 'شاي بالنعناع']);
        $this->fakeAnswer(['item' => 'Mint Tea']);
        $member = $this->makeUser();

        $this->send($member)->assertOk();

        $reading = CupReading::sole();
        $this->assertSame(CupReadingStatus::Done, $reading->status);
        $this->assertSame($product->id, $reading->product_id);
        // 1000 tokens at 12 and 500 at 60 credits per million.
        $this->assertEqualsWithDelta(0.042, $reading->credits, 0.00001);
        $this->get(route('cup-reading.show', ['lang' => 'ar']))->assertOk()->assertSee('في دب رايق بنص الفنجان.')->assertSee('شاي بالنعناع');
        $this->get(route('cup-reading.show', ['lang' => 'en']))->assertOk()->assertSee('There is a chilled bear in the cup.');
    }

    public function test_the_photo_is_re_encoded_and_shrunk_before_it_leaves_the_server(): void
    {
        $this->fakeAnswer();

        $this->send($this->makeUser(), photo: UploadedFile::fake()->image('cup.png', 2000, 1000))->assertOk();

        Http::assertSent(function (Request $request): bool {
            $url = $request['messages'][1]['content'][0]['image_url']['url'];
            $jpeg = base64_decode(Str::after($url, 'data:image/jpeg;base64,'), true);
            [$width, $height, $type] = getimagesizefromstring($jpeg);

            return $request->hasHeader('Authorization', 'Bearer test-key')
                && [$width, $height, $type] === [1024, 512, IMAGETYPE_JPEG];
        });
    }

    public function test_an_item_that_is_not_on_the_menu_is_dropped(): void
    {
        $soldOut = $this->makeProduct(25000, ['name_en' => 'Gone Latte']);
        $soldOut->update(['stock_quantity' => 0]);
        $this->fakeAnswer(['item' => 'Gone Latte']);

        $this->send($this->makeUser())->assertOk();

        $this->assertNull(CupReading::sole()->product_id);
    }

    public function test_reading_text_is_escaped_on_the_page(): void
    {
        $this->fakeAnswer(['reading_en' => '<script>alert(1)</script>']);

        $this->send($this->makeUser())->assertOk();

        $this->get(route('cup-reading.show', ['lang' => 'en']))->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_an_answer_wrapped_in_other_text_is_still_read(): void
    {
        $answer = json_encode(['is_cup' => true, 'title_ar' => 'دب', 'title_en' => 'Bear', 'reading_ar' => 'دب', 'reading_en' => 'A bear', 'item' => '']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => "```json\n{$answer}\n```"]]]])]);

        $this->send($this->makeUser())->assertOk();

        $this->assertSame('A bear', CupReading::sole()->reading_en);
    }

    public function test_a_photo_without_a_cup_is_refused_but_its_cost_is_counted(): void
    {
        $this->fakeAnswer(['is_cup' => false, 'reading_en' => 'Where is the cup?']);

        $this->send($this->makeUser())->assertUnprocessable()->assertJsonPath('message', 'Where is the cup?');

        $this->assertSame(CupReadingStatus::NotACup, CupReading::sole()->status);
        $this->assertEqualsWithDelta(0.042, CupReading::sole()->credits, 0.00001);
    }

    // ── Repeats ──────────────────────────────────────────────────────────────

    public function test_repeating_a_request_with_the_same_key_calls_the_model_once(): void
    {
        $this->fakeAnswer(['is_cup' => false, 'reading_en' => 'Where is the cup?']);
        $member = $this->makeUser();
        $key = (string) Str::uuid();

        $this->send($member, $key)->assertUnprocessable();
        $this->send($member, $key)->assertUnprocessable()->assertJsonPath('message', 'Where is the cup?');

        Http::assertSentCount(1);
        $this->assertDatabaseCount('cup_readings', 1);
    }

    public function test_a_second_photo_on_the_same_day_returns_the_first_reading(): void
    {
        $this->fakeAnswer();
        $member = $this->makeUser();

        $this->send($member)->assertOk();
        $this->send($member)->assertOk();
        Http::assertSentCount(1);

        $this->travel(1)->days();
        $this->send($member)->assertOk();
        Http::assertSentCount(2);
    }

    public function test_a_second_request_waits_while_the_first_is_running(): void
    {
        $this->fakeAnswer();
        $member = $this->makeUser();
        $this->spend(0.2, $member, ['status' => CupReadingStatus::Pending]);

        $this->send($member)->assertConflict()->assertJsonPath('message', __('cup.in_progress'));

        Http::assertNothingSent();
    }

    public function test_the_same_key_from_two_members_gives_two_separate_readings(): void
    {
        $this->fakeAnswer();
        $key = (string) Str::uuid();

        $this->send($this->makeUser(), $key)->assertOk();
        $this->send($this->makeUser(), $key)->assertOk();

        $this->assertDatabaseCount('cup_readings', 2);
    }

    public function test_a_member_gets_three_paid_attempts_a_day(): void
    {
        $this->fakeAnswer();
        $member = $this->makeUser();
        foreach (range(1, CupReader::ATTEMPTS_PER_DAY) as $ignored) {
            $this->spend(0.05, $member);
        }

        $this->send($member)->assertConflict()->assertJsonPath('message', __('cup.no_attempts'));

        Http::assertNothingSent();
    }

    public function test_requests_are_rate_limited(): void
    {
        $this->fakeAnswer();
        $member = $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->send($member)->assertOk();
        }

        $this->send($member)->assertTooManyRequests();
    }

    public function test_cart_changes_do_not_use_up_the_reading_rate_limit(): void
    {
        $this->fakeAnswer();
        $product = $this->makeProduct();
        $member = $this->makeUser();
        $this->actingAs($member);
        for ($i = 0; $i < 6; $i++) {
            $this->postJson(route('cart.add'), ['product_id' => $product->id]);
        }

        $this->send($member)->assertOk();
    }

    public function test_a_reading_that_finishes_after_midnight_is_shown(): void
    {
        $this->travelTo(today()->setTime(23, 59, 55));
        $this->fakeAnswer();
        Http::fake(function () {
            $this->travel(10)->seconds();
        });
        $member = $this->makeUser();

        $this->send($member)->assertOk();

        $this->get(route('cup-reading.show', ['lang' => 'en']))->assertSee('There is a chilled bear in the cup.');
    }

    public function test_repeating_yesterdays_request_shows_the_reading_it_paid_for(): void
    {
        $this->travelTo(today()->setTime(23, 59, 50));
        $this->fakeAnswer();
        $member = $this->makeUser();
        $key = (string) Str::uuid();
        $this->send($member, $key)->assertOk();

        $this->travel(1)->minutes();
        $this->send($member, $key)->assertOk();

        Http::assertSentCount(1);
        $this->get(route('cup-reading.show', ['lang' => 'en']))->assertSee('There is a chilled bear in the cup.');
    }

    public function test_an_abandoned_request_fails_on_retry_instead_of_staying_in_progress(): void
    {
        $this->fakeAnswer();
        $member = $this->makeUser();
        $abandoned = $this->spend(0.2, $member, ['status' => CupReadingStatus::Pending]);
        $this->travel(3)->minutes();

        $this->send($member, $abandoned->idempotency_key)->assertServiceUnavailable();

        $this->assertSame(CupReadingStatus::Failed, $abandoned->fresh()->status);
        $this->assertEqualsWithDelta(0.2, $abandoned->fresh()->credits, 0.00001);
        $this->send($member)->assertOk();
    }

    public function test_a_request_running_across_midnight_blocks_a_second_paid_one(): void
    {
        $this->travelTo(today()->setTime(23, 59, 55));
        $this->fakeAnswer();
        $member = $this->makeUser();
        $this->spend(0.2, $member, ['status' => CupReadingStatus::Pending]);

        $this->travel(10)->seconds();
        $this->send($member)->assertConflict()->assertJsonPath('message', __('cup.in_progress'));

        Http::assertNothingSent();
    }

    public function test_a_request_that_finishes_during_the_check_does_not_start_a_second_paid_one(): void
    {
        $this->fakeAnswer();
        $member = $this->makeUser();
        $first = $this->spend(0.2, $member, ['status' => CupReadingStatus::Pending]);
        $finished = false;
        DB::listen(function ($query) use ($first, &$finished): void {
            if (! $finished && str_contains($query->sql, 'cup_readings')) {
                $finished = true;
                $first->update(['status' => CupReadingStatus::Done]);
            }
        });

        $this->send($member)->assertOk();

        $this->assertTrue($finished);
        Http::assertNothingSent();
    }

    public function test_the_latest_reading_stays_visible_above_todays_form_until_a_new_one_replaces_it(): void
    {
        $this->travelTo(today()->setTime(23, 59, 50));
        $this->fakeAnswer();
        $member = $this->makeUser();
        $this->send($member)->assertOk();
        $this->travel(1)->minutes();

        $this->get(route('cup-reading.show', ['lang' => 'en']))->assertSee('There is a chilled bear in the cup.');
        $this->get(route('cup-reading.show', ['lang' => 'ar']))
            ->assertSee('في دب رايق بنص الفنجان.')
            ->assertSee('id="cup-form"', false);

        $this->send($member)->assertOk();
        $this->assertSame(2, CupReading::count());
        $this->get(route('cup-reading.show'))
            ->assertSee(__('cup.today'))
            ->assertDontSee('id="cup-form"', false);
    }

    public function test_retrying_an_old_key_does_not_replace_todays_reading(): void
    {
        $member = $this->makeUser();
        $done = ['status' => CupReadingStatus::Done, 'title_en' => 'T', 'title_ar' => 'T', 'reading_ar' => 'R'];
        $old = $this->spend(0.04, $member, $done + ['reading_en' => 'Old bear', 'created_at' => now()->subDay(), 'updated_at' => now()->subDay()]);
        $this->spend(0.04, $member, $done + ['reading_en' => 'New bird']);

        $this->send($member, $old->idempotency_key)->assertOk();

        $this->get(route('cup-reading.show', ['lang' => 'en']))->assertSee('New bird')->assertDontSee('Old bear');
    }

    public function test_retrying_yesterdays_key_leaves_todays_reading_available(): void
    {
        $this->fakeAnswer();
        $member = $this->makeUser();
        $key = (string) Str::uuid();
        $this->send($member, $key)->assertOk();

        $this->travel(1)->days();
        $this->send($member, $key)->assertOk();
        Http::assertSentCount(1);

        $this->send($member)->assertOk();
        Http::assertSentCount(2);
    }

    public function test_yesterdays_abandoned_request_does_not_use_one_of_todays_attempts(): void
    {
        $this->fakeAnswer();
        $member = $this->makeUser();
        $abandoned = $this->spend(0.2, $member, ['status' => CupReadingStatus::Pending]);
        $this->travel(1)->days();
        $this->spend(0.05, $member);
        $this->spend(0.05, $member);

        $this->send($member, $abandoned->idempotency_key)->assertServiceUnavailable();

        $this->send($member)->assertOk();
    }

    public function test_a_photo_without_a_cup_needs_no_title(): void
    {
        $this->fakeAnswer(['is_cup' => false, 'title_ar' => '', 'title_en' => '', 'reading_en' => 'Where is the cup?']);

        $this->send($this->makeUser())->assertUnprocessable()->assertJsonPath('message', 'Where is the cup?');

        $this->assertEqualsWithDelta(0.042, CupReading::sole()->credits, 0.00001);
    }

    public function test_deleting_the_suggested_product_during_the_call_keeps_the_reading(): void
    {
        $product = $this->makeProduct(25000, ['name_en' => 'Mint Tea']);
        $this->fakeAnswer(['item' => 'Mint Tea']);
        Http::fake(function () use ($product) {
            $product->delete();
        });

        $this->send($this->makeUser())->assertOk();

        $this->assertSame(CupReadingStatus::Done, CupReading::sole()->status);
        $this->assertNull(CupReading::sole()->product_id);
    }

    // ── Credit limit ─────────────────────────────────────────────────────────

    public function test_it_stops_before_total_spending_can_pass_the_credit_limit(): void
    {
        $this->fakeAnswer();
        $this->spend(49.9, attributes: ['created_at' => now()->subYear()]);

        $this->send($this->makeUser())->assertServiceUnavailable()->assertJsonPath('message', __('cup.resting'));

        Http::assertNothingSent();
        $this->get(route('cup-reading.show'))->assertOk()->assertSee(__('cup.resting'))->assertDontSee('id="cup-form"', false);
    }

    public function test_it_still_reads_while_a_full_request_fits_in_the_limit(): void
    {
        $this->fakeAnswer();
        $this->spend(49.5);

        $this->send($this->makeUser())->assertOk();
    }

    public function test_spending_still_counts_after_the_member_is_deleted(): void
    {
        $member = $this->makeUser();
        $this->spend(49.9, $member);

        $member->delete();

        $this->assertTrue(app(CupReader::class)->isResting());
    }

    public function test_clearing_the_cache_does_not_reset_spending(): void
    {
        $this->spend(49.9);

        Cache::flush();

        $this->assertTrue(app(CupReader::class)->isResting());
    }

    public function test_a_refused_request_costs_nothing_and_can_be_retried(): void
    {
        Http::fakeSequence()->push(['error' => 'rejected test-key'], 402)->push(['error' => 'x'], 402);
        $member = $this->makeUser();

        $response = $this->send($member)->assertServiceUnavailable()->assertJsonPath('message', __('cup.unavailable'));

        $this->assertStringNotContainsString('test-key', $response->getContent());
        $this->assertSame(CupReadingStatus::Failed, CupReading::sole()->status);
        $this->assertEquals(0, CupReading::sole()->credits);
        $this->send($member)->assertServiceUnavailable();
        Http::assertSentCount(2);
    }

    #[DataProvider('uncertainFailures')]
    public function test_a_failure_that_may_have_been_charged_keeps_the_reserved_credits(string $kind): void
    {
        Http::fake(fn () => match ($kind) {
            'server error' => Http::response([], 500),
            'timeout' => Http::failedConnection(),
            'bad answer' => Http::response(['choices' => [['message' => ['content' => 'not json']]]]),
        });

        $this->send($this->makeUser())->assertServiceUnavailable();

        $this->assertSame(CupReadingStatus::Failed, CupReading::sole()->status);
        $this->assertGreaterThan(0.1, CupReading::sole()->credits);
    }

    public static function uncertainFailures(): array
    {
        return [['server error'], ['timeout'], ['bad answer']];
    }

    public function test_missing_token_usage_keeps_the_reserved_credits(): void
    {
        $this->fakeAnswer(usage: null);

        $this->send($this->makeUser())->assertOk();

        $this->assertGreaterThan(0.1, CupReading::sole()->credits);
    }

    // ── Validation ───────────────────────────────────────────────────────────

    #[DataProvider('badPhotos')]
    public function test_bad_uploads_are_rejected_before_any_cost(callable $photo): void
    {
        $this->fakeAnswer();

        $this->send($this->makeUser(), photo: $photo())->assertUnprocessable()->assertJsonValidationErrors('photo');

        Http::assertNothingSent();
        $this->assertDatabaseCount('cup_readings', 0);
    }

    public static function badPhotos(): array
    {
        return [
            'script named as an image' => [fn () => UploadedFile::fake()->createWithContent('cup.jpg', '<?php echo 1;')],
            'pdf' => [fn () => UploadedFile::fake()->create('cup.pdf', 10, 'application/pdf')],
            'too many pixels' => [fn () => UploadedFile::fake()->image('cup.png', 2100, 10)],
            'too heavy' => [fn () => UploadedFile::fake()->image('cup.jpg', 100, 100)->size(5000)],
        ];
    }

    public function test_the_idempotency_key_must_be_a_uuid(): void
    {
        $this->send($this->makeUser(), 'abc')->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
    }

    // ── Pages ────────────────────────────────────────────────────────────────

    public function test_guests_see_the_page_with_an_invitation_to_join(): void
    {
        $this->get(route('cup-reading.show'))->assertOk()
            ->assertSee(__('cup.title'))
            ->assertSee(__('cup.fun_only'))
            ->assertSee(__('cup.join'))
            ->assertDontSee('id="cup-form"', false);
    }

    public function test_a_member_sees_the_upload_form(): void
    {
        $this->actingAs($this->makeUser())->get(route('cup-reading.show'))->assertOk()->assertSee('id="cup-form"', false);
    }

    public function test_everything_is_off_without_a_key(): void
    {
        config(['services.hostinger_ai.key' => '']);

        $this->get(route('cup-reading.show'))->assertNotFound();
        $this->send($this->makeUser())->assertNotFound();
        $this->get(route('home'))->assertOk()->assertDontSee(route('cup-reading.show'));
    }

    public function test_the_form_tells_a_member_whose_session_ended_to_refresh_in_both_languages(): void
    {
        $this->actingAs($this->makeUser());

        foreach (['ar' => 'تحديث صغير ومنكمّل', 'en' => 'Refresh it'] as $locale => $text) {
            $this->get(route('cup-reading.show', ['lang' => $locale]))
                ->assertSeeInOrder(['data-expired="', $text, 'data-error="'], false);
        }
    }

    public function test_the_home_page_links_to_the_feature_when_it_is_on(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(route('cup-reading.show'));
    }
}
