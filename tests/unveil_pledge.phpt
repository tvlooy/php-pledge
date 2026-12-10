--TEST--
unveil() function - pledge
--FILE--
<?php
var_dump(pledge('stdio'));
unveil(__DIR__, 'r');
?>
--EXPECTF--
bool(true)
%ATermsig=6
