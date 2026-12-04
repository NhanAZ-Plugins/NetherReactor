<?php

/*
 *   _   _      _   _               _____                 _
 *  | \ | |    | | | |             |  __ \               | |
 *  |  \| | ___| |_| |__   ___ _ __| |__) |___  __ _  ___| |_ ___  _ __
 *  | . ` |/ _ \ __| '_ \ / _ \ '__|  _  // _ \/ _` |/ __| __/ _ \| '__|
 *  | |\  |  __/ |_| | | |  __/ |  | | \ \  __/ (_| | (__| || (_) | |
 *  |_| \_|\___|\__|_| |_|\___|_|  |_|  \_\___|\__,_|\___|\__\___/|_|
 *
 * An Axolotl-PM plugin that implements the nether reactor.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace IvanCraft623\NetherReactor\entity;

use AxolotlBucketLabs\Customies\Entity\EntityDefinition;
use AxolotlBucketLabs\Customies\Registry\EntityRegistry;
use pocketmine\entity\EntityDataHelper;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\world\World;

final class ExtraEntityRegisterHelper{

	public static function init(EntityRegistry $entities) : void{
		$identifier = "netherreactor:zombie_pigman";
		$entities->register(new EntityDefinition(
			identifier: $identifier,
			className: Pigman::class,
			factory: static fn(World $world, CompoundTag $nbt) : Pigman => new Pigman(EntityDataHelper::parseLocation($nbt, $world), $nbt),
			saveNames: [$identifier]
		));
	}
}
