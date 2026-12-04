--TEST--
INI openbsd.pledge_promises activates pledge restrictions
--INI--
openbsd.pledge_promises=stdio rpath error
error_reporting=E_ALL & ~E_NOTICE
--FILE--
<?php
$f = @file_get_contents("/etc/passwd");
if ($f !== false) {
    echo "read ok\n";
} else {
    echo "ERROR: could not read with rpath\n";
}
$s = @fsockopen("127.0.0.1", 80);
if ($s === false) {
    echo "inet blocked\n";
} else {
    fclose($s);
    echo "ERROR: inet should be blocked\n";
}
?>
--EXPECT--
read ok
inet blocked
