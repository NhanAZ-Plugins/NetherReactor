<?php

declare(strict_types=1);

namespace IvanCraft623\NetherReactor\block;

use AxolotlBucketLabs\Customies\Block\BlockDefinition;
use AxolotlBucketLabs\Customies\Block\BlockPalette;
use AxolotlBucketLabs\Customies\Crafting\ShapedRecipeFactory;
use AxolotlBucketLabs\Customies\Item\CreativeInventoryInfo;
use AxolotlBucketLabs\Customies\Registry\BlockRegistry;
use IvanCraft623\NetherReactor\block\tile\NetherReactor as ReactorTile;
use pocketmine\block\Block;
use pocketmine\block\BlockIdentifier;
use pocketmine\crafting\CraftingManager;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\block\convert\BlockStateReader;
use pocketmine\inventory\CreativeCategory;
use pocketmine\item\StringToItemParser;
use pocketmine\item\VanillaItems;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;

final class NetherReactorContent{
	public static function register(BlockRegistry $blocks, CraftingManager $craftingManager) : void{
		$states = [
			self::blockState(NetherReactorType::INACTIVE()),
			self::blockState(NetherReactorType::ACTIVE()),
			self::blockState(NetherReactorType::USED())
		];

		$blocks->register(new BlockDefinition(
			identifier: NetherReactor::IDENTIFIER,
			factory: static fn(int $typeId) : NetherReactor => new NetherReactor(new BlockIdentifier($typeId, ReactorTile::class), NetherReactorType::INACTIVE()),
			palette: BlockPalette::fromNbt(self::paletteData()),
			serializeState: static function(Block $block) : BlockStateData{
				if(!$block instanceof NetherReactor){
					throw new \LogicException("The nether reactor serializer received the wrong block class");
				}
				return $block->toBlockStateData();
			},
			deserializeState: static fn(int $typeId, BlockStateReader $state) : NetherReactor => NetherReactor::fromBlockStateData($typeId, $state),
			clientStateOrder: $states,
			creativeInfo: new CreativeInventoryInfo(category: CreativeCategory::CONSTRUCTION)
		));

		\pocketmine\block\tile\TileFactory::getInstance()->register(ReactorTile::class, ["NetherReactor", "minecraft:netherreactor"]);
		self::registerParserAliases($blocks);
		self::registerRecipe($blocks, $craftingManager);
	}

	private static function blockState(NetherReactorType $type) : BlockStateData{
		return BlockStateData::current(NetherReactor::IDENTIFIER, [NetherReactor::STATE_PROPERTY => new StringTag($type->name())]);
	}

	private static function paletteData() : CompoundTag{
		$permutations = [];
		foreach(NetherReactorType::getAll() as $type){
			$permutations[] = CompoundTag::create()
				->setString("condition", "query.block_property('" . NetherReactor::STATE_PROPERTY . "') == '" . $type->name() . "'")
				->setTag("components", CompoundTag::create()
					->setTag("minecraft:material_instances", CompoundTag::create()
						->setTag("mappings", CompoundTag::create())
						->setTag("materials", CompoundTag::create()
							->setTag("*", CompoundTag::create()
								->setByte("ambient_occlusion", 1)
								->setByte("face_dimming", 1)
								->setString("render_method", "opaque")
								->setString("texture", "nether_reactor_" . $type->name())
							)
						)
					)
					->setTag("minecraft:unit_cube", CompoundTag::create())
				);
		}

		return CompoundTag::create()
			->setTag("components", CompoundTag::create()->setTag("minecraft:on_player_placing", CompoundTag::create()))
			->setTag("properties", new ListTag([
				CompoundTag::create()
					->setString("name", NetherReactor::STATE_PROPERTY)
					->setTag("enum", new ListTag([
						new StringTag("inactive"),
						new StringTag("active"),
						new StringTag("used")
					]))
			]))
			->setTag("permutations", new ListTag($permutations));
	}

	private static function registerParserAliases(BlockRegistry $blocks) : void{
		$parser = StringToItemParser::getInstance();
		$parser->registerBlock("inactive_netherreactor", static fn() : Block => self::block($blocks, NetherReactorType::INACTIVE()));
		$parser->registerBlock("active_netherreactor", static fn() : Block => self::block($blocks, NetherReactorType::ACTIVE()));
		$parser->registerBlock("used_netherreactor", static fn() : Block => self::block($blocks, NetherReactorType::USED()));
	}

	private static function block(BlockRegistry $blocks, NetherReactorType $type) : NetherReactor{
		$block = $blocks->get(NetherReactor::IDENTIFIER);
		if(!$block instanceof NetherReactor){
			throw new \LogicException("The registered nether reactor has an unexpected block class");
		}
		return $block->setType($type);
	}

	private static function registerRecipe(BlockRegistry $blocks, CraftingManager $craftingManager) : void{
		$craftingManager->registerShapedRecipe(ShapedRecipeFactory::fromGrid([
			[VanillaItems::IRON_INGOT(), VanillaItems::DIAMOND(), VanillaItems::IRON_INGOT()],
			[VanillaItems::IRON_INGOT(), VanillaItems::DIAMOND(), VanillaItems::IRON_INGOT()],
			[VanillaItems::IRON_INGOT(), VanillaItems::DIAMOND(), VanillaItems::IRON_INGOT()]
		], [$blocks->get(NetherReactor::IDENTIFIER)->asItem()]));
	}
}
