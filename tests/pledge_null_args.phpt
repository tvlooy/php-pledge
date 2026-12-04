--TEST--
pledge() function - null arguments are a no-op
--FILE--
<?php
var_dump(pledge(null, null));
?>
--EXPECT--
bool(true)
