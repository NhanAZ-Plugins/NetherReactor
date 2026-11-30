<?php

declare(strict_types=1);

namespace IvanCraft623\NetherReactor\Tests\Integration;

use AxolotlBucketLabs\Customies\registry\BlockRegistry;
use AxolotlBucketLabs\Customies\registry\EntityRegistry;
use AxolotlBucketLabs\Customies\registry\ItemRegistry;
use AxolotlBucketLabs\Customies\Tests\Integration\ConsumerIntegrationFixture;
use IvanCraft623\NetherReactor\block\NetherReactor as ReactorBlock;
use IvanCraft623\NetherReactor\block\NetherReactorContent;
use IvanCraft623\NetherReactor\block\NetherReactorType;
use IvanCraft623\NetherReactor\entity\ExtraEntityRegisterHelper;
use pocketmine\crafting\CraftingManager;
use pocketmine\crafting\CraftingGrid;
use pocketmine\crafting\ExactRecipeIngredient;
use pocketmine\crafting\ShapedRecipe;
use pocketmine\item\VanillaItems;
use RuntimeException;

final class NetherReactorFixture implements ConsumerIntegrationFixture{
	public function register(ItemRegistry $items, BlockRegistry $blocks, EntityRegistry $entities) : array{
		$craftingManager = new CraftingManager();
		NetherReactorContent::register($blocks, $craftingManager);
		ExtraEntityRegisterHelper::init($entities);

		$block = $blocks->get(ReactorBlock::IDENTIFIER);
		if(!$block instanceof ReactorBlock){
			throw new RuntimeException("Customies returned an unexpected nether reactor block class");
		}
		$states = iterator_to_array($block->generateStatePermutations());
		if(count($states) !== 3){
			throw new RuntimeException("Nether reactor must register exactly three block states");
		}
		if(array_map(static fn(ReactorBlock $state) : string => $state->getType()->name(), $states) !== ["inactive", "active", "used"]){
			throw new RuntimeException("Nether reactor states do not match the client state order");
		}

		$recipes = $craftingManager->getCraftingRecipeIndex();
		if(count($recipes) !== 1 || !$recipes[0] instanceof ShapedRecipe){
			throw new RuntimeException("NetherReactor must register one shaped core recipe");
		}
		$recipe = $recipes[0];
		$grid = new class(CraftingGrid::SIZE_BIG) extends CraftingGrid{};
		foreach($recipe->getShape() as $y => $row){
			for($x = 0; $x < strlen($row); ++$x){
				$ingredient = $recipe->getIngredient($x, $y);
				if($ingredient instanceof ExactRecipeIngredient){
					$grid->setItem($y * CraftingGrid::SIZE_BIG + $x, $ingredient->getItem());
				}elseif($ingredient !== null){
					throw new RuntimeException("NetherReactor recipe uses an unsupported ingredient type");
				}
			}
		}
		$matched = $craftingManager->matchRecipe($grid, $recipe->getResults());
		if($matched === null || $matched->getResultsFor($grid)[0]->getTypeId() !== $block->asItem()->getTypeId()){
			throw new RuntimeException("Axolotl-MP did not match the nether reactor core recipe");
		}

		return ["netherreactor:zombie_pigman"];
	}
}

return new NetherReactorFixture();
