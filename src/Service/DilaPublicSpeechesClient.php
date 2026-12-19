<?php

namespace Wexample\SymfonyRemoteDila\Service;

use Generator;
use JsonException;
use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\Helpers\Helper\JsonHelper;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemote\Class\AbstractHttpRemote;
use Wexample\SymfonyRemoteDila\Class\PublicSpeech;

/**
 * The public speeches vie-publique.fr records, as the DILA publishes them in
 * open data (Licence Ouverte 2.0, `DISCOURS_PUBLICS/vp_discours.json`): some
 * 150 000 records of the President's speeches since 1974, the Government's
 * since the early eighties, interviews, press conferences, releases, the
 * parties' and the unions'. The records, not the texts: those are read on
 * vie-publique.fr.
 *
 * The file — a JSON array of some 230 MB, made again each night — is kept under
 * the cache directory once downloaded, and read a record at a time. The DILA's
 * server drops a request now and then: tried again as the options say, it
 * answers. A download that still fails, or a file the package can no longer
 * read, raises a RemoteException; the file already on disk stays as it was.
 *
 * The licence asks a reuse to credit the DILA, with the file's address and date.
 */
class DilaPublicSpeechesClient extends AbstractHttpRemote
{
    public const string KEY = 'dila_public_speeches';

    public const string DEFAULT_URL = 'https://echanges.dila.gouv.fr/OPENDATA/DISCOURS_PUBLICS/vp_discours.json';

    public function __construct(
        HttpClientInterface $httpClient,
        private readonly PublicSpeechParser $parser,
        private readonly string $cacheDir,
        private readonly string $url = self::DEFAULT_URL,
        ClientOptions $options = new ClientOptions(timeout: 120, retries: 2, retryDelay: 5),
    ) {
        parent::__construct($httpClient, $options);
    }

    public function getKey(): string
    {
        return self::KEY;
    }

    public function getLabel(): string
    {
        return 'DILA, discours publics de vie-publique.fr';
    }

    protected function probe(): RemoteStatus
    {
        return $this->checkLastModified($this->url);
    }

    /**
     * @param bool $refresh download the file again, for the speeches since
     *
     * @return Generator<int, PublicSpeech> in the file's order, the latest first
     */
    public function getSpeeches(bool $refresh = false): Generator
    {
        $path = $this->cacheDir.'/vp_discours.json';

        if ($refresh || ! is_file($path)) {
            $this->download($this->url, $path);
        }

        try {
            foreach (JsonHelper::readArrayItems($path) as $item) {
                if (! is_array($item)) {
                    throw new RemoteException(self::KEY, 'A public speech is no object: the format changed.');
                }

                $speech = $this->parser->parse($item);

                if (null !== $speech) {
                    yield $speech;
                }
            }
        } catch (RemoteException $exception) {
            throw $exception;
        } catch (JsonException|RuntimeException $exception) {
            throw new RemoteException(self::KEY, sprintf('"%s" does not read: %s', basename($path), $exception->getMessage()), $exception);
        }
    }
}
