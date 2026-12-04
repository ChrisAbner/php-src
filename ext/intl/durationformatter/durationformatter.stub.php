<?php

/**
 * @generate-class-entries
 * @generate-c-enums
 */

enum IntlDurationFormatterStyle
{
    case Long;
    case Short;
    case Narrow;
    case Digital;
}

enum IntlDurationFormatterUnit
{
    case Week;
    case Day;
    case Hour;
    case Minute;
    case Second;
}

/**
 * @not-serializable
 * @strict-properties
 */
final class IntlDurationFormatter
{
    public function __construct(
        ?string $locale = null,
        IntlDurationFormatterStyle $style = IntlDurationFormatterStyle::Short,
        IntlDurationFormatterUnit $largestUnit = IntlDurationFormatterUnit::Hour,
        IntlDurationFormatterUnit $smallestUnit = IntlDurationFormatterUnit::Second,
        ?int $fractionalDigits = null,
        ?int $maximumUnits = null,
    ) {}

    public function format(Time\Duration $duration): string|false {}

    public function getErrorCode(): int {}

    public function getErrorMessage(): string {}
}
