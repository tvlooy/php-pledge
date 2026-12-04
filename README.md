# PHP pledge

A PHP extension that adds support for OpenBSD's
[pledge(2)](http://man.openbsd.org/OpenBSD-current/man2/pledge.2) and
[unveil(2)](http://man.openbsd.org/OpenBSD-current/man2/unveil.2) system calls.

pledge restricts which system operations a process can perform. unveil restricts
which parts of the filesystem a process can see. Both restrictions are
permanent: once applied, they can only be made stricter, never relaxed.

## Requirements

- OpenBSD >= 6.4
- PHP >= 7.0

## INI activation

The extension overrides `sapi_module.pre_request_init` to apply INI-based
pledge/unveil once, before the SAPI processes the request. This runs before
POST data, cookies, and file uploads are read — protecting the request
parsing code itself.

The `pledge()` and `unveil()` PHP functions always work on any PHP version.

**TODO:** PHP 8.7 adds a proper `child_init` callback to `sapi_module_struct`
([php/php-src@b9cf5d8](https://github.com/php/php-src/commit/b9cf5d8151a62a16a2803b30eea49bc313e71931)).
We should implement this callback in php-pledge for 8.7+ to activate
pledge/unveil once per worker process after fork, before any request is
accepted.

## INI directives

| Directive | Description |
|---|---|
| `openbsd.pledge_promises` | Space-separated pledge promises for the main process |
| `openbsd.pledge_execpromises` | Pledge promises for child processes after execve |
| `openbsd.unveil` | Comma-separated `path:permissions` pairs |

The unveil directive format is `path:permissions[,path:permissions,...]`. Valid
permissions are `r` (read), `w` (write), `x` (execute), and `c` (create).
End with `null:null` to lock and prevent further unveil calls:

```ini
openbsd.unveil = /:r,/tmp:rwc,/htdocs/var/cache:rwc,null:null
```

These can be set in `php.ini`, in PHP-FPM pool configuration with
`php_admin_value`, or on the command line with `-d`:

```sh
php -dopenbsd.pledge_promises='stdio rpath' -dopenbsd.unveil='/var/empty:r,null:null' script.php
```

## Installation

From OpenBSD packages

```sh
pkg_add pecl85-pledge
```

From OpenBSD ports

```sh
cd /usr/ports/www/pecl-pledge/
env FLAVOR=php85 make FETCH_PACKAGES= install
```

Then enable the extension:

```sh
echo 'extension=pledge' > /etc/php-8.5/pledge.ini
php-8.5 -m | grep pledge
```

## pledge usage

All promises are documented in the
[pledge(2) manual page](http://man.openbsd.org/OpenBSD-current/man2/pledge.2).

Allow filesystem access but not network access:

```php
pledge('stdio rpath wpath cpath');
```

Allow network access but not filesystem access:

```php
pledge('stdio inet unix dns');
```

Set promises for an execve child:

```php
pledge(null, 'stdio rpath tty error');
pcntl_exec('/bin/ls');
```

If the call fails, a `PledgeException` (extends `RuntimeException`) is thrown.

### The error promise

The `error` promise makes violations return `ENOSYS` instead of killing the
process with SIGABRT. This is useful for debugging which operations your
application needs:

```sh
# With dns: resolves normally
php -dopenbsd.pledge_promises='stdio dns' -r 'echo gethostbyname("openbsd.org");'
199.185.178.80

# With error instead of dns: fails gracefully
php -dopenbsd.pledge_promises='stdio error' -r 'echo gethostbyname("openbsd.org");'
openbsd.org

# Without either: killed
php -dopenbsd.pledge_promises='stdio' -r 'echo gethostbyname("openbsd.org");'
Abort trap (core dumped)
```

### Debugging violations

Pledge violations are logged by the kernel. Check `dmesg` and `/var/log/messages`:

```sh
dmesg | grep pledge
grep pledge /var/log/messages
```

A typical message shows the missing promise and the offending syscall:

```
php-fpm-8.5(12345): pledge "rpath", syscall 5
```

## unveil usage

```php
// Works: /var is visible
print_r(scandir('/var'));

// Restrict to read-only access to /var/spool
unveil('/var/spool', 'r');

// No longer works: /var is hidden
print_r(scandir('/var'));
// Works: /var/spool was unveiled
print_r(scandir('/var/spool'));

// Lock: prevent further unveil calls
unveil();

// Throws UnveilException (EPERM)
unveil('/var', 'r');
```

If the call fails, an `UnveilException` (extends `RuntimeException`) is thrown.

## PHP-FPM configuration

Set promises and unveils per pool in your PHP-FPM config. Paths are relative to
the chroot:

```ini
[www]
user = www
group = www
listen.owner = www
listen.group = www
listen.mode = 0660

pm = dynamic
pm.max_children = 5
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3

chroot = /var/www
pm.max_requests = 1

listen = /var/www/run/php-fpm.sock
php_admin_value[openbsd.pledge_promises] = stdio rpath wpath cpath fattr flock unveil inet
php_admin_value[openbsd.unveil] = /:r,/tmp:rwc,/htdocs/var/log:rwc,/htdocs/var/cache:rwc,null:null
```

You can run separate pools with different restrictions for different URL paths.
An example httpd.conf:

```
chroot "/var/www"

server "example.com" {
    listen on * port 80
    root "/htdocs/public"
    directory index "index.php"

    # Static assets
    location match "\.(css|gif|jpg|jpeg|png|js|ico|svg)$" {
        pass
    }

    # Specific PHP handler
    location match "^/specific-path-1" {
        request rewrite "/index.php/%1"
        fastcgi socket "/run/php-fpm-specific-path-1.sock"
    }

    # Default PHP handler
    location match "^/(.+)$" {
        request rewrite "/index.php/%1"
        fastcgi socket "/run/php-fpm.sock"
    }
}
```

## Tips

- **Lock unveil.** Always call `unveil(null, null)` in your PHP code or end
  the INI directive with `null:null` to prevent further unveil calls.

- **Set `pm.max_requests = 1`** in PHP-FPM. If a script calls `pledge()` or
  `unveil()` to tighten restrictions beyond the INI defaults, those
  restrictions are permanent — the worker cannot handle a subsequent request
  that needs broader permissions.

- **Limit loaded extensions.** If you only need `phar`, `pcntl`, etc. on the
  CLI, don't load them in your web SAPI.

- **Unveil as a chroot alternative.** Unveil can restrict filesystem access per
  FPM pool, in addition to or instead of chroot.

- **Restrict network with PF.** There is no unveil for network resources, but
  OpenBSD's packet filter can restrict outbound connections per user:

  ```
  block out proto {tcp udp} user www
  pass out proto tcp to $mysql_db port 3306 user www
  pass out proto tcp to $api_host port 443 user www
  ```

- **Symfony support.** See
  [ctors/pledge-symfony-routing](https://packagist.org/packages/ctors/pledge-symfony-routing)
  for framework integration.

## Development info

Build from source

```sh
git clone https://github.com/tvlooy/php-pledge
cd php-pledge
phpize
./configure
make
doas make install
```

Run the tests

```sh
NO_INTERACTION=1 make test
```

Package

```sh
pecl package
```

On OpenBSD, get a base64 sha256 checksum with `sha256 -b *.tgz` and the file
size with `ls -l *.tgz`.
