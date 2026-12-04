--TEST--
IntlDurationFormatter: negative and zero durations
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
use Time\Duration;

$durations = [
    Duration::fromMinutes(125)->negate(),
    Duration::fromSeconds(30)->negate(),
    Duration::fromHours(26)->negate(),
    Duration::fromMilliseconds(500)->negate(),
    Duration::fromSeconds(0),
];

foreach (IntlDurationFormatterStyle::cases() as $style) {
    foreach ([null, 0] as $digits) {
        $f = new IntlDurationFormatter('en', $style, IntlDurationFormatterUnit::Day, fractionalDigits: $digits);
        printf("%s %s: %s\n", $style->name, var_export($digits, true), implode(' | ', array_map($f->format(...), $durations)));
    }
}

// Down to the minutes: what is below them is truncated, and so is the sign of what truncates to zero
foreach ([IntlDurationFormatterStyle::Long, IntlDurationFormatterStyle::Digital] as $style) {
    $f = new IntlDurationFormatter('en', $style, smallestUnit: IntlDurationFormatterUnit::Minute);
    printf("%s Minutes: %s\n", $style->name, implode(' | ', array_map($f->format(...), $durations)));
}
$f = new IntlDurationFormatter('en', IntlDurationFormatterStyle::Digital, IntlDurationFormatterUnit::Minute);
echo "Digital from minutes: ", $f->format(Duration::fromMinutes(125)->negate()), "\n";
?>
--EXPECT--
Long NULL: -2 hours, 5 minutes | -30 seconds | -1 day, 2 hours | -0.5 seconds | 0 seconds
Long 0: -2 hours, 5 minutes | -30 seconds | -1 day, 2 hours | 0 seconds | 0 seconds
Short NULL: -2 hr, 5 min | -30 sec | -1 day, 2 hr | -0.5 sec | 0 sec
Short 0: -2 hr, 5 min | -30 sec | -1 day, 2 hr | 0 sec | 0 sec
Narrow NULL: -2h 5m | -30s | -1d 2h | -0.5s | 0s
Narrow 0: -2h 5m | -30s | -1d 2h | 0s | 0s
Digital NULL: -2:05:00 | -0:00:30 | -1 day, 2:00:00 | -0:00:00.5 | 0:00:00
Digital 0: -2:05:00 | -0:00:30 | -1 day, 2:00:00 | 0:00:00 | 0:00:00
Long Minutes: -2 hours, 5 minutes | 0 minutes | -26 hours | 0 minutes | 0 minutes
Digital Minutes: -2:05 | 0:00 | -26:00 | 0:00 | 0:00
Digital from minutes: -125:00
