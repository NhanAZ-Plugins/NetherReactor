# Testing NetherReactor

Use PHP 8.4 and the official Axolotl-MP source revision pinned by the quality workflow. Set `CUSTOMIES_ROOT` and `AXOLOTL_POCKETMINE_ROOT` to the Customies and server checkouts, then run:

```sh
composer install
composer run check
```

`composer run test` runs the focused unit tests for block states, persistence, and activation randomness. They cover plugin-owned behavior and are not part of the mandatory quality workflow. The required checks are PHP 8.4, PHPStan at maximum level, and a DevTools PHAR build.

## Verified revisions

The quality workflow pins these public source revisions:

| Component | Revision or release |
| --- | --- |
| Axolotl-PM | [`938ab53`](https://github.com/axolotl-pm/PocketMine-MP/commit/938ab537cad430ebfcaff0371297e39bc784b81c) |
| Customies | [`ea3253e`](https://github.com/AxolotlBucketLabs/Customies/commit/ea3253e3bc47d662b92d0ce580636778a3a318c9) |
| ResourcePackManager | [`f26958a`](https://github.com/AxolotlBucketLabs/ResourcePackManager/commit/f26958a56e81b08f317187e85f175f278f1fdbd2), virion `2.1.0` |
| DevTools | [`v4.1.3`](https://github.com/AxolotlBucketLabs/DevTools/releases/tag/v4.1.3) |

The folder-plugin smoke test loaded the plugin with Customies, ResourcePackManager, and DevTools on Axolotl-PM 5.51.3. The packaged PHAR also enabled successfully after DevTools shaded ResourcePackManager.
