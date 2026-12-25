<?php

namespace Wexample\SymfonyOrganization\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyOrganization\Entity\Position;
use Wexample\SymfonyPerson\Entity\Person;

class PositionTest extends TestCase
{
    public function testAPositionIsStillHeldOnItsLastDayWhateverTheHour(): void
    {
        $position = (new Position(new Person('Jean Jaurès', 'jean-jaures'), 'Député'))
            ->setPeriod(new DateTimeImmutable('1902-06-01'), new DateTimeImmutable('1914-07-31'));

        $this->assertTrue($position->isActiveAt(new DateTimeImmutable('1914-07-31 21:40')));
        $this->assertTrue($position->isActiveAt(new DateTimeImmutable('1902-06-01 09:00')));
        $this->assertFalse($position->isActiveAt(new DateTimeImmutable('1914-08-01 00:00')));
        $this->assertFalse($position->isActiveAt(new DateTimeImmutable('1902-05-31 23:59')));
    }

    public function testAnUnknownStartOrEndExcludesNothing(): void
    {
        $position = new Position(new Person('Jean Jaurès', 'jean-jaures'), 'Député');

        $this->assertTrue($position->isActiveAt(new DateTimeImmutable('1914-07-31 21:40')));
        $this->assertTrue($position->setPeriod(null, new DateTimeImmutable('1914-07-31'))->isActiveAt(new DateTimeImmutable('1914-07-31 21:40')));
        $this->assertFalse($position->setPeriod(new DateTimeImmutable('1902-06-01'), null)->isActiveAt(new DateTimeImmutable('1902-05-31')));
    }
}
