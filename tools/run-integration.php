<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$customiesRoot = getenv("CUSTOMIES_ROOT");
if($customiesRoot === false || trim($customiesRoot) === ""){
	$customiesRoot = dirname($root, 2) . DIRECTORY_SEPARATOR . "Customies";
}
$serverRoot = getenv("AXOLOTL_POCKETMINE_ROOT");
if($serverRoot === false || trim($serverRoot) === ""){
	throw new RuntimeException("Set AXOLOTL_POCKETMINE_ROOT to an unmodified official Axolotl-MP checkout with Composer dependencies installed");
}

$runner = $customiesRoot . DIRECTORY_SEPARATOR . "tests" . DIRECTORY_SEPARATOR . "integration" . DIRECTORY_SEPARATOR . "run.php";
if(!is_file($runner)){
	throw new RuntimeException("CUSTOMIES_ROOT must point to a Customies checkout with consumer integration support");
}

putenv("AXOLOTL_POCKETMINE_ROOT=$serverRoot");
putenv("CUSTOMIES_CONSUMER_AUTOLOAD=" . $root . DIRECTORY_SEPARATOR . "tools" . DIRECTORY_SEPARATOR . "bootstrap.php");
putenv("CUSTOMIES_CONSUMER_FIXTURE=" . $root . DIRECTORY_SEPARATOR . "tests" . DIRECTORY_SEPARATOR . "integration" . DIRECTORY_SEPARATOR . "NetherReactorFixture.php");
require $runner;
