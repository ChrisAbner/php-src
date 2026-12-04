--TEST--
IntlDurationFormatter: an IntlException when ICU fails to create the formatter
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') < 0) die('skip for ICU >= 67.0'); ?>
--FILE--
<?php
// An unknown numbering system fails when the formatter is created, in every style,
// as in IntlRelativeDateTimeFormatter, and whatever intl.use_exceptions says.
ini_set('intl.use_exceptions', '0');
foreach (IntlDurationFormatterStyle::cases() as $style) {
    try {
        new IntlDurationFormatter('en_US@numbers=foobar', $style);
        echo "no error\n";
    } catch (IntlException $e) {
        echo $style->name, ': ', $e->getMessage(), ' | ', intl_get_error_message(), "\n";
    }
}

// A successful call resets the error.
$ok = new IntlDurationFormatter('en');
var_dump($ok->format(Time\Duration::fromSeconds(1)), intl_get_error_code(), $ok->getErrorCode());
?>
--EXPECT--
Long: IntlDurationFormatter::__construct(): Failed to create IntlDurationFormatter | IntlDurationFormatter::__construct(): Failed to create IntlDurationFormatter: U_UNSUPPORTED_ERROR
Short: IntlDurationFormatter::__construct(): Failed to create IntlDurationFormatter | IntlDurationFormatter::__construct(): Failed to create IntlDurationFormatter: U_UNSUPPORTED_ERROR
Narrow: IntlDurationFormatter::__construct(): Failed to create IntlDurationFormatter | IntlDurationFormatter::__construct(): Failed to create IntlDurationFormatter: U_UNSUPPORTED_ERROR
Digital: IntlDurationFormatter::__construct(): Failed to create IntlDurationFormatter | IntlDurationFormatter::__construct(): Failed to create IntlDurationFormatter: U_UNSUPPORTED_ERROR
string(5) "1 sec"
int(0)
int(0)
