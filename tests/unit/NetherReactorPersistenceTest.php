<?php

declare(strict_types=1);

namespace IvanCraft623\NetherReactor\Tests\Unit;

use IvanCraft623\NetherReactor\block\tile\NetherReactor;
use PHPUnit\Framework\TestCase;
use pocketmine\nbt\tag\CompoundTag;
use ReflectionClass;

final class NetherReactorPersistenceTest extends TestCase{
	public function testProgressSurvivesTileSaveAndLoad() : void{
		$tile = self::newDetachedTile();
		$progressProperty = new \ReflectionProperty(NetherReactor::class, "progress");
		$progressProperty->setValue($tile, 37);

		$nbt = CompoundTag::create();
		$writeSaveData = new \ReflectionMethod(NetherReactor::class, "writeSaveData");
		$writeSaveData->invoke($tile, $nbt);

		$restoredTile = self::newDetachedTile();
		$restoredTile->readSaveData($nbt);

		self::assertSame(37, $nbt->getShort("Progress", -1));
		self::assertSame(37, $progressProperty->getValue($restoredTile));
	}

	private static function newDetachedTile() : NetherReactor{
		$tile = (new ReflectionClass(NetherReactor::class))->newInstanceWithoutConstructor();
		if(!$tile instanceof NetherReactor){
			throw new \LogicException("Reflection returned an unexpected tile class");
		}
		$tile->closed = true;

		return $tile;
	}
}
