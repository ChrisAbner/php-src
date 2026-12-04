--TEST--
IntlDurationFormatter: invalid arguments and object handling
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
function test(callable $fn) {
    try {
        $fn();
        echo "no error\n";
    } catch (Throwable $e) {
        echo $e::class, ': ', $e->getMessage(), "\n";
    }
}

test(fn() => new IntlDurationFormatter('xx-invalid-locale-zz'));
test(fn() => new IntlDurationFormatter(str_repeat('a', INTL_MAX_LOCALE_LEN + 1)));
test(fn() => new IntlDurationFormatter('en', largestUnit: IntlDurationFormatterUnit::Second, smallestUnit: IntlDurationFormatterUnit::Hour));
test(fn() => new IntlDurationFormatter('en', fractionalDigits: -1));
test(fn() => new IntlDurationFormatter('en', fractionalDigits: 10));
test(fn() => new IntlDurationFormatter('en', smallestUnit: IntlDurationFormatterUnit::Minute, fractionalDigits: 0));
test(fn() => new IntlDurationFormatter('en', smallestUnit: IntlDurationFormatterUnit::Minute, fractionalDigits: null));
test(fn() => new IntlDurationFormatter('en', maximumUnits: 0));
test(fn() => new IntlDurationFormatter('en', maximumUnits: -1));
test(fn() => new IntlDurationFormatter('en', IntlDurationFormatterStyle::Digital, maximumUnits: 2));
test(fn() => new IntlDurationFormatter('en', IntlDurationFormatterStyle::Digital, maximumUnits: null));
test(fn() => (new IntlDurationFormatter('en'))->format(new DateInterval('PT1H')));

$f = new IntlDurationFormatter('en');
test(fn() => $f->__construct('fr'));
test(fn() => clone $f);
test(fn() => serialize($f));
test(fn() => (new ReflectionClass(IntlDurationFormatter::class))->newInstanceWithoutConstructor());
var_dump($f->getErrorCode(), $f->getErrorMessage());

ini_set('intl.default_locale', 'es');
echo (new IntlDurationFormatter())->format(Time\Duration::fromSeconds(61)), "\n";
echo (new IntlDurationFormatter(''))->format(Time\Duration::fromSeconds(61)), "\n";
echo (new IntlDurationFormatter(null))->format(Time\Duration::fromSeconds(61)), "\n";
?>
--EXPECT--
ValueError: IntlDurationFormatter::__construct(): Argument #1 ($locale) "xx-invalid-locale-zz" is invalid
ValueError: IntlDurationFormatter::__construct(): Argument #1 ($locale) must be less than or equal to 156 characters
ValueError: IntlDurationFormatter::__construct(): Argument #3 ($largestUnit) must not be smaller than argument #4 ($smallestUnit)
ValueError: IntlDurationFormatter::__construct(): Argument #5 ($fractionalDigits) must be between 0 and 9
ValueError: IntlDurationFormatter::__construct(): Argument #5 ($fractionalDigits) must be between 0 and 9
ValueError: IntlDurationFormatter::__construct(): Argument #5 ($fractionalDigits) must be null when argument #4 ($smallestUnit) is not IntlDurationFormatterUnit::Second
no error
ValueError: IntlDurationFormatter::__construct(): Argument #6 ($maximumUnits) must be greater than 0
ValueError: IntlDurationFormatter::__construct(): Argument #6 ($maximumUnits) must be greater than 0
ValueError: IntlDurationFormatter::__construct(): Argument #6 ($maximumUnits) must be null when argument #2 ($style) is IntlDurationFormatterStyle::Digital
no error
TypeError: IntlDurationFormatter::format(): Argument #1 ($duration) must be of type Time\Duration, DateInterval given
Error: IntlDurationFormatter object is already constructed
Error: Trying to clone an uncloneable object of class IntlDurationFormatter
Exception: Serialization of 'IntlDurationFormatter' is not allowed
ReflectionException: Class IntlDurationFormatter is an internal class marked as final that cannot be instantiated without invoking its constructor
int(0)
string(12) "U_ZERO_ERROR"
1 min y 1 s
1 min y 1 s
1 min y 1 s
