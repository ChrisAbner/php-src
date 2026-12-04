--TEST--
IntlDurationFormatter: the error is reset before the arguments are parsed
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
// Leaves an error on the global state.
function fail(): int {
    try {
        new IntlDurationFormatter('en_US@numbers=foobar', IntlDurationFormatterStyle::Digital);
    } catch (IntlException) {
    }
    return intl_get_error_code();
}
$ok = new IntlDurationFormatter('en');

var_dump(fail() !== 0);
try {
    new IntlDurationFormatter('en', IntlDurationFormatterUnit::Hour);
} catch (TypeError) {
}
var_dump(intl_get_error_code());

var_dump(fail() !== 0);
try {
    $ok->format(1);
} catch (TypeError) {
}
var_dump(intl_get_error_code());
?>
--EXPECT--
bool(true)
int(0)
bool(true)
int(0)
