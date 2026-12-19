<?php

namespace Wexample\SymfonyRemoteDila\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Wexample\SymfonyRemote\Helper\ClientOptionsConfigHelper;
use Wexample\SymfonyRemoteDila\Service\DilaAnDebatesClient;
use Wexample\SymfonyRemoteDila\Service\DilaPublicSpeechesClient;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_remote_dila');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('cache_dir')
                    ->defaultValue('%kernel.project_dir%/var/remote/dila')
                    ->info('Where downloaded publications are unpacked and kept: out of the kernel\'s cache, which a deployment empties.')
                ->end()
                ->arrayNode('an_debates')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('url')->defaultValue(DilaAnDebatesClient::DEFAULT_URL)->end()
                    ->end()
                    ->append(ClientOptionsConfigHelper::createNode(timeout: 60, retries: 2, retryDelay: 5))
                ->end()
                ->arrayNode('public_speeches')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('url')->defaultValue(DilaPublicSpeechesClient::DEFAULT_URL)->end()
                    ->end()
                    ->append(ClientOptionsConfigHelper::createNode(timeout: 120, retries: 2, retryDelay: 5))
                ->end()
            ->end();

        return $treeBuilder;
    }
}
