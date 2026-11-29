# NetherReactor

NetherReactor restores the legacy Nether Reactor structure and activation sequence on Axolotl-MP.

## Requirements

- PHP 8.4 or 8.5.
- Axolotl-MP with the native custom-content APIs required by Customies.
- MobPlugin is optional. It enables the legacy zombie pigman encounter.

Customies and the compatible Axolotl-MP custom-content API revision must be available from public repositories before this plugin can be installed from a clean public checkout. See [asset and dependency notes](ASSET_PROVENANCE.md).

## Install

1. Build `NetherReactor.phar` with AxolotlBucketLabs DevTools.
2. Install the PHAR and Customies in the server's `plugins/` directory.
3. Install MobPlugin if you want the optional pigman encounter.
4. Start Axolotl-MP. The plugin registers its block at startup and installs its resource pack.

Players craft the core with three rows of iron ingots and diamonds in the center column. Place the core in the configured structure and activate it with a redstone block. The `netherreactor.core.activation` permission controls activation.

## Development

Install Composer development dependencies, then run:

```sh
composer install
composer run check
```

Set `CUSTOMIES_ROOT` and `AXOLOTL_POCKETMINE_ROOT` when the sibling checkouts use different paths. The complete consumer integration checks those two repositories' APIs and registry behavior.

Set `GOLEM_RUNTIME_ROOT` and `GOLEM_AGENT_ROOT` to the pinned test sources when running PHPStan. See [headless testing](docs/testing.md) for the server simulation and protocol checks.

Build with DevTools 4.1.3 or a compatible pinned release. The build uses the `libCustomPack` 1.0.1 virion declared in `devtools.yml`. DevTools obtains the source from [jasonw4331/libCustomPack](https://github.com/jasonw4331/libCustomPack). `composer run test:phar` checks the resulting artifact after the build.

To run the project checks on PHP 8.5, use the matching PHP executable to invoke Composer. Composer's lock file resolves development dependencies for PHP 8.4 and 8.5.

## License and assets

Plugin source code is licensed under LGPL-3.0-or-later. See [LICENSE](LICENSE) and [asset provenance](ASSET_PROVENANCE.md) for resource-pack licensing details and limitations.
