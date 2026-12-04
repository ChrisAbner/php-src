/*
   +----------------------------------------------------------------------+
   | Copyright © The PHP Group and Contributors.                          |
   +----------------------------------------------------------------------+
   | This source file is subject to the Modified BSD License that is      |
   | bundled with this package in the file LICENSE, and is available      |
   | through the World Wide Web at <https://www.php.net/license/>.        |
   |                                                                      |
   | SPDX-License-Identifier: BSD-3-Clause                                |
   +----------------------------------------------------------------------+
   | Authors: Chris Abner Herrera Navarro                                 |
   +----------------------------------------------------------------------+
*/

#include "php.h"
#include "zend_enum.h"
#include "../intl_common.h"

/* ListFormatter::createInstance() with a type and a width is from ICU 67. */
#if U_ICU_VERSION_MAJOR_NUM >= 67
#include <unicode/numberformatter.h>
#include <unicode/dcfmtsym.h>
#include <unicode/listformatter.h>
#include <unicode/dtptngen.h>
#include <unicode/measunit.h>
#include <unicode/locid.h>
#include "../intl_convertcpp.h"

#include "php_intl.h"
U_CDECL_BEGIN
#include "ext/date/time_duration.h"
U_CDECL_END
#include "durationformatter_class.h"
#include "durationformatter_arginfo.h"
#include "durationformatter_decl.h"

#include <cinttypes>
#include <memory>
#include <new>

using icu::number::LocalizedNumberFormatter;
using icu::number::NumberFormatter;
using icu::number::Precision;

/* From the largest to the smallest, as in IntlDurationFormatterUnit. */
enum durationformatter_unit {
	DF_WEEKS,
	DF_DAYS,
	DF_HOURS,
	DF_MINUTES,
	DF_SECONDS,
	DF_UNIT_COUNT
};

static const uint64_t durationformatter_unit_seconds[DF_UNIT_COUNT] = {604800, 86400, 3600, 60, 1};

/* Fraction digits of the seconds when $fractionalDigits is null: as many as needed,
 * up to nanoseconds, so that nothing is lost unless asked for. */
#define DF_FRACTIONAL_DIGITS_AUTO (-1)

struct durationformatter_icu {
	bool digital;
	durationformatter_unit largest;
	durationformatter_unit smallest;
	int fractional_digits;
	/* Text styles only: how many units are shown at most. 0 means no limit. */
	int maximum_units;
	/* Text styles: one formatter per unit. Digital style: the weeks and days as units, and the
	 * hours, minutes and seconds as plain digits, zero-padded after the first field. */
	LocalizedNumberFormatter units[DF_UNIT_COUNT];
	icu::UnicodeString separator;
	std::unique_ptr<icu::ListFormatter> list;
	/* For the minus sign, see durationformatter_format_number(). */
	icu::Locale locale;
};

static zend_object_handlers durationformatter_handlers;
static zend_class_entry *durationformatter_style_ce;
static zend_class_entry *durationformatter_unit_ce;

static durationformatter_unit durationformatter_unit_from_enum(zend_object *unit)
{
	switch (static_cast<zend_enum_IntlDurationFormatterUnit>(zend_enum_fetch_case_id(unit))) {
		case ZEND_ENUM_IntlDurationFormatterUnit_Week:
			return DF_WEEKS;
		case ZEND_ENUM_IntlDurationFormatterUnit_Day:
			return DF_DAYS;
		case ZEND_ENUM_IntlDurationFormatterUnit_Hour:
			return DF_HOURS;
		case ZEND_ENUM_IntlDurationFormatterUnit_Minute:
			return DF_MINUTES;
		case ZEND_ENUM_IntlDurationFormatterUnit_Second:
			return DF_SECONDS;
	}
	ZEND_UNREACHABLE();
}

static icu::MeasureUnit durationformatter_measure_unit(durationformatter_unit unit)
{
	switch (unit) {
		case DF_WEEKS:
			return icu::MeasureUnit::getWeek();
		case DF_DAYS:
			return icu::MeasureUnit::getDay();
		case DF_HOURS:
			return icu::MeasureUnit::getHour();
		case DF_MINUTES:
			return icu::MeasureUnit::getMinute();
		case DF_SECONDS:
		case DF_UNIT_COUNT:
			break;
	}
	return icu::MeasureUnit::getSecond();
}

