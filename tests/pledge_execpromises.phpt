--TEST--
pledge() function - execpromises second argument
--FILE--
<?php
var_dump(pledge("stdio rpath exec proc", "stdio rpath"));
echo "pledged with execpromises\n";
?>
--EXPECT--
bool(true)
pledged with execpromises
