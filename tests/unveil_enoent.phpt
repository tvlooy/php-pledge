--TEST--
unveil() function - ENOENT for non-existent directory in path
--FILE--
<?php
try {
    unveil("/nonexistent_dir_abc123/subdir", "r");
    echo "ERROR: should have thrown\n";
} catch (UnveilException $e) {
    echo $e->getMessage() . "\n";
}
?>
--EXPECT--
A directory in path did not exist
