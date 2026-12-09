<?php

namespace Wexample\SymfonyRemoteDila\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemoteDila\Service\AnReportParser;
use Wexample\SymfonyRemoteDila\Service\DilaAnDebatesClient;

class AnReportParserTest extends TestCase
{
    public function testAReportIsReadIntoItsPoints(): void
    {
        $points = (new AnReportParser())->parseFile(__DIR__.'/../Fixtures/CRI_20241113.xml');
        $point = end($points);

        $this->assertSame('2024123:42:SOM2', $point->key);
        $this->assertSame('Questions au Gouvernement : Fret ferroviaire', $point->title);
        $this->assertSame('2024-11-13', $point->date->format('Y-m-d'));
        $this->assertCount(4, $point->interventions);

        [$chair, $member, $minister] = $point->interventions;
        $this->assertSame('Mme la présidente', $chair->speaker);
        $this->assertNull($chair->record);
        $this->assertSame('M. Ugo Bernalicis', $member->speaker);
        $this->assertSame('720430', $member->record);
        $this->assertSame("Monsieur le ministre, le fret recule, malgré l'amendement n° 12 et les amendements n°s 3 et 4 de l'article 1er.\nIl recule encore.", $member->text);
        $this->assertSame('M. François Durovray', $minister->speaker);
        $this->assertSame('Il avance.', $minister->text);
    }

    public function testTheChairIsNamedByThePresidencyThenInForce(): void
    {
        $points = (new AnReportParser())->parseFile(__DIR__.'/../Fixtures/CRI_20241113.xml');
        $interventions = end($points)->interventions;

        $this->assertSame('Yaël Braun-Pivet', $interventions[0]->name);
        $this->assertNull($interventions[1]->name, 'Only the chair is named so.');
        $this->assertSame('Mme la présidente', $interventions[3]->speaker);
        $this->assertSame('Hélène Laporte', $interventions[3]->name, 'The chair changes hands during the sitting.');
    }

    public function testAFileOfAnotherFormatIsARemoteFailure(): void
    {
        try {
            (new AnReportParser())->parseFile(__DIR__.'/../Fixtures/CRI_broken.xml');
            $this->fail('No exception.');
        } catch (RemoteException $exception) {
            $this->assertSame(DilaAnDebatesClient::KEY, $exception->remoteKey);
        }
    }
}
