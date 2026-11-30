<?php

declare(strict_types=1);

namespace IvanCraft623\NetherReactor\Tests\Unit;

use IvanCraft623\NetherReactor\block\NetherReactor;
use IvanCraft623\NetherReactor\block\NetherReactorType;
use IvanCraft623\NetherReactor\block\tile\NetherReactor as ReactorTile;
use PHPUnit\Framework\TestCase;
use pocketmine\block\BlockIdentifier;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\block\convert\BlockStateReader;
use pocketmine\data\runtime\InvalidSerializedRuntimeDataException;
use pocketmine\data\runtime\RuntimeDataReader;
use pocketmine\nbt\tag\StringTag;

final class NetherReactorBlockStateTest extends TestCase{
	public function testThreeBlockStatesRoundTripWithoutUnusedRuntimeState() : void{
		$block = self::newBlock();
		$states = iterator_to_array($block->generateStatePermutations());

		self::assertCount(3, $states);
		self::assertSame(["inactive", "active", "used"], array_map(static fn(NetherReactor $state) : string => $state->getType()->name(), $states));
		self::assertCount(3, array_unique(array_map(static fn(NetherReactor $state) : int => $state->getStateId(), $states)));

		foreach($states as $state){
			$restored = NetherReactor::fromBlockStateData($block->getTypeId(), new BlockStateReader($state->toBlockStateData()));
			self::assertSame($state->getType(), $restored->getType());
		}
	}

	public function testUnknownPersistedStateIsRejected() : void{
		$data = BlockStateData::current(NetherReactor::IDENTIFIER, [NetherReactor::STATE_PROPERTY => new StringTag("unknown")]);

		$this->expectException(InvalidSerializedRuntimeDataException::class);
		NetherReactor::fromBlockStateData(self::newBlock()->getTypeId(), new BlockStateReader($data));
	}

	public function testUnusedTwoBitValueIsRejected() : void{
		$reader = new RuntimeDataReader(2, 3);

		$this->expectException(InvalidSerializedRuntimeDataException::class);
		self::newBlock()->describeBlockItemState($reader);
	}

	private static function newBlock() : NetherReactor{
		return new NetherReactor(new BlockIdentifier(4000, ReactorTile::class), NetherReactorType::INACTIVE());
	}
}
