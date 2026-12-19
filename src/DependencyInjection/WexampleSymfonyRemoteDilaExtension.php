<?php

namespace Wexample\SymfonyRemoteDila\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\DependencyInjection\AbstractWexampleSymfonyExtension;
use Wexample\SymfonyRemote\Helper\ClientOptionsConfigHelper;
use Wexample\SymfonyRemoteDila\Service\DilaAnDebatesClient;
use Wexample\SymfonyRemoteDila\Service\DilaPublicSpeechesClient;

class WexampleSymfonyRemoteDilaExtension extends AbstractWexampleSymfonyExtension
{
    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $config = $this->processConfiguration(new Configuration(), $configs);
        $container->setParameter('wexample_symfony_remote_dila.cache_dir', $config['cache_dir']);
        $container->setParameter('wexample_symfony_remote_dila.an_debates.url', $config['an_debates']['url']);
        $container->setParameter('wexample_symfony_remote_dila.public_speeches.url', $config['public_speeches']['url']);

        $this->loadConfig(
            __DIR__,
            $container
        );

        $container->getDefinition(DilaAnDebatesClient::class)
            ->setArgument('$options', ClientOptionsConfigHelper::createDefinition($config['an_debates']['options']));
        $container->getDefinition(DilaPublicSpeechesClient::class)
            ->setArgument('$options', ClientOptionsConfigHelper::createDefinition($config['public_speeches']['options']));
    }
}
