<?php

namespace App\Reports;

use Carbon\CarbonImmutable;

final readonly class ReportPeriod
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $endExclusive,
    ) {}

    public static function fromDates(string $startDate, string $endDate): self
    {
        $timezone = config('app.timezone');
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $startDate, $timezone);
        $endExclusive = CarbonImmutable::createFromFormat('!Y-m-d', $endDate, $timezone)->addDay();

        return new self($start->utc(), $endExclusive->utc());
    }

    public function startDate(): string
    {
        return $this->start->setTimezone(config('app.timezone'))->toDateString();
    }

    public function endDate(): string
    {
        return $this->endExclusive->subDay()->setTimezone(config('app.timezone'))->toDateString();
    }

    public function days(): int
    {
        return $this->start->diffInDays($this->endExclusive);
    }
}
