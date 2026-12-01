# NetherReactor

NetherReactor restores the legacy Nether Reactor structure and activation sequence on Axolotl-MP.

## Requirements

- PHP 8.4.
- Official Axolotl-MP and AxolotlBucketLabs Customies.
- MobPlugin is optional. It enables the legacy zombie pigman encounter.

Customies integrates with official Axolotl-MP through its item, block, entity, and packet extension APIs. The optional guardian uses resource assets from Microsoft's MIT-licensed Minecraft Samples. See [asset attribution](ASSET_ATTRIBUTION.md).

## Install

1. Build `NetherReactor.phar` with AxolotlBucketLabs DevTools.
2. Install the PHAR and Customies in the server's `plugins/` directory.
3. Install MobPlugin if you want the optional pigman encounter.
4. Start Axolotl-MP. The plugin registers its block at startup and uses ResourcePackManager to compile and register its resource pack.

Players craft the core with three rows of iron ingots and diamonds in the center column. Place the core in the configured structure and activate it with a redstone block. The `netherreactor.core.activation` permission controls activation.

The reactor block is listed in the Construction creative category.

## Development

Install Composer development dependencies, then run:

```sh
composer install
composer run check
```

Set `CUSTOMIES_ROOT` and `AXOLOTL_POCKETMINE_ROOT` when the sibling checkouts use different paths. PHPStan also needs `MOBPLUGIN_ROOT` set to the MobPlugin source revision pinned in the quality workflow. MobPlugin remains optional at runtime. The complete consumer integration checks the server and Customies APIs and registry behavior.

See the [testing guide](docs/testing.md) for the PHPUnit and integration checks.

Build with the pinned AxolotlBucketLabs DevTools release. `devtools.yml` declares ResourcePackManager 2.0.0, which compiles the pack from the plugin's `resources/` files. `composer run test:phar` checks the resulting artifact after the build.

## License and assets

Plugin source code is licensed under LGPL-3.0-or-later. See [LICENSE](LICENSE) and [asset attribution](ASSET_ATTRIBUTION.md) for resource-pack asset notices.
