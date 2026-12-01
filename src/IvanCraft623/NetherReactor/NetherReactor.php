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

namespace IvanCraft623\NetherReactor;

use AxolotlBucketLabs\Customies\Customies as CustomiesPlugin;
use AxolotlBucketLabs\ResourcePackManager\ResourcePackManager;
use IvanCraft623\NetherReactor\block\NetherReactor as ReactorBlock;
use IvanCraft623\NetherReactor\block\NetherReactorContent;
use IvanCraft623\NetherReactor\block\NetherReactorType;
use IvanCraft623\MobPlugin\MobPlugin;

use IvanCraft623\NetherReactor\entity\ExtraEntityRegisterHelper;
use IvanCraft623\NetherReactor\structure\NetherReactorStructure;

use pocketmine\plugin\PluginBase;
use pocketmine\plugin\DisablePluginException;
use pocketmine\plugin\PluginException;
use pocketmine\utils\SingletonTrait;

use function class_exists;

class NetherReactor extends PluginBase {
	use SingletonTrait;

	private CustomiesPlugin $customies;

	private static bool $mobPluginDetected = false;

	public static function isMobPluginDetected() : bool{
		return self::$mobPluginDetected;
	}

	public function onEnable() : void {
		$resourcePackManager = $this->getServer()->getResourcePackManager();
		if(!ResourcePackManager::compileAndRegister($this, forceRequired: $resourcePackManager->resourcePacksRequired())){
			throw new DisablePluginException();
		}
		self::setInstance($this);
		$this->getLogger()->debug('Resource pack installed');

		self::$mobPluginDetected = class_exists(MobPlugin::class);
		if (!self::$mobPluginDetected) {
			$this->getLogger()->error('Missing dependency: IvanCraft623/MobPlugin, some features will not be available');
		}

		$customies = $this->getServer()->getPluginManager()->getPlugin("Customies");
		if(!$customies instanceof CustomiesPlugin){
			throw new PluginException("Customies is required to register the nether reactor content");
		}
		$this->customies = $customies;
		NetherReactorContent::register($customies->getBlocks(), $this->getServer()->getCraftingManager());
		NetherReactorStructure::getInstance();

		if (self::$mobPluginDetected) {
			ExtraEntityRegisterHelper::init($customies->getEntities());
		}
	}

	public function getNetherReactorBlock(NetherReactorType $type) : ReactorBlock{
		$block = $this->customies->getBlocks()->get(ReactorBlock::IDENTIFIER);
		if(!$block instanceof ReactorBlock){
			throw new \LogicException("The registered nether reactor has an unexpected block class");
		}
		return $block->setType($type);
	}

	public function onDisable() : void{
		ResourcePackManager::unregister($this);
		$this->getLogger()->debug('Resource pack uninstalled');
	}
}