static Precision durationformatter_seconds_precision(int fractional_digits)
{
	if (fractional_digits == DF_FRACTIONAL_DIGITS_AUTO) {
		return Precision::maxFraction(9);
	}
	return Precision::minMaxFraction(fractional_digits, fractional_digits);
}

/* The separator between hours, minutes and seconds, taken from the locale's best
 * pattern for "Hms" ("HH:mm:ss", "HH.mm.ss"...). ":" unless the pattern puts the same
 * single character between the hours and the minutes and between the minutes and the
 * seconds, which leaves out quoted literals such as "HH 'h' mm 'min' ss 's'". */
static icu::UnicodeString durationformatter_time_separator(const icu::Locale &locale, UErrorCode &status)
{
	std::unique_ptr<icu::DateTimePatternGenerator> generator(
		icu::DateTimePatternGenerator::createInstance(locale, status));
	if (U_FAILURE(status)) {
		return icu::UnicodeString();
	}
	const icu::UnicodeString pattern = generator->getBestPattern(icu::UnicodeString(u"Hms"), status);
	if (U_FAILURE(status)) {
		return icu::UnicodeString();
	}

	const int32_t hours_end = pattern.lastIndexOf(u'H') + 1;
	const int32_t minutes_start = pattern.indexOf(u'm');
	const int32_t minutes_end = pattern.lastIndexOf(u'm') + 1;
	const int32_t seconds_start = pattern.indexOf(u's');
	if (hours_end > 0 && minutes_start == hours_end + 1 && seconds_start == minutes_end + 1) {
		const char16_t separator = pattern.charAt(hours_end);
		if (separator == pattern.charAt(minutes_end)) {
			return icu::UnicodeString(separator);
		}
	}
	return icu::UnicodeString(u':');
}

static void durationformatter_free_obj(zend_object *object)
{
	DurationFormatter_object *obj = php_intl_durationformatter_fetch_object(object);

	delete obj->df_data.formatter;
	obj->df_data.formatter = nullptr;
	intl_error_reset(&obj->df_data.error);

	zend_object_std_dtor(&obj->zo);
}

static zend_object *durationformatter_create_object(zend_class_entry *class_type)
{
	DurationFormatter_object *obj = reinterpret_cast<DurationFormatter_object *>(
		zend_object_alloc(sizeof(DurationFormatter_object), class_type));

	obj->df_data.formatter = nullptr;
	intl_error_init(&obj->df_data.error);

	zend_object_std_init(&obj->zo, class_type);
	object_properties_init(&obj->zo, class_type);
	return &obj->zo;
}

