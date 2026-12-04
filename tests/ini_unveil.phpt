--TEST--
INI openbsd.unveil restricts filesystem visibility
--INI--
openbsd.pledge_promises=stdio rpath error
openbsd.unveil=/tmp:r
error_reporting=E_ALL & ~E_NOTICE
--FILE--
<?php
$f = @file_get_contents("/tmp/.ICE-unix/.keep");
echo "tmp access ok\n";
$f = @file_get_contents("/etc/passwd");
if ($f === false) {
    echo "etc blocked\n";
} else {
    echo "ERROR: /etc should not be visible\n";
}
?>
--EXPECT--
tmp access ok
etc blocked
