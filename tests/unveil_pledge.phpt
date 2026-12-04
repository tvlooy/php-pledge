--TEST--
unveil() function - pledge
--FILE--
<?php
var_dump(pledge('stdio'));
unveil(__DIR__, 'r');
?>
--EXPECTF--
bool(true)
Abort trap%s

Termsig=6
