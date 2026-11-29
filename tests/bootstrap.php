<?php

declare(strict_types=1);

$axolotlRoot = getenv("AXOLOTL_POCKETMINE_ROOT");
if(!is_string($axolotlRoot) || $axolotlRoot === ""){
	throw new RuntimeException("Set AXOLOTL_POCKETMINE_ROOT to an Axolotl-MP source checkout.");
}
require_once $axolotlRoot . "/vendor/autoload.php";

spl_autoload_register(static function(string $class) : void{
	$prefix = "IvanCraft623\\NetherReactor\\";
	if(str_starts_with($class, $prefix)){
		$file = dirname(__DIR__) . "/src/IvanCraft623/NetherReactor/" . substr($class, strlen($prefix)) . ".php";
		$file = str_replace("\\", "/", $file);
		if(is_file($file)){
			require_once $file;
		}
	}
});
