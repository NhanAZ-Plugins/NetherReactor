<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$packRoot = $root . DIRECTORY_SEPARATOR . "resources" . DIRECTORY_SEPARATOR . "NetherReactor Pack";

/** @return array<string, mixed> */
$readObject = static function(string $path) : array{
	$content = file_get_contents($path);
	if($content === false){
		throw new RuntimeException("Could not read JSON file: $path");
	}
	$data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
	if(!is_array($data) || array_is_list($data)){
		throw new RuntimeException("Expected a JSON object in $path");
	}
	return $data;
};

$jsonFiles = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($packRoot, RecursiveDirectoryIterator::SKIP_DOTS));
foreach($iterator as $file){
	if(!$file instanceof SplFileInfo || !$file->isFile() || !str_ends_with(strtolower($file->getFilename()), ".json")){
		continue;
	}
	$readObject($file->getPathname());
	$jsonFiles[] = $file->getPathname();
}

$manifest = $readObject($packRoot . DIRECTORY_SEPARATOR . "manifest.json");
$header = $manifest["header"] ?? null;
$modules = $manifest["modules"] ?? null;
if(!is_array($header) || !is_array($modules) || !isset($header["uuid"]) || !is_string($header["uuid"]) || !isset($modules[0]) || !is_array($modules[0]) || !isset($modules[0]["uuid"]) || !is_string($modules[0]["uuid"])){
	throw new RuntimeException("Resource pack manifest is missing its header or resource module UUID");
}
$uuids = [$header["uuid"], $modules[0]["uuid"]];
foreach($uuids as $uuid){
	if(preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid) !== 1){
		throw new RuntimeException("Invalid resource pack UUID: $uuid");
	}
}
if($uuids[0] === $uuids[1]){
	throw new RuntimeException("Resource pack header and module UUIDs must be unique");
}

$atlas = $readObject($packRoot . DIRECTORY_SEPARATOR . "textures" . DIRECTORY_SEPARATOR . "terrain_texture.json");
$textureData = $atlas["texture_data"] ?? null;
if(!is_array($textureData)){
	throw new RuntimeException("Texture atlas does not define texture_data");
}
$requiredTextures = ["nether_reactor_inactive", "nether_reactor_active", "nether_reactor_used"];
foreach($requiredTextures as $name){
	$entry = $textureData[$name] ?? null;
	if(!is_array($entry) || !isset($entry["textures"]) || !is_string($entry["textures"])){
		throw new RuntimeException("Texture atlas is missing $name");
	}
	$relative = str_replace("/", DIRECTORY_SEPARATOR, $entry["textures"]);
	if(str_contains($relative, "..")){
		throw new RuntimeException("Texture atlas path escapes the pack: $relative");
	}
	$texturePath = $packRoot . DIRECTORY_SEPARATOR . $relative . ".png";
	$signature = is_file($texturePath) ? file_get_contents($texturePath, false, null, 0, 8) : false;
	if($signature === false || !hash_equals("\x89PNG\r\n\x1a\n", $signature)){
		throw new RuntimeException("Texture atlas entry $name does not reference a PNG image");
	}
}

$blocks = $readObject($packRoot . DIRECTORY_SEPARATOR . "blocks.json");
if(!array_key_exists("ivancraft623:nether_reactor_core", $blocks)){
	throw new RuntimeException("Resource pack is missing the Nether Reactor block definition");
}

$entityFile = $readObject($packRoot . DIRECTORY_SEPARATOR . "entity" . DIRECTORY_SEPARATOR . "zombie_pigman.entity.json");
$entityRoot = $entityFile["minecraft:client_entity"] ?? null;
$entityDescription = is_array($entityRoot) ? ($entityRoot["description"] ?? null) : null;
if(!is_array($entityDescription) || ($entityDescription["identifier"] ?? null) !== "netherreactor:zombie_pigman"){
	throw new RuntimeException("Client entity identifier does not match the plugin entity identifier");
}
$textures = $entityDescription["textures"] ?? null;
if(!is_array($textures) || ($textures["default"] ?? null) !== "textures/entity/nether_reactor_guardian"){
	throw new RuntimeException("Client entity must use the licensed Nether Reactor Guardian texture");
}
$entityTexture = $packRoot . DIRECTORY_SEPARATOR . "textures" . DIRECTORY_SEPARATOR . "entity" . DIRECTORY_SEPARATOR . "nether_reactor_guardian.png";
$entityTextureSignature = is_file($entityTexture) ? file_get_contents($entityTexture, false, null, 0, 8) : false;
if($entityTextureSignature === false || !hash_equals("\x89PNG\r\n\x1a\n", $entityTextureSignature)){
	throw new RuntimeException("Client entity does not have its PNG texture");
}

