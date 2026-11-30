<?php

declare(strict_types=1);

namespace IvanCraft623\NetherReactor\Tests\Golem;

use AxolotlBucketLabs\Customies\Customies;
use Golem\Attribute\FreshWorld;
use Golem\Golem;
use Golem\TestCase;
use IvanCraft623\NetherReactor\NetherReactor as NetherReactorPlugin;
use IvanCraft623\NetherReactor\block\NetherReactor as ReactorBlock;
use IvanCraft623\NetherReactor\block\NetherReactorType;
use IvanCraft623\NetherReactor\block\tile\NetherReactor as ReactorTile;
use IvanCraft623\NetherReactor\structure\NetherReactorStructure;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\ResourcePackStackPacket;
use pocketmine\network\mcpe\protocol\StartGamePacket;
use pocketmine\player\GameMode;
use pocketmine\world\Position;
use pocketmine\world\World;
use function array_map;
use function bin2hex;
use function floor;
use function in_array;
use function iterator_to_array;
use function random_bytes;

final class NetherReactorTest extends TestCase{
	#[FreshWorld]
	public function testPermissionGatedActivationAndCompletion() : \Generator{
		$customies = $this->plugin("Customies");
		$plugin = $this->plugin("NetherReactor");
		if(!$customies instanceof Customies || !$plugin instanceof NetherReactorPlugin){
			$this->fail("Customies and NetherReactor must be enabled");
		}

		$block = $customies->getBlocks()->get(ReactorBlock::IDENTIFIER);
		if(!$block instanceof ReactorBlock){
			$this->fail("Customies must register the Nether Reactor core");
		}
		$this->assertSame(
			["inactive", "active", "used"],
			array_map(static fn(ReactorBlock $state) : string => $state->getType()->name(), iterator_to_array($block->generateStatePermutations()))
		);

		$spawnedPlayer = yield $this->golem("Reactor" . bin2hex(random_bytes(4)));
		if(!$spawnedPlayer instanceof Golem){
			$this->fail("Golem must return the simulated player after login");
		}
		$player = $spawnedPlayer;
		$packets = $player->packets(ResourcePackStackPacket::class);
		$this->assertNotEmpty($packets, "Axolotl-MP must send the registered resource pack stack during login");
		$packIds = [];
		foreach($packets as $packet){
			foreach($packet->resourcePackStack as $entry){
				$packIds[] = $entry->getPackId();
			}
		}
		$this->assertContains("ca9d9458-1973-4669-a7cb-9e6c2d4852b2", $packIds);
		$startGamePackets = $player->packets(StartGamePacket::class);
		$this->assertNotEmpty($startGamePackets, "Axolotl-MP must send StartGame to the logged-in player");
		$startGame = $startGamePackets[0] ?? null;
		if(!$startGame instanceof StartGamePacket){
			$this->fail("The StartGame packet must be available after login");
		}
		$blockNames = [];
		foreach($startGame->blockPalette as $entry){
			$blockNames[] = $entry->getName();
		}
		$this->assertTrue(in_array(ReactorBlock::IDENTIFIER, $blockNames, true), "StartGame must include the custom reactor block palette entry");
		$player->gamemode(GameMode::SURVIVAL());
		$world = $this->world();
		$position = $this->placeValidCore($world, $block, $player->position());

		$player->teleport(new Vector3($position->x + 2, $position->y, $position->z + 2));
		$player->deny("netherreactor.core.activation");
		$player->interactBlock($position);
		yield $this->wait(1);
		$deniedBlock = $world->getBlock($position);
		if(!$deniedBlock instanceof ReactorBlock){
			$this->fail("Permission denial must preserve the reactor block");
		}
		$this->assertSame("inactive", $deniedBlock->getType()->name());

		$player->grant("netherreactor.core.activation");
		$player->interactBlock($position);
		yield $this->wait(1);
		$activeBlock = $world->getBlock($position);
		if(!$activeBlock instanceof ReactorBlock){
			$this->fail("Permitted activation must preserve the custom reactor block");
		}
		$this->assertSame("active", $activeBlock->getType()->name());
		$tile = $world->getTile($position);
		if(!$tile instanceof ReactorTile){
			$this->fail("The activated reactor must retain its block entity");
		}
		$this->assertTrue($tile->isRunning());

		yield $this->wait(ReactorTile::NETHER_REACTOR_DURATION + 2);
		$finishedTile = $world->getTile($position);
		$finishedBlock = $world->getBlock($position);
		if(!$finishedTile instanceof ReactorTile || !$finishedBlock instanceof ReactorBlock){
			$this->fail("The completed reactor must retain its block entity and block");
		}
		$this->assertTrue($finishedTile->isFinished());
		$this->assertSame("used", $finishedBlock->getType()->name());
	}

	private function placeValidCore(World $world, ReactorBlock $block, Vector3 $origin) : Position{
		$position = new Position((int) floor($origin->x) + 5, (int) floor($origin->y) - 1, (int) floor($origin->z), $world);
		$world->setBlock($position, VanillaBlocks::AIR());
		$structure = NetherReactorStructure::getInstance();
		foreach($structure->getPatternLayers() as $layer){
			foreach($layer->getBlocks() as $offset){
				$world->setBlock($position->addVector($offset), $layer->getMaterial());
			}
		}
		$this->assertTrue($structure->isValidPattern($position));
		$world->setBlock($position, (clone $block)->setType(NetherReactorType::INACTIVE()));

		return $position;
	}
}
