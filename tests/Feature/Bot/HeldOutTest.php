<?php

namespace Tests\Feature\Bot;

use App\Bot\Bot;
use Database\Seeders\BotKnowledgeSeeder;
use Database\Seeders\MenuCatalogSeeder;
use Database\Seeders\RewardSeeder;
use Tests\AuditTestCase;

/**
 * Honest evaluation on sentences the keywords were never tuned on.
 * "Confident wrong" = a wrong café intent with confidence ≥ 0.5 (the user gets a misleading answer).
 */
class HeldOutTest extends AuditTestCase
{
    public const FALLBACK = ['unknown', 'out_of_scope', 'empty_or_gibberish'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MenuCatalogSeeder::class, RewardSeeder::class, BotKnowledgeSeeder::class]);
    }

    public function test_heldout_accuracy_and_confident_wrong_rate(): void
    {
        $sentences = require base_path('tests/Fixtures/bot/heldout_sentences.php');
        $perIntent = [];
        $confusions = [];
        $confidentWrong = 0;

        foreach ($sentences as [$text, $expected]) {
            $match = app(Bot::class)->understand($text);
            $ok = $match->intent === $expected;
            $perIntent[$expected][$ok ? 'ok' : 'fail'][] = $text;

            if (! $ok) {
                $confusions["$expected → {$match->intent}"][] = $text;
                if ($match->confidence >= 0.5 && ! in_array($match->intent, self::FALLBACK, true)) {
                    $confidentWrong++;
                }
            }
        }

        $correct = array_sum(array_map(fn ($r) => count($r['ok'] ?? []), $perIntent));
        $accuracy = $correct / count($sentences);
        $wrongRate = $confidentWrong / count($sentences);

        ksort($perIntent);
        uasort($confusions, fn ($a, $b) => count($b) <=> count($a));
        $report = sprintf("\nHeld-out accuracy: %.1f%% (%d/%d) — confident-wrong: %.1f%% (%d)\n", $accuracy * 100, $correct, count($sentences), $wrongRate * 100, $confidentWrong);
        foreach ($perIntent as $intent => $r) {
            $report .= sprintf("  %-22s %d/%d\n", $intent, count($r['ok'] ?? []), count($r['ok'] ?? []) + count($r['fail'] ?? []));
        }
        $report .= "Top confusions:\n";
        foreach (array_slice($confusions, 0, 20, true) as $pair => $texts) {
            $report .= sprintf("  %-45s %d  e.g. %s\n", $pair, count($texts), $texts[0]);
        }
        fwrite(STDERR, $report);

        $this->assertGreaterThanOrEqual(300, count($sentences));
        $this->assertGreaterThanOrEqual(0.92, $accuracy);
        $this->assertLessThan(0.03, $wrongRate);
    }

    public function test_off_topic_and_gibberish_fall_back(): void
    {
        $leaks = [];
        foreach (require base_path('tests/Fixtures/bot/should_not_match.php') as $text) {
            $match = app(Bot::class)->understand($text);
            if (! in_array($match->intent, self::FALLBACK, true)) {
                $leaks[] = sprintf('%s → %s (%.2f)', $text, $match->intent, $match->confidence);
            }
        }

        fwrite(STDERR, "\nShould-not-match leaks: ".count($leaks)."\n".implode("\n", $leaks)."\n");
        $this->assertSame([], $leaks);
    }
}
