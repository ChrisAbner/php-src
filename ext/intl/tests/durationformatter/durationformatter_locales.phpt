--TEST--
IntlDurationFormatter: other locales
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
use Time\Duration;

$d = Duration::fromSeconds(7503);
foreach (['es', 'ja', 'fi', 'en@numbers=arab'] as $locale) {
    foreach (IntlDurationFormatterStyle::cases() as $style) {
        // The narrow Spanish units lost their spaces after ICU 67 ("2 h 5 min 3 s", then "2h 5min 3s").
        if ($locale === 'es' && $style === IntlDurationFormatterStyle::Narrow) {
            continue;
        }
        $f = new IntlDurationFormatter($locale, $style);
        echo $locale, ' ', $style->name, ': ', $f->format($d), "\n";
    }
}
?>
--EXPECT--
es Long: 2 horas, 5 minutos y 3 segundos
es Short: 2 h, 5 min, 3 s
es Digital: 2:05:03
ja Long: 2 時間 5 分 3 秒
ja Short: 2 時間 5 分 3 秒
ja Narrow: 2h5m3s
ja Digital: 2:05:03
fi Long: 2 tuntia, 5 minuuttia ja 3 sekuntia
fi Short: 2 t, 5 min, 3 s
fi Narrow: 2t 5min 3s
fi Digital: 2.05.03
en@numbers=arab Long: ٢ hours, ٥ minutes, ٣ seconds
en@numbers=arab Short: ٢ hr, ٥ min, ٣ sec
en@numbers=arab Narrow: ٢h ٥m ٣s
en@numbers=arab Digital: ٢:٠٥:٠٣
