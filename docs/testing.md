# Testing NetherReactor

Use PHP 8.4 and the official Axolotl-MP source revision pinned by the quality workflow. Set `CUSTOMIES_ROOT` and `AXOLOTL_POCKETMINE_ROOT` to the Customies and server checkouts, then run:

```sh
composer install
composer run check
```

`composer run test` runs the focused unit tests for block states, persistence, and activation randomness. They cover plugin-owned behavior and are not part of the mandatory quality workflow. The required checks are Composer validation, PHP syntax, PHPStan at maximum level, and a DevTools PHAR build.
