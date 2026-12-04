--TEST--
IntlDurationFormatter: styles in English
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
use Time\Duration;

$durations = [
    Duration::fromSeconds(7503),
    Duration::fromSeconds(303),
    Duration::fromHours(1),
    Duration::fromSeconds(1),
    Duration::fromHours(26),
    Duration::fromMilliseconds(7503250),
];

foreach (IntlDurationFormatterStyle::cases() as $style) {
    $f = new IntlDurationFormatter('en', $style);
    echo $style->name, ': ', implode(' | ', array_map($f->format(...), $durations)), "\n";
}
?>
--EXPECT--
Long: 2 hours, 5 minutes, 3 seconds | 5 minutes, 3 seconds | 1 hour | 1 second | 26 hours | 2 hours, 5 minutes, 3.25 seconds
Short: 2 hr, 5 min, 3 sec | 5 min, 3 sec | 1 hr | 1 sec | 26 hr | 2 hr, 5 min, 3.25 sec
Narrow: 2h 5m 3s | 5m 3s | 1h | 1s | 26h | 2h 5m 3.25s
Digital: 2:05:03 | 0:05:03 | 1:00:00 | 0:00:01 | 26:00:00 | 2:05:03.25
