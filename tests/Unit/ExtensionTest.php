<?php

namespace Wexample\SymfonyRemoteDila\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\SymfonyRemote\Tests\Traits\TestCase\RemoteTestCaseTrait;
use Wexample\SymfonyRemoteDila\DependencyInjection\WexampleSymfonyRemoteDilaExtension;
use Wexample\SymfonyRemoteDila\Service\DilaAnDebatesClient;
use Wexample\SymfonyRemoteDila\Service\DilaPublicSpeechesClient;

class ExtensionTest extends TestCase
{
    use RemoteTestCaseTrait;

    public function testEachClientTakesItsOwnOptions(): void
    {
        $debates = $this->buildRemoteService(new WexampleSymfonyRemoteDilaExtension(), DilaAnDebatesClient::class);
        $speeches = $this->buildRemoteService(new WexampleSymfonyRemoteDilaExtension(), DilaPublicSpeechesClient::class);

        $this->assertEquals(new ClientOptions(timeout: 60, retries: 2, retryDelay: 5), $this->read($debates, 'options'));
        $this->assertEquals(new ClientOptions(timeout: 120, retries: 2, retryDelay: 5), $this->read($speeches, 'options'));
        $this->assertSame(DilaAnDebatesClient::DEFAULT_URL, $this->read($debates, 'url'));
    }

    public function testTheAppSaysOtherwise(): void
    {
        $debates = $this->buildRemoteService(new WexampleSymfonyRemoteDilaExtension(), DilaAnDebatesClient::class, [
            'cache_dir' => '/var/dila',
            'an_debates' => ['url' => 'https://mirror.example/AN/', 'options' => ['retries' => 0]],
        ]);

        $this->assertSame(0, $this->read($debates, 'options')->retries);
        $this->assertSame('https://mirror.example/AN/', $this->read($debates, 'url'));
        $this->assertSame('/var/dila/an-debates', $this->read($debates, 'cacheDir'));
    }

    private function read(object $service, string $property): mixed
    {
        return (new ReflectionProperty($service, $property))->getValue($service);
    }
}
