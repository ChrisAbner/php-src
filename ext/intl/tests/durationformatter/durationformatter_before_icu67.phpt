--TEST--
IntlDurationFormatter: not available before ICU 67
--EXTENSIONS--
intl
--SKIPIF--
<?php if (version_compare(INTL_ICU_VERSION, '67.0') >= 0) die('skip for ICU < 67.0'); ?>
--FILE--
<?php
var_dump(class_exists('IntlDurationFormatter'), enum_exists('IntlDurationFormatterStyle'), enum_exists('IntlDurationFormatterUnit'));
?>
--EXPECT--
bool(false)
bool(false)
bool(false)
