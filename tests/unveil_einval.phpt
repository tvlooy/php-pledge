--TEST--
unveil() function - EINVAL for invalid permissions string
--FILE--
<?php
try {
    unveil("/tmp", "z");
    echo "ERROR: should have thrown\n";
} catch (UnveilException $e) {
    echo $e->getMessage() . "\n";
}
?>
--EXPECT--
An invalid value of permissions was used
