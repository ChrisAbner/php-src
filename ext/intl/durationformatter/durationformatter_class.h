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

#ifndef DURATIONFORMATTER_CLASS_H
#define DURATIONFORMATTER_CLASS_H

#include <php.h>

#include "../intl_common.h"
#include "../intl_error.h"
#include "../intl_data.h"

/* The ICU formatters, defined in durationformatter_class.cpp. */
struct durationformatter_icu;

typedef struct {
	intl_error                    error;
	struct durationformatter_icu *formatter;
} durationformatter_data;

typedef struct {
	durationformatter_data df_data;
	zend_object            zo;
} DurationFormatter_object;

#define php_intl_durationformatter_fetch_object(obj) ZEND_CONTAINER_OF(obj, DurationFormatter_object, zo)
#define Z_INTL_DURATIONFORMATTER_P(zv) php_intl_durationformatter_fetch_object(Z_OBJ_P(zv))

#define DURATIONFORMATTER_ERROR_P(dfo) &((dfo)->df_data.error)

BEGIN_EXTERN_C()
void durationformatter_register_class(void);
END_EXTERN_C()

#endif /* DURATIONFORMATTER_CLASS_H */
