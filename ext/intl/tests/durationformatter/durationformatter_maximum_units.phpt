--TEST--
IntlDurationFormatter: maximum number of units
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
use Time\Duration;

$d = Duration::fromSeconds(3 * 86400 + 4 * 3600 + 12 * 60 + 9, 500_000_000);
foreach (['null' => null, '1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5, 'PHP_INT_MAX' => PHP_INT_MAX, '2**32 + 1' => PHP_INT_SIZE === 8 ? 2**32 + 1 : PHP_INT_MAX] as $label => $max) {
    $f = new IntlDurationFormatter('en', IntlDurationFormatterStyle::Long, IntlDurationFormatterUnit::Day, maximumUnits: $max);
    echo $label, ': ', $f->format($d), "\n";
}

echo "\nThe units shown are adjacent, from the first one that is not zero, and the rest is truncated:\n";
$f = new IntlDurationFormatter('en', IntlDurationFormatterStyle::Short, IntlDurationFormatterUnit::Week, maximumUnits: 2);
foreach ([0, 9, 300, 3605, 3665, 7199, 90061, 694861] as $seconds) {
    echo $seconds, ': ', $f->format(Duration::fromSeconds($seconds)), "\n";
}
echo '0.5: ', $f->format(Duration::fromMilliseconds(500)), "\n";
echo '59.9: ', $f->format(Duration::fromMilliseconds(59_900)), "\n";
echo '-3665: ', $f->format(Duration::fromSeconds(3665)->negate()), "\n";
echo '-0.5: ', $f->format(Duration::fromMilliseconds(500)->negate()), "\n";
echo '1 day 1 ns: ', $f->format(Duration::fromSeconds(86400, 1)), "\n";
echo '3605.5: ', $f->format(Duration::fromMilliseconds(3605500)), "\n";
$three = new IntlDurationFormatter('en', IntlDurationFormatterStyle::Short, IntlDurationFormatterUnit::Day, maximumUnits: 3);
echo '1 day 5 min with 3 units: ', $three->format(Duration::fromSeconds(86400 + 300)), "\n";
foreach ([5, PHP_INT_MAX] as $max) {
    $more = new IntlDurationFormatter('en', IntlDurationFormatterStyle::Short, IntlDurationFormatterUnit::Week, maximumUnits: $max);
    echo '1 wk 3 hr with ', $max === PHP_INT_MAX ? 'PHP_INT_MAX' : $max, ' units: ', $more->format(Duration::fromSeconds(604800 + 3 * 3600)), "\n";
    echo 'every unit with ', $max === PHP_INT_MAX ? 'PHP_INT_MAX' : $max, ' units: ', $more->format(Duration::fromSeconds(604800 + 86400 + 3600 + 60 + 1)), "\n";
}
$all = new IntlDurationFormatter('en', IntlDurationFormatterStyle::Short, IntlDurationFormatterUnit::Week);
echo '1 day 1 ns without a limit: ', $all->format(Duration::fromSeconds(86400, 1)), "\n";

echo "\nWith a smallest unit:\n";
$f = new IntlDurationFormatter('en', IntlDurationFormatterStyle::Narrow, IntlDurationFormatterUnit::Day, IntlDurationFormatterUnit::Minute, maximumUnits: 2);
foreach ([59, 61, 3601, 86400 + 59, 86400 + 61] as $seconds) {
    echo $seconds, ': ', $f->format(Duration::fromSeconds($seconds)), "\n";
}
?>
--EXPECT--
null: 3 days, 4 hours, 12 minutes, 9.5 seconds
1: 3 days
2: 3 days, 4 hours
3: 3 days, 4 hours, 12 minutes
4: 3 days, 4 hours, 12 minutes, 9.5 seconds
5: 3 days, 4 hours, 12 minutes, 9.5 seconds
PHP_INT_MAX: 3 days, 4 hours, 12 minutes, 9.5 seconds
2**32 + 1: 3 days, 4 hours, 12 minutes, 9.5 seconds

The units shown are adjacent, from the first one that is not zero, and the rest is truncated:
0: 0 sec
9: 9 sec
300: 5 min
3605: 1 hr
3665: 1 hr, 1 min
7199: 1 hr, 59 min
90061: 1 day, 1 hr
694861: 1 wk, 1 day
0.5: 0.5 sec
59.9: 59.9 sec
-3665: -1 hr, 1 min
-0.5: -0.5 sec
1 day 1 ns: 1 day
3605.5: 1 hr
1 day 5 min with 3 units: 1 day
1 wk 3 hr with 5 units: 1 wk
every unit with 5 units: 1 wk, 1 day, 1 hr, 1 min, 1 sec
1 wk 3 hr with PHP_INT_MAX units: 1 wk
every unit with PHP_INT_MAX units: 1 wk, 1 day, 1 hr, 1 min, 1 sec
1 day 1 ns without a limit: 1 day, 0.000000001 sec

With a smallest unit:
59: 0m
61: 1m
3601: 1h
86459: 1d
86461: 1d