/* Builds the ICU formatters for the options already set in data. */
static void durationformatter_create(durationformatter_icu *data, const icu::Locale &locale,
	zend_enum_IntlDurationFormatterStyle style, UErrorCode &status)
{
	UNumberUnitWidth unit_width = UNUM_UNIT_WIDTH_SHORT;
	UListFormatterWidth list_width = ULISTFMT_WIDTH_SHORT;
	switch (style) {
		case ZEND_ENUM_IntlDurationFormatterStyle_Long:
			unit_width = UNUM_UNIT_WIDTH_FULL_NAME;
			list_width = ULISTFMT_WIDTH_WIDE;
			break;
		case ZEND_ENUM_IntlDurationFormatterStyle_Short:
		case ZEND_ENUM_IntlDurationFormatterStyle_Digital:
			break;
		case ZEND_ENUM_IntlDurationFormatterStyle_Narrow:
			unit_width = UNUM_UNIT_WIDTH_NARROW;
			list_width = ULISTFMT_WIDTH_NARROW;
			break;
	}

	const LocalizedNumberFormatter base = NumberFormatter::withLocale(locale).precision(Precision::integer());
	data->locale = locale;

	if (data->digital) {
		const LocalizedNumberFormatter digits = base.grouping(UNUM_GROUPING_OFF);
		/* The first field is the hours, or the largest unit when it is smaller than the
		 * hours (DF_MINUTES, DF_SECONDS): it is not zero-padded. */
		const durationformatter_unit first_field = data->largest > DF_HOURS ? data->largest : DF_HOURS;
		for (int unit = DF_WEEKS; unit < DF_HOURS; unit++) {
			data->units[unit] = base
				.unit(durationformatter_measure_unit(static_cast<durationformatter_unit>(unit)))
				.unitWidth(unit_width);
		}
		for (int unit = DF_HOURS; unit < DF_UNIT_COUNT; unit++) {
			data->units[unit] = unit == first_field
				? digits
				: digits.integerWidth(icu::number::IntegerWidth::zeroFillTo(2));
		}
		data->separator = durationformatter_time_separator(locale, status);
	} else {
		for (int unit = DF_WEEKS; unit < DF_UNIT_COUNT; unit++) {
			data->units[unit] = base
				.unit(durationformatter_measure_unit(static_cast<durationformatter_unit>(unit)))
				.unitWidth(unit_width);
		}
	}
	data->units[DF_SECONDS] = data->units[DF_SECONDS].precision(
		durationformatter_seconds_precision(data->fractional_digits));

	/* ICU reports an unknown numbering system (en@numbers=foobar) only when a number is
	 * formatted, so each formatter formats one here, and the formatter is not created. */
	for (int unit = DF_WEEKS; unit < DF_UNIT_COUNT && U_SUCCESS(status); unit++) {
		data->units[unit].formatInt(0, status);
	}

	if (U_SUCCESS(status)) {
		data->list.reset(icu::ListFormatter::createInstance(locale, ULISTFMT_TYPE_UNITS, list_width, status));
	}
}

