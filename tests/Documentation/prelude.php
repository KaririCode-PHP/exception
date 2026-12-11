<?php

declare(strict_types=1);

/*
 * Fixtures the documentation examples share (KaririCode Spec 4.5.0 §17.3).
 *
 * `kcode docs:examples:run` runs every PHP example of the READMEs, of docs/
 * and of the docblocks of src/ in a fresh process, after Composer's
 * autoloader and this file. A later example therefore cannot see the
 * classes an earlier one declares. This file loads the README's invoicing
 * classes from Fixture/ the first time an example uses one, so an example
 * that declares one of them itself still runs: nothing has loaded it yet.
 */

spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/Fixture/' . $class . '.php';

    if (preg_match('/\A[A-Za-z]+\z/', $class) === 1 && is_file($file)) {
        require $file;
    }
});
