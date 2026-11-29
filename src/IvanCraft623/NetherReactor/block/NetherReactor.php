<?php

/*
 *   _   _      _   _               _____                 _
 *  | \ | |    | | | |             |  __ \               | |
 *  |  \| | ___| |_| |__   ___ _ __| |__) |___  __ _  ___| |_ ___  _ __
 *  | . ` |/ _ \ __| '_ \ / _ \ '__|  _  // _ \/ _` |/ __| __/ _ \| '__|
 *  | |\  |  __/ |_| | | |  __/ |  | | \ \  __/ (_| | (__| || (_) | |
 *  |_| \_|\___|\__|_| |_|\___|_|  |_|  \_\___|\__,_|\___|\__\___/|_|
 *
 * A PocketMine-MP plugin that implements the nether reactor.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace IvanCraft623\NetherReactor\block;

use IvanCraft623\NetherReactor\block\tile\NetherReactor as ReactorTile;
use IvanCraft623\NetherReactor\lang\KnownTranslationFactory;
use IvanCraft623\NetherReactor\NetherReactor as Plugin;
use IvanCraft623\NetherReactor\structure\NetherReactorStructure;
use Generator;
use pocketmine\block\BlockBreakInfo;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockTypeInfo;
use pocketmine\block\NetherReactor as PMNetherReactor;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\block\convert\BlockStateReader;
use pocketmine\data\runtime\InvalidSerializedRuntimeDataException;
use pocketmine\data\runtime\RuntimeDataDescriber;
use pocketmine\data\runtime\RuntimeDataReader;
use pocketmine\data\runtime\RuntimeDataWriter;
use pocketmine\item\Item;
use pocketmine\item\ToolTier;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\StringTag;
use pocketmine\player\Player;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\utils\TextFormat;

final class NetherReactor extends PMNetherReactor{
	public const IDENTIFIER = "ivancraft623:nether_reactor_core";
	public const STATE_PROPERTY = "ivancraft623:netherreactor_state";

	public function __construct(BlockIdentifier $idInfo, private NetherReactorType $type){
		parent::__construct($idInfo, "Nether Reactor Core", new BlockTypeInfo(BlockBreakInfo::pickaxe(3.0, ToolTier::WOOD())));
	}

	public function describeBlockItemState(RuntimeDataDescriber $describer) : void{
		if($describer instanceof RuntimeDataReader){
			$this->type = match($describer->readInt(2)){
				0 => NetherReactorType::INACTIVE(),
				1 => NetherReactorType::ACTIVE(),
				2 => NetherReactorType::USED(),
				default => throw new InvalidSerializedRuntimeDataException("Invalid serialized value for NetherReactorType")
			};
		}elseif($describer instanceof RuntimeDataWriter){
			$describer->writeInt(2, match($this->type){
				NetherReactorType::INACTIVE() => 0,
				NetherReactorType::ACTIVE() => 1,
				NetherReactorType::USED() => 2,
				default => throw new AssumptionFailedError("All NetherReactorType cases should be covered")
			});
		}else{
			$unused = 0;
			$describer->int(2, $unused);
		}
	}

	/** @return Generator<int, self, void, void> */
	public function generateStatePermutations() : Generator{
		foreach(NetherReactorType::getAll() as $type){
			$state = clone $this;
			$state->type = $type;
			yield $state;
		}
	}

	public function getType() : NetherReactorType{
		return $this->type;
	}

	/** @return $this */
	public function setType(NetherReactorType $type) : self{
		$this->type = $type;

		return $this;
	}

	public function toBlockStateData() : BlockStateData{
		return BlockStateData::current(self::IDENTIFIER, [self::STATE_PROPERTY => new StringTag($this->type->name())]);
	}

	public static function fromBlockStateData(int $typeId, BlockStateReader $state) : self{
		$type = match($state->readString(self::STATE_PROPERTY)){
			"inactive" => NetherReactorType::INACTIVE(),
			"active" => NetherReactorType::ACTIVE(),
			"used" => NetherReactorType::USED(),
			default => throw new InvalidSerializedRuntimeDataException("Unknown nether reactor state")
		};

		return new self(new BlockIdentifier($typeId, ReactorTile::class), $type);
	}

	public function getDropsForCompatibleTool(Item $item) : array{
		return [$this->asItem()];
	}

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		if(!$this->type->equals(NetherReactorType::INACTIVE())){
			return false;
		}
		if($player === null || !$player->hasFiniteResources()){
			return false;
		}

		if(!$player->hasPermission("netherreactor.core.activation")){
			$player->sendMessage(KnownTranslationFactory::netherreactor_no_permission()->prefix(TextFormat::RED));
			return false;
		}

		$structure = NetherReactorStructure::getInstance();
		if(!$structure->isValidPattern($this->position)){
			$player->sendMessage(KnownTranslationFactory::netherreactor_wrong_pattern()->prefix(TextFormat::GRAY));
			return false;
		}

		$world = $this->position->getWorld();
		if($this->position->y + $structure->getMaxBoundY() >= $world->getMaxY()){
			$player->sendMessage(KnownTranslationFactory::netherreactor_build_too_high()->prefix(TextFormat::GRAY));
			return false;
		}
		if($this->position->y + $structure->getMinBoundY() < $world->getMinY()){
			$player->sendMessage(KnownTranslationFactory::netherreactor_build_too_low()->prefix(TextFormat::GRAY));
			return false;
		}

		if(($tile = $world->getTile($this->position)) instanceof ReactorTile){
			$tile->initialize();
		}

		$structure->build($this->position);
		$world->setBlock($this->position, clone $this->setType(NetherReactorType::ACTIVE()));
		$player->sendMessage(KnownTranslationFactory::netherreactor_active()->prefix(TextFormat::YELLOW));

		return true;
	}

	public function onScheduledUpdate() : void{
		$world = $this->position->getWorld();
		$tile = $world->getTile($this->position);
		if($tile instanceof ReactorTile && $tile->onUpdate()){
			$world->scheduleDelayedBlockUpdate($this->position, 1);
		}
	}
}
