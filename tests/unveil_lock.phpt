--TEST--
unveil() function - lock with null arguments
--FILE--
<?php
unveil("/tmp", "r");
unveil(null, null);
try {
    unveil("/var", "r");
    echo "ERROR: should have thrown\n";
} catch (UnveilException $e) {
    echo $e->getMessage() . "\n";
}
?>
--EXPECT--
An attempt to increase permissions was made, or the path was not accessible, or unveil() was called after locking
