# Testing NetherReactor

Use PHP 8.4 and the official Axolotl-MP source revision pinned by the quality workflow. Set `CUSTOMIES_ROOT` and `AXOLOTL_POCKETMINE_ROOT` to the Customies and server checkouts, then run:

```sh
composer install
composer run check
```

`tests/unit/` covers block states, persistence, and activation randomness. `tests/integration/NetherReactorFixture.php` checks the Customies registry integration. After building the plugin with DevTools, `composer run test:phar` loads the PHAR through Axolotl-MP.
