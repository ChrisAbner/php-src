--TEST--
IntlDurationFormatter: largest and smallest units
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
use Time\Duration;

$d = Duration::fromSeconds(2 * 86400 + 3 * 3600 + 4 * 60 + 5, 600_000_000);
$u = IntlDurationFormatterUnit::cases();

foreach (IntlDurationFormatterStyle::cases() as $style) {
    foreach ($u as $i => $largest) {
        foreach (array_slice($u, $i) as $smallest) {
            try {
                $f = new IntlDurationFormatter('en', $style, $largest, $smallest);
                $out = $f->format($d);
            } catch (ValueError $e) {
                $out = $e->getMessage();
            }
            printf("%s %s-%s: %s\n", $style->name, $largest->name, $smallest->name, $out);
        }
    }
}
?>
--EXPECT--
Long Week-Week: 0 weeks
Long Week-Day: 2 days
Long Week-Hour: 2 days, 3 hours
Long Week-Minute: 2 days, 3 hours, 4 minutes
Long Week-Second: 2 days, 3 hours, 4 minutes, 5.6 seconds
Long Day-Day: 2 days
Long Day-Hour: 2 days, 3 hours
Long Day-Minute: 2 days, 3 hours, 4 minutes
Long Day-Second: 2 days, 3 hours, 4 minutes, 5.6 seconds
Long Hour-Hour: 51 hours
Long Hour-Minute: 51 hours, 4 minutes
Long Hour-Second: 51 hours, 4 minutes, 5.6 seconds
Long Minute-Minute: 3,064 minutes
Long Minute-Second: 3,064 minutes, 5.6 seconds
Long Second-Second: 183,845.6 seconds
Short Week-Week: 0 wks
Short Week-Day: 2 days
Short Week-Hour: 2 days, 3 hr
Short Week-Minute: 2 days, 3 hr, 4 min
Short Week-Second: 2 days, 3 hr, 4 min, 5.6 sec
Short Day-Day: 2 days
Short Day-Hour: 2 days, 3 hr
Short Day-Minute: 2 days, 3 hr, 4 min
Short Day-Second: 2 days, 3 hr, 4 min, 5.6 sec
Short Hour-Hour: 51 hr
Short Hour-Minute: 51 hr, 4 min
Short Hour-Second: 51 hr, 4 min, 5.6 sec
Short Minute-Minute: 3,064 min
Short Minute-Second: 3,064 min, 5.6 sec
Short Second-Second: 183,845.6 sec
Narrow Week-Week: 0w
Narrow Week-Day: 2d
Narrow Week-Hour: 2d 3h
Narrow Week-Minute: 2d 3h 4m
Narrow Week-Second: 2d 3h 4m 5.6s
Narrow Day-Day: 2d
Narrow Day-Hour: 2d 3h
Narrow Day-Minute: 2d 3h 4m
Narrow Day-Second: 2d 3h 4m 5.6s
Narrow Hour-Hour: 51h
Narrow Hour-Minute: 51h 4m
Narrow Hour-Second: 51h 4m 5.6s
Narrow Minute-Minute: 3,064m
Narrow Minute-Second: 3,064m 5.6s
Narrow Second-Second: 183,845.6s
Digital Week-Week: IntlDurationFormatter::__construct(): Argument #4 ($smallestUnit) must be IntlDurationFormatterUnit::Minute or IntlDurationFormatterUnit::Second when argument #2 ($style) is IntlDurationFormatterStyle::Digital
Digital Week-Day: IntlDurationFormatter::__construct(): Argument #4 ($smallestUnit) must be IntlDurationFormatterUnit::Minute or IntlDurationFormatterUnit::Second when argument #2 ($style) is IntlDurationFormatterStyle::Digital
Digital Week-Hour: IntlDurationFormatter::__construct(): Argument #4 ($smallestUnit) must be IntlDurationFormatterUnit::Minute or IntlDurationFormatterUnit::Second when argument #2 ($style) is IntlDurationFormatterStyle::Digital
Digital Week-Minute: 2 days, 3:04
Digital Week-Second: 2 days, 3:04:05.6
Digital Day-Day: IntlDurationFormatter::__construct(): Argument #4 ($smallestUnit) must be IntlDurationFormatterUnit::Minute or IntlDurationFormatterUnit::Second when argument #2 ($style) is IntlDurationFormatterStyle::Digital
Digital Day-Hour: IntlDurationFormatter::__construct(): Argument #4 ($smallestUnit) must be IntlDurationFormatterUnit::Minute or IntlDurationFormatterUnit::Second when argument #2 ($style) is IntlDurationFormatterStyle::Digital
Digital Day-Minute: 2 days, 3:04
Digital Day-Second: 2 days, 3:04:05.6
Digital Hour-Hour: IntlDurationFormatter::__construct(): Argument #4 ($smallestUnit) must be IntlDurationFormatterUnit::Minute or IntlDurationFormatterUnit::Second when argument #2 ($style) is IntlDurationFormatterStyle::Digital
Digital Hour-Minute: 51:04
Digital Hour-Second: 51:04:05.6
Digital Minute-Minute: IntlDurationFormatter::__construct(): Argument #3 ($largestUnit) must be larger than argument #4 ($smallestUnit) when argument #2 ($style) is IntlDurationFormatterStyle::Digital
Digital Minute-Second: 3064:05.6
Digital Second-Second: IntlDurationFormatter::__construct(): Argument #3 ($largestUnit) must be larger than argument #4 ($smallestUnit) when argument #2 ($style) is IntlDurationFormatterStyle::Digital
