--TEST--
IntlDurationFormatter: the locale is canonicalized, as in IntlNumberFormatter
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
use Time\Duration;

// A keyword without a value is not the root locale, which has no plural forms.
foreach (['en', 'en@numbers', 'en@;;;'] as $locale) {
    $f = new IntlDurationFormatter($locale, IntlDurationFormatterStyle::Long, IntlDurationFormatterUnit::Day);
    $d = new IntlDurationFormatter($locale, IntlDurationFormatterStyle::Digital);
    echo $locale, ': ', $f->format(Duration::fromHours(24)), ' | ', $d->format(Duration::fromSeconds(7503)), "\n";
}
?>
--EXPECT--
en: 1 day | 2:05:03
en@numbers: 1 day | 2:05:03
en@;;;: 1 day | 2:05:03
