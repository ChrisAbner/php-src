--TEST--
IntlDurationFormatter: the longest durations are exact
--EXTENSIONS--
intl
--SKIPIF--
<?php
if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0');
if (PHP_INT_SIZE != 8) die('skip 64-bit only');
?>
--FILE--
<?php
use Time\Duration;

// The longest Time\Duration
$max = Duration::fromSeconds(9_223_372_035, 999_999_999);
foreach (IntlDurationFormatterUnit::cases() as $largest) {
    $f = new IntlDurationFormatter('en', IntlDurationFormatterStyle::Narrow, $largest);
    echo $largest->name, ': ', $f->format($max), "\n";
    echo $largest->name, ': ', $f->format($max->negate()), "\n";
}
?>
--EXPECT--
Week: 15,250w 1d 23h 47m 15.999999999s
Week: -15,250w 1d 23h 47m 15.999999999s
Day: 106,751d 23h 47m 15.999999999s
Day: -106,751d 23h 47m 15.999999999s
Hour: 2,562,047h 47m 15.999999999s
Hour: -2,562,047h 47m 15.999999999s
Minute: 153,722,867m 15.999999999s
Minute: -153,722,867m 15.999999999s
Second: 9,223,372,035.999999999s
Second: -9,223,372,035.999999999s
