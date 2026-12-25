<?php

namespace Wexample\SymfonyRemoteDila\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Process\Process;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Enum\RemoteState;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemote\Tests\Traits\TestCase\RemoteTestCaseTrait;
use Wexample\SymfonyRemoteDila\Service\AnReportParser;
use Wexample\SymfonyRemoteDila\Service\DilaAnDebatesClient;

class DilaAnDebatesClientTest extends TestCase
{
    use RemoteTestCaseTrait;

    private function client(HttpClientInterface $httpClient): DilaAnDebatesClient
    {
        return new DilaAnDebatesClient($httpClient, new AnReportParser(), new Filesystem(), sys_get_temp_dir().'/dila-tests', 'https://dila.example/AN/', new ClientOptions(retries: 1, retryDelay: 0));
    }

    public function testItFollowsTheNormOfTheRemotes(): void
    {
        $this->assertRemoteIsNamed($this->client(new MockHttpClient([])));
        $this->assertRemoteChecksOnce($this->client(...));
    }

    public function testTheIndexGivesTheYearsAndPublications(): void
    {
        $client = $this->client(new MockHttpClient([
            new MockResponse('<a href="2011/">2011/</a> <a href="2024/">2024/</a> <a href="Schema-documentation/">'),
            new MockResponse('<a href="AN_2024001.taz">AN_2024001.taz</a><a href="AN_2024002.taz">'),
        ]));

        $this->assertSame([2011, 2024], $client->listYears());
        $this->assertSame(['AN_2024001.taz', 'AN_2024002.taz'], $client->listPublications(2024));
    }

    public function testAnIndexWithoutYearsIsAFormatChange(): void
    {
        $this->expectException(RemoteException::class);

        $this->client(new MockHttpClient(new MockResponse('<html>Maintenance</html>')))->listYears();
    }

    public function testADownloadIsTriedAgainThenFails(): void
    {
        $client = $this->client(new MockHttpClient([new MockResponse('', ['http_code' => 503]), new MockResponse('<a href="2024/">')]));
        $this->assertSame([2024], $client->listYears());

        $this->expectException(RemoteException::class);
        $this->client(new MockHttpClient(array_fill(0, 2, new MockResponse('', ['http_code' => 503]))))->listYears();
    }

    public function testAPublicationIsUnpackedDownToTheReportOfItsInnerTar(): void
    {
        $filesystem = new Filesystem();
        $dir = sys_get_temp_dir().'/dila-unpack-tests-'.bin2hex(random_bytes(4));
        $filesystem->mkdir($dir.'/outer');

        (new Process(['tar', '-cf', $dir.'/outer/AN_2024001.tar', '-C', __DIR__.'/../Fixtures', 'CRI_20241113.xml']))->mustRun();
        (new Process(['tar', '-czf', $dir.'/AN_2024001.taz', '-C', $dir.'/outer', 'AN_2024001.tar']))->mustRun();

        $client = new DilaAnDebatesClient(new MockHttpClient(new MockResponse(file_get_contents($dir.'/AN_2024001.taz'))), new AnReportParser(), $filesystem, $dir.'/cache', 'https://dila.example/AN/', new ClientOptions());
        $reports = $client->extractReports(2024, 'AN_2024001.taz');
        $read = array_map(static fn (string $report): string => md5_file($report), $reports);
        $filesystem->remove($dir);

        $this->assertSame([$dir.'/cache/2024/AN_2024001/CRI_20241113.xml'], $reports);
        $this->assertSame([md5_file(__DIR__.'/../Fixtures/CRI_20241113.xml')], $read);
    }

    public function testAPublicationHoldingALinkIsRefusedRatherThanUnpackedThroughIt(): void
    {
        $filesystem = new Filesystem();
        $dir = sys_get_temp_dir().'/dila-link-tests-'.bin2hex(random_bytes(4));
        $filesystem->mkdir([$dir.'/outside', $dir.'/inner/x', $dir.'/outer']);

        // The outer tar holds a link out of the cache, and an inner tar whose file goes under the link's name.
        file_put_contents($dir.'/inner/x/planted.php', '<?php');
        (new Process(['tar', '-cf', $dir.'/outer/inner.tar', '-C', $dir.'/inner', 'x/planted.php']))->mustRun();
        symlink($dir.'/outside', $dir.'/outer/x');
        (new Process(['tar', '-cf', $dir.'/AN_2024001.taz', '-C', $dir.'/outer', 'x', 'inner.tar']))->mustRun();

        $client = new DilaAnDebatesClient(new MockHttpClient(new MockResponse(file_get_contents($dir.'/AN_2024001.taz'))), new AnReportParser(), $filesystem, $dir.'/cache', 'https://dila.example/AN/', new ClientOptions());

        try {
            $client->extractReports(2024, 'AN_2024001.taz');
            $refused = null;
        } catch (RemoteException $exception) {
            $refused = $exception->getMessage();
        }

        $planted = is_file($dir.'/outside/planted.php');
        $filesystem->remove($dir);

        $this->assertFalse($planted, 'A file was written out of the cache, through the link.');
        $this->assertSame('"AN_2024001.taz" holds a link, which no publication does.', $refused);
    }

    public function testTheStatusSaysWhatIsPublished(): void
    {
        $status = $this->client(new MockHttpClient(new MockResponse('<a href="2011/"> <a href="2026/">')))->checkStatus();

        $this->assertSame(RemoteState::Up, $status->state);
        $this->assertSame('2 years published, the last 2026.', $status->message);
    }
}