$geometryIds = [];
foreach(glob($packRoot . DIRECTORY_SEPARATOR . "models" . DIRECTORY_SEPARATOR . "entity" . DIRECTORY_SEPARATOR . "*.json") ?: [] as $geometryFile){
	$geometry = $readObject($geometryFile);
	$entries = $geometry["minecraft:geometry"] ?? null;
	if(is_array($entries)){
		foreach($entries as $entry){
			$description = is_array($entry) ? ($entry["description"] ?? null) : null;
			$identifier = is_array($description) ? ($description["identifier"] ?? null) : null;
			if(is_string($identifier) && str_starts_with($identifier, "geometry.")){
				$geometryIds[$identifier] = true;
			}
		}
	}else{
		foreach(array_keys($geometry) as $identifier){
			if(str_starts_with($identifier, "geometry.")){
				$geometryIds[$identifier] = true;
			}
		}
	}
}
$geometryMap = $entityDescription["geometry"] ?? null;
if(!is_array($geometryMap)){
	throw new RuntimeException("Client entity does not define its geometry map");
}
foreach($geometryMap as $identifier){
	if(!is_string($identifier) || !isset($geometryIds[$identifier])){
		throw new RuntimeException("Client entity references an unknown local geometry");
	}
}
if(($geometryMap["default"] ?? null) !== "geometry.robot"){
	throw new RuntimeException("Client entity must use the licensed sample geometry");
}

$animationData = $readObject($packRoot . DIRECTORY_SEPARATOR . "animations" . DIRECTORY_SEPARATOR . "nether_reactor_guardian.animation.json");
$animations = $animationData["animations"] ?? null;
$entityAnimations = $entityDescription["animations"] ?? null;
if(!is_array($animations) || !is_array($entityAnimations) || ($entityAnimations["drive"] ?? null) !== "animation.robot.drive" || !isset($animations["animation.robot.drive"])){
	throw new RuntimeException("Client entity animation references do not resolve to the local sample animation");
}

$controllerIds = [];
foreach(glob($packRoot . DIRECTORY_SEPARATOR . "render_controllers" . DIRECTORY_SEPARATOR . "*.json") ?: [] as $controllerFile){
	$controllerData = $readObject($controllerFile);
	$controllers = $controllerData["render_controllers"] ?? null;
	if(!is_array($controllers)){
		throw new RuntimeException("Render controller file has no render_controllers map");
	}
	foreach(array_keys($controllers) as $identifier){
		$controllerIds[$identifier] = true;
	}
}
$entityControllers = $entityDescription["render_controllers"] ?? null;
if(!is_array($entityControllers)){
	throw new RuntimeException("Client entity does not define render controllers");
}
foreach($entityControllers as $identifier){
	if(!is_string($identifier) || !isset($controllerIds[$identifier])){
		throw new RuntimeException("Client entity references an unknown local render controller");
	}
}
if(($entityControllers[0] ?? null) !== "controller.render.nether_reactor_guardian"){
	throw new RuntimeException("Client entity must use the local Nether Reactor Guardian render controller");
}

$licensePath = $packRoot . DIRECTORY_SEPARATOR . "LICENSES" . DIRECTORY_SEPARATOR . "Microsoft-Minecraft-Samples-MIT.txt";
if(!is_file($licensePath) || !str_contains((string) file_get_contents($licensePath), "MIT License")){
	throw new RuntimeException("The Microsoft Minecraft Samples license notice is missing");
}
$pngFiles = glob($packRoot . DIRECTORY_SEPARATOR . "textures" . DIRECTORY_SEPARATOR . "blocks" . DIRECTORY_SEPARATOR . "*.png") ?: [];
$pngFiles[] = $entityTexture;
if(count($pngFiles) !== 4 || is_file($packRoot . DIRECTORY_SEPARATOR . "pack_icon.png") || is_file($packRoot . DIRECTORY_SEPARATOR . "textures" . DIRECTORY_SEPARATOR . "entity" . DIRECTORY_SEPARATOR . "zombie_pigman.png")){
	throw new RuntimeException("Resource pack contains unexpected artwork without recorded asset provenance");
}

fwrite(STDOUT, sprintf("Validated %d resource-pack JSON files, manifest UUIDs, block textures, and entity references.\n", count($jsonFiles)));
