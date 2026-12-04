--TEST--
IntlDurationFormatter: a negative duration keeps its sign when the plural form has no number
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
use Time\Duration;

// Some plural forms have no number, as the Arabic and Hebrew duals ("two hours" in one
// word) and some singulars. A negative duration must never look like the positive one.
$durations = array_map(Duration::fromSeconds(...), [1, 2, 60, 120, 3600, 7200, 86400, 172800, 604800, 1209600]);
$same = [];
foreach (ResourceBundle::getLocales('') as $locale) {
    foreach (IntlDurationFormatterStyle::cases() as $style) {
        $f = new IntlDurationFormatter($locale, $style, IntlDurationFormatterUnit::Week);
        foreach ($durations as $duration) {
            if ($f->format($duration->negate()) === $f->format($duration)) {
                $same[] = "$locale $style->name " . $f->format($duration);
            }
        }
    }
}
var_dump($same);

// The minus sign of the locale goes before the text.
$minus = (new NumberFormatter('he', NumberFormatter::DECIMAL))->getSymbol(NumberFormatter::MINUS_SIGN_SYMBOL);
$f = new IntlDurationFormatter('he', IntlDurationFormatterStyle::Long);
var_dump($f->format(Duration::fromHours(2)->negate()) === $minus . $f->format(Duration::fromHours(2)));
?>
--EXPECT--
array(0) {
}
bool(true)
