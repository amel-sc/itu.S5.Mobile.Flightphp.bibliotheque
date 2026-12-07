<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\FlashData;
use PHPUnit\Framework\TestCase;

class FlashDataTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testJetonGenereEstAccepteUneSeuleFois(): void
    {
        $jeton = FlashData::genererJeton('livre_creation');

        $this->assertNotSame('', $jeton);
        $this->assertTrue(FlashData::consommerJeton('livre_creation', $jeton));
        $this->assertFalse(FlashData::consommerJeton('livre_creation', $jeton));
    }

    public function testJetonInconnuOuVideEstRefuse(): void
    {
        FlashData::genererJeton('livre_creation');

        $this->assertFalse(FlashData::consommerJeton('livre_creation', ''));
        $this->assertFalse(FlashData::consommerJeton('livre_creation', 'inconnu'));
    }

    public function testJetonLieAuFormulaire(): void
    {
        $jeton = FlashData::genererJeton('livre_creation');

        $this->assertFalse(FlashData::consommerJeton('autre_formulaire', $jeton));
        $this->assertTrue(FlashData::consommerJeton('livre_creation', $jeton));
    }

    public function testPlusieursOngletsGardentChacunLeurJeton(): void
    {
        $jeton1 = FlashData::genererJeton('livre_creation');
        $jeton2 = FlashData::genererJeton('livre_creation');

        $this->assertNotSame($jeton1, $jeton2);
        $this->assertTrue(FlashData::consommerJeton('livre_creation', $jeton2));
        $this->assertTrue(FlashData::consommerJeton('livre_creation', $jeton1));
    }
}
