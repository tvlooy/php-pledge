/* php_pledge.h */

#define PHP_PLEDGE_EXTNAME "pledge"
#define PHP_PLEDGE_VERSION "2.4.0"

#ifndef zend_ini_string_literal
#define zend_ini_string_literal(name) INI_STR(name)
#endif

extern zend_module_entry pledge_module_entry;
#define phpext_pledge_ptr &pledge_module_entry

PHP_FUNCTION(pledge);
PHP_FUNCTION(unveil);
