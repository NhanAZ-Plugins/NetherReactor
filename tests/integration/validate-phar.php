<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . "tools" . DIRECTORY_SEPARATOR . "bootstrap.php";

$artifactPath = getenv("NETHERREACTOR_PHAR");
if($artifactPath === false || trim($artifactPath) === ""){
	$artifactPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . "build" . DIRECTORY_SEPARATOR . "NetherReactor.phar";
}
if(!is_file($artifactPath)){
	throw new RuntimeException("Set NETHERREACTOR_PHAR to the built NetherReactor PHAR");
}

$classLoader = new pocketmine\thread\ThreadSafeClassLoader();
if(!$classLoader->register(true)){
	throw new RuntimeException("Could not register Axolotl-MP's plugin class loader");
}
$loader = new pocketmine\plugin\PharPluginLoader($classLoader);
$description = $loader->getPluginDescription($artifactPath);
if($description === null || $description->getName() !== "NetherReactor"){
	throw new RuntimeException("The PHAR does not contain NetherReactor plugin metadata");
}
$loader->loadPlugin($loader->getAccessProtocol() . $artifactPath);
$mainClass = $description->getMain();
if(!class_exists($mainClass)){
	throw new RuntimeException("Axolotl-MP could not load the plugin main class from the PHAR");
}
$mainFile = (new ReflectionClass($mainClass))->getFileName();
if(!is_string($mainFile) || !str_starts_with($mainFile, "phar://")){
	throw new RuntimeException("Axolotl-MP did not load the plugin main class from the PHAR");
}

$phar = new Phar($artifactPath);
$requiredEntries = [
	"plugin.yml",
	"src/IvanCraft623/NetherReactor/block/NetherReactorContent.php",
	"resources/NetherReactor Pack/manifest.json",
	"resources/NetherReactor Pack/textures/blocks/nether_reactor.png",
	"META-INF/virions/ResourcePackManager/LICENSE"
];
foreach($requiredEntries as $entry){
	if(!$phar->offsetExists($entry)){
		throw new RuntimeException("The plugin PHAR is missing required entry $entry");
	}
}
$hasShadedVirion = false;
foreach(new RecursiveIteratorIterator($phar) as $entry){
	if(!$entry instanceof SplFileInfo){
		continue;
	}
	$entryPath = $entry->getPathname();
	if(str_ends_with($entryPath, "ResourcePackManager.php") && str_contains($entryPath, "_DevTools/ResourcePackManager_")){
		$hasShadedVirion = true;
		break;
	}
}
if(!$hasShadedVirion){
	throw new RuntimeException("The plugin PHAR does not contain the shaded ResourcePackManager virion");
}
if($phar->offsetExists("resources/NetherReactor Pack/textures/entity/zombie_pigman.png")){
	throw new RuntimeException("The plugin PHAR must not redistribute the unlicensed vanilla-derived zombie pigman texture");
}

fwrite(STDOUT, "Axolotl-MP loaded NetherReactor from the PHAR with its resource pack and shaded virion.\n");
