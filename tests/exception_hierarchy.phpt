--TEST--
PledgeException and UnveilException extend RuntimeException
--FILE--
<?php
$pledge = new ReflectionClass('PledgeException');
$unveil = new ReflectionClass('UnveilException');
var_dump($pledge->getParentClass()->getName());
var_dump($unveil->getParentClass()->getName());
?>
--EXPECT--
string(16) "RuntimeException"
string(16) "RuntimeException"
