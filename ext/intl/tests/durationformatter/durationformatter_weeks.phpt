--TEST--
IntlDurationFormatter: weeks
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
use Time\Duration;

$d = Duration::fromSeconds(16 * 86400 + 3 * 3600 + 4 * 60);
foreach (IntlDurationFormatterStyle::cases() as $style) {
    $f = new IntlDurationFormatter('en', $style, IntlDurationFormatterUnit::Week, IntlDurationFormatterUnit::Minute);
    echo $style->name, ': ', $f->format($d), "\n";
}

echo "\nA week is always 7 days:\n";
$week = Duration::fromSeconds(7 * 86400);
echo (new IntlDurationFormatter('en', IntlDurationFormatterStyle::Long, IntlDurationFormatterUnit::Week))->format($week), "\n";
echo (new IntlDurationFormatter('en', IntlDurationFormatterStyle::Long, IntlDurationFormatterUnit::Day))->format($week), "\n";
echo (new IntlDurationFormatter('en', IntlDurationFormatterStyle::Digital, IntlDurationFormatterUnit::Week))->format($week), "\n";
echo (new IntlDurationFormatter('en', IntlDurationFormatterStyle::Digital, IntlDurationFormatterUnit::Week))->format($week->negate()), "\n";
?>
--EXPECT--
Long: 2 weeks, 2 days, 3 hours, 4 minutes
Short: 2 wks, 2 days, 3 hr, 4 min
Narrow: 2w 2d 3h 4m
Digital: 2 wks, 2 days, 3:04

A week is always 7 days:
1 week
7 days
1 wk, 0:00:00
-1 wk, 0:00:00
