/* This is a generated file, edit durationformatter.stub.php instead.
 * Stub hash: 20477dd757455c632949e8a601f99934e557a493
 * Has decl header: yes */

#include "zend_enum.h"

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_IntlDurationFormatter___construct, 0, 0, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, locale, IS_STRING, 1, "null")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, style, IntlDurationFormatterStyle, 0, "IntlDurationFormatterStyle::Short")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, largestUnit, IntlDurationFormatterUnit, 0, "IntlDurationFormatterUnit::Hour")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, smallestUnit, IntlDurationFormatterUnit, 0, "IntlDurationFormatterUnit::Second")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, fractionalDigits, IS_LONG, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, maximumUnits, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_MASK_EX(arginfo_class_IntlDurationFormatter_format, 0, 1, MAY_BE_STRING|MAY_BE_FALSE)
	ZEND_ARG_OBJ_INFO(0, duration, Time\\Duration, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_IntlDurationFormatter_getErrorCode, 0, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_IntlDurationFormatter_getErrorMessage, 0, 0, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_METHOD(IntlDurationFormatter, __construct);
ZEND_METHOD(IntlDurationFormatter, format);
ZEND_METHOD(IntlDurationFormatter, getErrorCode);
ZEND_METHOD(IntlDurationFormatter, getErrorMessage);

static const zend_function_entry class_IntlDurationFormatter_methods[] = {
	ZEND_ME(IntlDurationFormatter, __construct, arginfo_class_IntlDurationFormatter___construct, ZEND_ACC_PUBLIC)
	ZEND_ME(IntlDurationFormatter, format, arginfo_class_IntlDurationFormatter_format, ZEND_ACC_PUBLIC)
	ZEND_ME(IntlDurationFormatter, getErrorCode, arginfo_class_IntlDurationFormatter_getErrorCode, ZEND_ACC_PUBLIC)
	ZEND_ME(IntlDurationFormatter, getErrorMessage, arginfo_class_IntlDurationFormatter_getErrorMessage, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static zend_class_entry *register_class_IntlDurationFormatterStyle(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("IntlDurationFormatterStyle", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Long", NULL);

	zend_enum_add_case_cstr(class_entry, "Short", NULL);

	zend_enum_add_case_cstr(class_entry, "Narrow", NULL);

	zend_enum_add_case_cstr(class_entry, "Digital", NULL);

	return class_entry;
}

static zend_class_entry *register_class_IntlDurationFormatterUnit(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("IntlDurationFormatterUnit", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Week", NULL);

	zend_enum_add_case_cstr(class_entry, "Day", NULL);

	zend_enum_add_case_cstr(class_entry, "Hour", NULL);

	zend_enum_add_case_cstr(class_entry, "Minute", NULL);

	zend_enum_add_case_cstr(class_entry, "Second", NULL);

	return class_entry;
}

static zend_class_entry *register_class_IntlDurationFormatter(void)
{
	zend_class_entry ce, *class_entry;

	INIT_CLASS_ENTRY(ce, "IntlDurationFormatter", class_IntlDurationFormatter_methods);
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);

	return class_entry;
}
