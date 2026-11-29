<?php

declare(strict_types=1);

namespace IvanCraft623\NetherReactor\Tests\Unit;

use IvanCraft623\NetherReactor\structure\NetherReactorRound;
use PHPUnit\Framework\TestCase;
use pocketmine\math\Vector3;

final class NetherReactorRoundRandomnessTest extends TestCase{
	public function testRandomPositionDoesNotUseDeprecatedRandomFunctions() : void{
		$deprecation = null;
		set_error_handler(static function(int $severity, string $message) use (&$deprecation) : bool{
			if($severity === E_DEPRECATED){
				$deprecation = $message;
				return true;
			}
			return false;
		});

		try{
			$position = NetherReactorRound::getRandomPosition(new Vector3(0, 70, 0), 6);
		}finally{
			restore_error_handler();
		}

		self::assertNull($deprecation);
		self::assertSame(70, $position->y);
		self::assertGreaterThanOrEqual(-6.5, $position->x);
		self::assertLessThan(7.0, $position->x);
		self::assertGreaterThanOrEqual(-6.5, $position->z);
		self::assertLessThan(7.0, $position->z);
	}
}