PHP_METHOD(IntlDurationFormatter, __construct)
{
	DurationFormatter_object *obj = Z_INTL_DURATIONFORMATTER_P(ZEND_THIS);
	char *locale = nullptr;
	size_t locale_len = 0;
	zend_object *style_obj = nullptr;
	zend_object *largest_obj = nullptr;
	zend_object *smallest_obj = nullptr;
	zend_long fractional_digits = 0;
	bool fractional_digits_is_null = true;
	zend_long maximum_units = 0;
	bool maximum_units_is_null = true;

	intl_errors_reset(DURATIONFORMATTER_ERROR_P(obj));

	ZEND_PARSE_PARAMETERS_START(0, 6)
		Z_PARAM_OPTIONAL
		Z_PARAM_STRING_OR_NULL(locale, locale_len)
		Z_PARAM_OBJ_OF_CLASS(style_obj, durationformatter_style_ce)
		Z_PARAM_OBJ_OF_CLASS(largest_obj, durationformatter_unit_ce)
		Z_PARAM_OBJ_OF_CLASS(smallest_obj, durationformatter_unit_ce)
		Z_PARAM_LONG_OR_NULL(fractional_digits, fractional_digits_is_null)
		Z_PARAM_LONG_OR_NULL(maximum_units, maximum_units_is_null)
	ZEND_PARSE_PARAMETERS_END();

	if (obj->df_data.formatter) {
		zend_throw_error(NULL, "IntlDurationFormatter object is already constructed");
		RETURN_THROWS();
	}

	if (UNEXPECTED(locale_len > INTL_MAX_LOCALE_LEN)) {
		zend_argument_value_error(1, "must be less than or equal to %d characters", INTL_MAX_LOCALE_LEN);
		RETURN_THROWS();
	}

	if (locale == nullptr || locale_len == 0) {
		locale = const_cast<char *>(intl_locale_get_default());
	}

	/* As IntlNumberFormatter: "en@numbers" without a value is "en", not the root locale. */
	const icu::Locale icu_locale = icu::Locale::createCanonical(locale);
	if (icu_locale.getISO3Language()[0] == '\0') {
		zend_argument_value_error(1, "\"%s\" is invalid", locale);
		RETURN_THROWS();
	}

	const zend_enum_IntlDurationFormatterStyle style = style_obj != nullptr
		? static_cast<zend_enum_IntlDurationFormatterStyle>(zend_enum_fetch_case_id(style_obj))
		: ZEND_ENUM_IntlDurationFormatterStyle_Short;
	const durationformatter_unit largest = largest_obj != nullptr ? durationformatter_unit_from_enum(largest_obj) : DF_HOURS;
	const durationformatter_unit smallest = smallest_obj != nullptr ? durationformatter_unit_from_enum(smallest_obj) : DF_SECONDS;

	if (largest > smallest) {
		zend_argument_value_error(3, "must not be smaller than argument #4 ($smallestUnit)");
		RETURN_THROWS();
	}

	const bool digital = style == ZEND_ENUM_IntlDurationFormatterStyle_Digital;
	/* The digital style needs at least two fields, as in "1:05" or "65:03". */
	if (digital && smallest < DF_MINUTES) {
		zend_argument_value_error(4, "must be IntlDurationFormatterUnit::Minute or IntlDurationFormatterUnit::Second when argument #2 ($style) is IntlDurationFormatterStyle::Digital");
		RETURN_THROWS();
	}
	if (digital && largest == smallest) {
		zend_argument_value_error(3, "must be larger than argument #4 ($smallestUnit) when argument #2 ($style) is IntlDurationFormatterStyle::Digital");
		RETURN_THROWS();
	}

	if (!fractional_digits_is_null) {
		if (fractional_digits < 0 || fractional_digits > 9) {
			zend_argument_value_error(5, "must be between 0 and 9");
			RETURN_THROWS();
		}
		if (smallest != DF_SECONDS) {
			zend_argument_value_error(5, "must be null when argument #4 ($smallestUnit) is not IntlDurationFormatterUnit::Second");
			RETURN_THROWS();
		}
	}

	if (!maximum_units_is_null) {
		/* The digital style always shows every field of its clock. */
		if (digital) {
			zend_argument_value_error(6, "must be null when argument #2 ($style) is IntlDurationFormatterStyle::Digital");
			RETURN_THROWS();
		}
		if (maximum_units < 1) {
			zend_argument_value_error(6, "must be greater than 0");
			RETURN_THROWS();
		}
	}

	UErrorCode status = U_ZERO_ERROR;
	std::unique_ptr<durationformatter_icu> data(new (std::nothrow) durationformatter_icu());
	if (data == nullptr) {
		status = U_MEMORY_ALLOCATION_ERROR;
	} else {
		data->digital = digital;
		data->largest = largest;
		data->smallest = smallest;
		data->fractional_digits = fractional_digits_is_null
			? DF_FRACTIONAL_DIGITS_AUTO : static_cast<int>(fractional_digits);
		/* More units than there are still stops at the first zero after a unit shown,
		 * so it is clamped and not turned into no limit. */
		data->maximum_units = maximum_units_is_null
			? 0 : static_cast<int>(maximum_units < DF_UNIT_COUNT ? maximum_units : DF_UNIT_COUNT);
		durationformatter_create(data.get(), icu_locale, style, status);
	}

	if (U_FAILURE(status)) {
		/* As IntlRelativeDateTimeFormatter: the error stays on the object and on the
		 * global state, and an IntlException is thrown whatever intl.use_exceptions says */
		const bool old_use_exceptions = INTL_G(use_exceptions);
		const zend_long old_error_level = INTL_G(error_level);
		INTL_G(use_exceptions) = true;
		INTL_G(error_level) = 0;
		intl_errors_set(DURATIONFORMATTER_ERROR_P(obj), status, "Failed to create IntlDurationFormatter");
		INTL_G(use_exceptions) = old_use_exceptions;
		INTL_G(error_level) = old_error_level;
		RETURN_THROWS();
	}

	obj->df_data.formatter = data.release();
}

