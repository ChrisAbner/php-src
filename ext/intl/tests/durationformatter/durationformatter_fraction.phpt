--TEST--
IntlDurationFormatter: fractional digits are truncated, never rounded
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
use Time\Duration;

$durations = [
    Duration::fromSeconds(59, 999_999_999),
    Duration::fromMilliseconds(1500),
    Duration::fromNanoseconds(1),
    Duration::fromSeconds(5),
];

foreach ([null, 0, 3, 9] as $digits) {
    foreach ([IntlDurationFormatterStyle::Short, IntlDurationFormatterStyle::Digital] as $style) {
        $f = new IntlDurationFormatter('en', $style, fractionalDigits: $digits);
        printf("%s %s: %s\n", var_export($digits, true), $style->name, implode(' | ', array_map($f->format(...), $durations)));
    }
}
?>
--EXPECT--
NULL Short: 59.999999999 sec | 1.5 sec | 0.000000001 sec | 5 sec
NULL Digital: 0:00:59.999999999 | 0:00:01.5 | 0:00:00.000000001 | 0:00:05
0 Short: 59 sec | 1 sec | 0 sec | 5 sec
0 Digital: 0:00:59 | 0:00:01 | 0:00:00 | 0:00:05
3 Short: 59.999 sec | 1.500 sec | 0.000 sec | 5.000 sec
3 Digital: 0:00:59.999 | 0:00:01.500 | 0:00:00.000 | 0:00:05.000
9 Short: 59.999999999 sec | 1.500000000 sec | 0.000000001 sec | 5.000000000 sec
9 Digital: 0:00:59.999999999 | 0:00:01.500000000 | 0:00:00.000000001 | 0:00:05.000000000
