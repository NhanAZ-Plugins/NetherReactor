<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$customiesRoot = getenv("CUSTOMIES_ROOT");
if($customiesRoot === false || trim($customiesRoot) === ""){
	$customiesRoot = dirname($root, 2) . DIRECTORY_SEPARATOR . "Customies";
}
$serverRoot = getenv("AXOLOTL_POCKETMINE_ROOT");
if($serverRoot === false || trim($serverRoot) === ""){
	$serverRoot = dirname($customiesRoot) . DIRECTORY_SEPARATOR . "PocketMine-MP-custom-content-api";
}

$serverBootstrap = $customiesRoot . DIRECTORY_SEPARATOR . "tools" . DIRECTORY_SEPARATOR . "axolotl-server-bootstrap.php";
$customiesAutoload = $customiesRoot . DIRECTORY_SEPARATOR . "vendor" . DIRECTORY_SEPARATOR . "autoload.php";
$serverAutoload = $serverRoot . DIRECTORY_SEPARATOR . "vendor" . DIRECTORY_SEPARATOR . "autoload.php";
$consumerAutoload = $root . DIRECTORY_SEPARATOR . "vendor" . DIRECTORY_SEPARATOR . "autoload.php";
if(!is_file($serverBootstrap) || !is_file($customiesAutoload) || !is_file($serverAutoload) || !is_file($consumerAutoload)){
	throw new RuntimeException("Install Axolotl-MP, Customies, and consumer dependencies, or set CUSTOMIES_ROOT and AXOLOTL_POCKETMINE_ROOT");
}

putenv("AXOLOTL_POCKETMINE_ROOT=$serverRoot");
require_once $serverBootstrap;
require_once $customiesAutoload;
require_once $customiesRoot . DIRECTORY_SEPARATOR . "tests" . DIRECTORY_SEPARATOR . "integration" . DIRECTORY_SEPARATOR . "ConsumerIntegrationFixture.php";
require_once $consumerAutoload;

$mobPluginRoot = getenv("MOBPLUGIN_ROOT");
if($mobPluginRoot !== false && trim($mobPluginRoot) !== ""){
	$mobPluginSource = $mobPluginRoot . DIRECTORY_SEPARATOR . "src" . DIRECTORY_SEPARATOR . "IvanCraft623" . DIRECTORY_SEPARATOR . "MobPlugin";
	if(!is_dir($mobPluginSource)){
		throw new RuntimeException("MOBPLUGIN_ROOT does not contain the pinned MobPlugin source tree");
	}
	spl_autoload_register(static function(string $class) use ($mobPluginSource) : void{
		$prefix = "IvanCraft623\\MobPlugin\\";
		if(!str_starts_with($class, $prefix)){
			return;
		}

		$file = $mobPluginSource . DIRECTORY_SEPARATOR . str_replace("\\", DIRECTORY_SEPARATOR, substr($class, strlen($prefix))) . ".php";
		if(is_file($file)){
			require_once $file;
		}
	}, true, true);
}

$golemRuntimeRoot = getenv("GOLEM_RUNTIME_ROOT");
$golemAgentRoot = getenv("GOLEM_AGENT_ROOT");
if(($golemRuntimeRoot === false || trim($golemRuntimeRoot) === "") !== ($golemAgentRoot === false || trim($golemAgentRoot) === "")){
	throw new RuntimeException("Set both GOLEM_RUNTIME_ROOT and GOLEM_AGENT_ROOT to analyze the headless scenario");
}
if($golemRuntimeRoot !== false && $golemAgentRoot !== false && trim($golemRuntimeRoot) !== "" && trim($golemAgentRoot) !== ""){
	$golemSource = $golemRuntimeRoot . DIRECTORY_SEPARATOR . "src";
	$agentSource = $golemAgentRoot . DIRECTORY_SEPARATOR . "src";
	if(!is_dir($golemSource) || !is_dir($agentSource)){
		throw new RuntimeException("Golem source roots must each contain a src directory");
	}
	spl_autoload_register(static function(string $class) use ($golemSource, $agentSource) : void{
		$prefixes = [
			"BedrockDebugProxy\\GolemAgent\\" => $agentSource,
			"Golem\\" => $golemSource
		];
		foreach($prefixes as $prefix => $source){
			if(!str_starts_with($class, $prefix)){
				continue;
			}
			$file = $source . DIRECTORY_SEPARATOR . str_replace("\\", DIRECTORY_SEPARATOR, substr($class, strlen($prefix))) . ".php";
			if(is_file($file)){
				require_once $file;
			}
			return;
		}
	}, true, true);
}
