<?php

declare(strict_types=1);

use AxolotlBucketLabs\Customies\Customies;
use BedrockDebugProxy\GolemAgent\Agent;
use Golem\Golem;
use IvanCraft623\NetherReactor\NetherReactor as NetherReactorPlugin;
use IvanCraft623\NetherReactor\block\NetherReactor as ReactorBlock;
use IvanCraft623\NetherReactor\block\NetherReactorType;
use IvanCraft623\NetherReactor\block\tile\NetherReactor as ReactorTile;
use IvanCraft623\NetherReactor\structure\NetherReactorStructure;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\player\GameMode;
use pocketmine\resourcepacks\ResourcePack;
use pocketmine\Server;
use pocketmine\block\tile\Tile;
use pocketmine\world\Position;

$readProgress = static function(?Tile $tile) : int{
	if(!$tile instanceof ReactorTile){
		throw new RuntimeException("Nether Reactor tile is missing");
	}
	$value = (new ReflectionProperty(ReactorTile::class, "progress"))->getValue($tile);
	if(!is_int($value)){
		throw new RuntimeException("Nether Reactor progress has an unexpected value");
	}
	return $value;
};

/** @param array<string, mixed> $params */
return static function(Agent $agent, array $params) use ($readProgress) : Generator{
	$phase = $params["phase"] ?? null;
	if(!is_string($phase) || !in_array($phase, ["activate", "resume"], true)){
		throw new InvalidArgumentException("phase must be activate or resume");
	}

	$server = Server::getInstance();
	$customies = $server->getPluginManager()->getPlugin("Customies");
	$plugin = $server->getPluginManager()->getPlugin("NetherReactor");
	if(!$customies instanceof Customies || !$plugin instanceof NetherReactorPlugin || !$plugin->isEnabled()){
		throw new RuntimeException("Customies and NetherReactor must be enabled");
	}

	$block = $customies->getBlocks()->get(ReactorBlock::IDENTIFIER);
	if(!$block instanceof ReactorBlock || count(iterator_to_array($block->generateStatePermutations())) !== 3){
		throw new RuntimeException("Nether Reactor must register exactly three block states");
	}
	$packIds = array_map(static fn(ResourcePack $pack) : string => strtolower($pack->getPackId()), $server->getResourcePackManager()->getResourceStack());
	if(!in_array("ca9d9458-1973-4669-a7cb-9e6c2d4852b2", $packIds, true)){
		throw new RuntimeException("NetherReactor resource pack was not registered");
	}

	$golemName = "Reactor" . bin2hex(random_bytes(4));
	$golemResult = yield $agent->dispatch(["op" => "spawn", "args" => ["name" => $golemName]]);
	if(!$golemResult instanceof Golem){
		throw new RuntimeException("Golem did not return the spawned test player");
	}
	$golemResult->gamemode(GameMode::SURVIVAL());
	$world = $server->getWorldManager()->getDefaultWorld() ?? throw new RuntimeException("Default world is unavailable");
	$positionFile = $agent->getDataFolder() . "nether-reactor-position.json";

	if($phase === "activate"){
		$origin = $golemResult->position();
		$corePosition = new Position((int) floor($origin->x) + 5, (int) floor($origin->y) - 1, (int) floor($origin->z), $world);
		$world->setBlock($corePosition, VanillaBlocks::AIR());
		$structure = NetherReactorStructure::getInstance();
		foreach($structure->getPatternLayers() as $layer){
			foreach($layer->getBlocks() as $offset){
				$world->setBlock($corePosition->addVector($offset), $layer->getMaterial());
			}
		}
		if(!$structure->isValidPattern($corePosition)){
			throw new RuntimeException("Test world does not satisfy the configured reactor pattern");
		}
		$world->setBlock($corePosition, (clone $block)->setType(NetherReactorType::INACTIVE()));
		$golemResult->teleport(new Vector3($corePosition->x + 2, $corePosition->y, $corePosition->z + 2));
		$golemResult->deny("netherreactor.core.activation");
		$golemResult->interactBlock($corePosition);
		$deniedBlock = $world->getBlock($corePosition);
		if(!$deniedBlock instanceof ReactorBlock || !$deniedBlock->getType()->equals(NetherReactorType::INACTIVE())){
			throw new RuntimeException("A player without activation permission changed the reactor");
		}

		$golemResult->grant("netherreactor.core.activation");
		$golemResult->interactBlock($corePosition);
		$tile = $world->getTile($corePosition);
		$activeBlock = $world->getBlock($corePosition);
		if(!$activeBlock instanceof ReactorBlock || !$activeBlock->getType()->equals(NetherReactorType::ACTIVE()) || !$tile instanceof ReactorTile || !$tile->isRunning()){
			throw new RuntimeException("Permitted interaction did not activate the reactor and its tile");
		}
		$positionData = ["x" => (int) $corePosition->x, "y" => (int) $corePosition->y, "z" => (int) $corePosition->z];
		if(file_put_contents($positionFile, json_encode($positionData, JSON_THROW_ON_ERROR)) === false){
			throw new RuntimeException("Could not save the reactor position for the restart phase");
		}

		yield $agent->dispatch(["op" => "wait", "args" => ["ticks" => 320]]);
		$progress = $readProgress($world->getTile($corePosition));
		if($progress < 200){
			throw new RuntimeException("Reactor progress did not reach its first loot round");
		}
		if(!$world->save(true)){
			throw new RuntimeException("Could not flush reactor block and tile data before restart");
		}
		$agent->dispatch(["op" => "reset"]);

		return ["phase" => $phase, "states" => 3, "resource_pack" => true, "permission_denied" => true, "activation" => true, "progress_before_restart" => $progress];
	}

	$content = file_get_contents($positionFile);
	if($content === false){
		throw new RuntimeException("Activate phase must run before resume phase");
	}
	$positionData = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
	if(!is_array($positionData) || !isset($positionData["x"], $positionData["y"], $positionData["z"]) || !is_int($positionData["x"]) || !is_int($positionData["y"]) || !is_int($positionData["z"])){
		throw new RuntimeException("Saved reactor position is invalid");
	}
	$corePosition = new Position($positionData["x"], $positionData["y"], $positionData["z"], $world);
	$tile = $world->getTile($corePosition);
	$reactorBlock = $world->getBlock($corePosition);
	if(!$tile instanceof ReactorTile || !$tile->isRunning() || !$reactorBlock instanceof ReactorBlock || !$reactorBlock->getType()->equals(NetherReactorType::ACTIVE())){
		$blockState = $reactorBlock instanceof ReactorBlock ? $reactorBlock->getType()->name() : $reactorBlock->getName();
		$tileState = $tile instanceof ReactorTile ? "running=" . (int) $tile->isRunning() . ",finished=" . (int) $tile->isFinished() . ",progress=" . $readProgress($tile) : "missing";
		throw new RuntimeException("Reactor restart state mismatch: block=$blockState, tile=$tileState");
	}
	$progressBeforeResume = $readProgress($tile);
	if($progressBeforeResume < 200){
		throw new RuntimeException("Saved reactor progress is below the first completed loot round");
	}

	yield $agent->dispatch(["op" => "wait", "args" => ["ticks" => 700]]);
	$finishedTile = $world->getTile($corePosition);
	$finishedBlock = $world->getBlock($corePosition);
	if(!$finishedTile instanceof ReactorTile || !$finishedTile->isFinished() || !$finishedBlock instanceof ReactorBlock || !$finishedBlock->getType()->equals(NetherReactorType::USED())){
		throw new RuntimeException("Reactor did not finish and transition to its used state");
	}
	$agent->dispatch(["op" => "reset"]);

	return ["phase" => $phase, "progress_restored" => $progressBeforeResume, "finished" => true, "used_state" => true];
};
