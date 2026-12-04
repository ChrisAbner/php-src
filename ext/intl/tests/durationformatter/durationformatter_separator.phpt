--TEST--
IntlDurationFormatter: time separator of the digital style
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
use Time\Duration;

// Taken from the "Hms" pattern only when the same single character separates
// the hours, the minutes and the seconds ("HH.mm.ss" in Danish and Finnish).
// Otherwise ":", as for "HH 'h' mm 'min' ss 's'" in Canadian French,
// "HH'h'mm ss 'seg'." in Occitan or "H.mm:ss" in Low German.
foreach (['en', 'da', 'fi', 'fr_CA', 'oc', 'nds'] as $locale) {
    $f = new IntlDurationFormatter($locale, IntlDurationFormatterStyle::Digital);
    echo $locale, ': ', $f->format(Duration::fromSeconds(7503)), "\n";
}

// The fraction uses the decimal separator of the locale
foreach (['en', 'da', 'fi'] as $locale) {
    $f = new IntlDurationFormatter($locale, IntlDurationFormatterStyle::Digital);
    echo $locale, ': ', $f->format(Duration::fromMilliseconds(7503250)), "\n";
}
?>
--EXPECT--
en: 2:05:03
da: 2.05.03
fi: 2.05.03
fr_CA: 2:05:03
oc: 2:05:03
nds: 2:05:03
en: 2:05:03.25
da: 2.05.03,25
fi: 2.05.03,25