/* Formats an exact decimal: the integer value, then the fraction digits if any. */
static icu::UnicodeString durationformatter_format_number(const icu::Locale &locale,
	const LocalizedNumberFormatter &formatter, bool negative, uint64_t value,
	const char *fraction, int fraction_len, UErrorCode &status)
{
	char number[sizeof("-18446744073709551615.123456789")];
	int len = snprintf(number, sizeof(number), "%s%" PRIu64, negative ? "-" : "", value);
	if (fraction_len > 0) {
		number[len++] = '.';
		memcpy(number + len, fraction, fraction_len);
		len += fraction_len;
	}
	const icu::number::FormattedNumber formatted = formatter.formatDecimal(icu::StringPiece(number, len), status);
	icu::UnicodeString text = formatted.toString(status);

	/* Some plural forms have no number, as the Arabic and Hebrew duals ("two hours" in
	 * one word), and the sign goes with it. Intl.DurationFormat shows them as positive.
	 * Here the minus sign of the locale goes before the text. */
	if (negative && U_SUCCESS(status)) {
		icu::ConstrainedFieldPosition position;
		position.constrainField(UFIELD_CATEGORY_NUMBER, UNUM_SIGN_FIELD);
		if (!formatted.nextPosition(position, status) && U_SUCCESS(status)) {
			const icu::DecimalFormatSymbols symbols(locale, status);
			text.insert(0, symbols.getConstSymbol(icu::DecimalFormatSymbols::kMinusSignSymbol));
		}
	}
	return text;
}

PHP_METHOD(IntlDurationFormatter, format)
{
	DurationFormatter_object *obj = Z_INTL_DURATIONFORMATTER_P(ZEND_THIS);
	php_date_time_duration *duration;

	intl_errors_reset(DURATIONFORMATTER_ERROR_P(obj));

	ZEND_PARSE_PARAMETERS_START(1, 1)
		Z_PARAM_DATE_TIME_DURATION(duration)
	ZEND_PARSE_PARAMETERS_END();

	const durationformatter_icu *data = obj->df_data.formatter;
	if (UNEXPECTED(data == nullptr)) {
		zend_throw_error(NULL, "Found unconstructed IntlDurationFormatter");
		RETURN_THROWS();
	}
	const durationformatter_unit largest = data->largest;
	const durationformatter_unit smallest = data->smallest;

	/* Split the exact seconds between the units. Nothing is converted: a day is always
	 * 86400 seconds, and what is below the smallest unit is truncated. */
	uint64_t values[DF_UNIT_COUNT] = {0};
	uint64_t rest = duration->duration.seconds;
	for (int unit = largest; unit <= smallest; unit++) {
		values[unit] = rest / durationformatter_unit_seconds[unit];
		rest %= durationformatter_unit_seconds[unit];
	}

	char fraction[10] = {0};
	int fraction_len = 0;
	if (smallest == DF_SECONDS && data->fractional_digits != 0) {
		snprintf(fraction, sizeof(fraction), "%09" PRIu32, static_cast<uint32_t>(duration->duration.nanoseconds));
		/* With DF_FRACTIONAL_DIGITS_AUTO, maxFraction(9) drops the trailing zeros. */
		fraction_len = data->fractional_digits == DF_FRACTIONAL_DIGITS_AUTO ? 9 : data->fractional_digits;
	}

	bool fraction_is_zero = true;
	for (int i = 0; i < fraction_len; i++) {
		if (fraction[i] != '0') {
			fraction_is_zero = false;
			break;
		}
	}

	bool shown_is_zero = fraction_is_zero;
	for (int unit = largest; unit <= smallest; unit++) {
		if (values[unit] != 0) {
			shown_is_zero = false;
		}
	}

	/* The sign goes on the first part only, and not on what truncates to zero. */
	bool negative = duration->duration.negative && !shown_is_zero;

	UErrorCode status = U_ZERO_ERROR;
	icu::UnicodeString parts[DF_UNIT_COUNT];
	int32_t parts_count = 0;

	if (data->digital) {
		/* Weeks and days, when asked for, go as units before the clock. */
		for (int unit = largest; unit < DF_HOURS; unit++) {
			if (values[unit] != 0) {
				parts[parts_count++] = durationformatter_format_number(
					data->locale, data->units[unit], negative, values[unit], nullptr, 0, status);
				negative = false;
			}
		}
		/* As in durationformatter_create(): hours, or a smaller largest unit. */
		const durationformatter_unit first_field = largest > DF_HOURS ? largest : DF_HOURS;
		icu::UnicodeString clock;
		for (int unit = first_field; unit <= smallest; unit++) {
			if (unit != first_field) {
				clock.append(data->separator);
			}
			clock.append(durationformatter_format_number(
				data->locale, data->units[unit], negative, values[unit],
				unit == DF_SECONDS ? fraction : nullptr, unit == DF_SECONDS ? fraction_len : 0, status));
			negative = false;
		}
		parts[parts_count++] = clock;
	} else {
		for (int unit = largest; unit <= smallest; unit++) {
			const bool has_fraction = unit == DF_SECONDS && !fraction_is_zero;
			if (values[unit] == 0 && !has_fraction) {
				/* With $maximumUnits the units shown are adjacent, as in Drupal's formatInterval():
				 * the first unit that is zero after one shown ends the list, so 3605 seconds is
				 * "1 hr", not "1 hr, 5 sec". */
				if (data->maximum_units > 0 && parts_count > 0) {
					break;
				}
				continue;
			}
			parts[parts_count++] = durationformatter_format_number(
				data->locale, data->units[unit], negative, values[unit],
				unit == DF_SECONDS ? fraction : nullptr, unit == DF_SECONDS ? fraction_len : 0, status);
			negative = false;
			/* What comes after the last unit shown is truncated. */
			if (parts_count == data->maximum_units) {
				break;
			}
		}
		if (parts_count == 0) {
			/* A zero duration shows the smallest unit, "0 seconds". */
			parts[parts_count++] = durationformatter_format_number(
				data->locale, data->units[smallest], false, 0, nullptr, 0, status);
		}
	}

	icu::UnicodeString result;
	if (U_SUCCESS(status)) {
		data->list->format(parts, parts_count, result, status);
	}

	if (U_FAILURE(status)) {
		intl_errors_set(DURATIONFORMATTER_ERROR_P(obj), status, "Failed to format the duration");
		RETURN_FALSE;
	}
	/* As IntlRelativeDateTimeFormatter: a bogus result has no ICU error of its own. */
	if (result.isBogus()) {
		intl_errors_set(DURATIONFORMATTER_ERROR_P(obj), U_MEMORY_ALLOCATION_ERROR, "Failed to format the duration");
		RETURN_FALSE;
	}

	zend_string *ret = intl_charFromString(result, &status);
	if (!ret) {
		intl_errors_set(DURATIONFORMATTER_ERROR_P(obj), status, "Failed to convert the result to UTF-8");
		RETURN_FALSE;
	}
	RETURN_STR(ret);
}

