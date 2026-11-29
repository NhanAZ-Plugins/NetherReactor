# Headless testing

`tests/scenarios/nether-reactor.php` runs inside the pinned [GolemAgent](https://github.com/NhanAZ-Plugins/GolemAgent) companion on a disposable Axolotl-MP server. It checks registration, the resource-pack stack, permission denial, activation, scheduled progress, restart persistence, and the final used state.

## Server simulation

Use PHP 8.4 or 8.5 and a disposable server with these plugins:

- A Customies build that matches the Axolotl-MP custom-content API revision.
- The NetherReactor PHAR built with DevTools.
- Golem 0.7.0 at `18c86ea25b1d67fa9ceb6079c46ade2f8f99fc31` and its matching GolemAgent.
- MobPlugin is optional. Without it, the legacy pigman encounter is skipped.

Set `GOLEM_DATA` to the GolemAgent data directory. Copy the scenario into its trusted scripts folder:

```powershell
Copy-Item tests/scenarios/nether-reactor.php "$env:GOLEM_DATA/scripts/nether-reactor.php"
$proxy = 'path/to/bedrock-debug-proxy.exe'
& $proxy golem --data $env:GOLEM_DATA --timeout 120s --request '{"op":"script","args":{"file":"nether-reactor.php","params":{"phase":"activate"}}}'
```

Stop the server cleanly and restart it with the same data and plugin directories. Then run the resume phase:

```powershell
& $proxy golem --data $env:GOLEM_DATA --timeout 120s --request '{"op":"script","args":{"file":"nether-reactor.php","params":{"phase":"resume"}}}'
```

The first phase builds the configured structure, checks denied and permitted activation, and advances beyond the first loot round. The second phase checks that progress resumed after restart, advances the reactor to completion, and verifies its final state.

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

PHPStan analyzes the Golem scenario against the exact sources pinned by CI. Set `GOLEM_RUNTIME_ROOT` to a checkout at `18c86ea25b1d67fa9ceb6079c46ade2f8f99fc31` and `GOLEM_AGENT_ROOT` to a checkout at `1089042e2510cdd3020e688508cc185564649260`, then run `composer run analyse`.
