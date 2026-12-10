--TEST--
pledge() function - unix sockets via pledge()
--SKIPIF--
<?php if (!function_exists('socket_create')) die('skip sockets extension not loaded'); ?>
--FILE--
<?php
socket_create(AF_UNIX, SOCK_STREAM, 0);
var_dump(pledge('unix stdio'));
socket_create(AF_UNIX, SOCK_STREAM, 0);
var_dump(pledge('stdio'));
socket_create(AF_UNIX, SOCK_STREAM, 0);
?>
--EXPECTF--
bool(true)
bool(true)
%ATermsig=6