PHP_METHOD(IntlDurationFormatter, getErrorCode)
{
	ZEND_PARSE_PARAMETERS_NONE();

	DurationFormatter_object *obj = Z_INTL_DURATIONFORMATTER_P(ZEND_THIS);

	RETURN_LONG(intl_error_get_code(DURATIONFORMATTER_ERROR_P(obj)));
}

PHP_METHOD(IntlDurationFormatter, getErrorMessage)
{
	ZEND_PARSE_PARAMETERS_NONE();

	DurationFormatter_object *obj = Z_INTL_DURATIONFORMATTER_P(ZEND_THIS);

	RETURN_STR(intl_error_get_message(DURATIONFORMATTER_ERROR_P(obj)));
}

U_CFUNC void durationformatter_register_class(void)
{
	durationformatter_style_ce = register_class_IntlDurationFormatterStyle();
	durationformatter_unit_ce = register_class_IntlDurationFormatterUnit();

	zend_class_entry *class_entry = register_class_IntlDurationFormatter();
	class_entry->create_object = durationformatter_create_object;

	memcpy(&durationformatter_handlers, zend_get_std_object_handlers(), sizeof(zend_object_handlers));
	durationformatter_handlers.offset = offsetof(DurationFormatter_object, zo);
	durationformatter_handlers.free_obj = durationformatter_free_obj;
	durationformatter_handlers.clone_obj = nullptr;
	class_entry->default_object_handlers = &durationformatter_handlers;
}
#endif
