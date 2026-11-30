# Headless testing

`tests/golem/NetherReactorTest.php` uses [Golem](https://github.com/achedon12/golem) to log a simulated player into an unmodified official Axolotl-MP server. It checks the three registered block states, permission-gated activation, and the completed reactor state.

## Server simulation

Use PHP 8.4 or 8.5 and a disposable server with these plugins:

- The pinned official Axolotl-MP source and PHAR.
- The Customies PHAR built with DevTools.
- Golem `0.7.0`, installed as a development dependency.
- MobPlugin is optional. Without it, the legacy pigman encounter is skipped.

Run the simulation on Linux with:

```sh
vendor/bin/golem --path=. --tests=tests/golem --phar=/path/to/PocketMine-MP.phar
```

Tile save and load behavior is also covered by `tests/unit/NetherReactorPersistenceTest.php`.

## Protocol client

Use BedrockDebugProxy's direct Golem network client against the disposable server to test Bedrock login and resource-pack synchronization without launching Minecraft. Create a JSON Lines scenario:

```jsonl
{"op":"stability","duration":"5s"}
{"op":"report"}
{"op":"quit"}
```

Run the client with `--auth none`, `--report`, `--capture`, and `--decrypt-resource-packs`. Confirm that the report records a spawn and one resource pack. Inspect the decoded `ResourcePacksInfo`, `ResourcePackStack`, and `StartGame` entries in the capture. `StartGame.Blocks` should include `ivancraft623:nether_reactor_core` and its `inactive`, `active`, and `used` permutations.

The network client verifies protocol exchange and server-sent definitions. It does not verify retail-client rendering. Entity AI and pigman spawning require MobPlugin and must be tested with that plugin installed.

## Static analysis

PHPStan analyzes the Golem test against the Golem version locked in `composer.lock`.
