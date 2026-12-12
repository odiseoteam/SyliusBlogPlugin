<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\DependencyInjection;

use Odiseo\SyliusBlogPlugin\Content\Nodes\ProductNode;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('odiseo_sylius_blog');

        $treeBuilder->getRootNode()
            ->children()
                ->arrayNode('channel_defaults')
                    ->info('Settings of the channels the admin has not configured yet.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultTrue()->end()
                        ->integerNode('posts_per_page')->defaultValue(9)->min(1)->max(100)->end()
                    ->end()
                ->end()
                ->arrayNode('content')
                    ->info('Limits and reading speed of the content of the articles.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('max_size')->info('Largest content that can be saved, in bytes.')->defaultValue(1048576)->min(1024)->end()
                        ->integerNode('max_depth')->info('Most nested levels a content can have.')->defaultValue(20)->min(2)->max(100)->end()
                        ->arrayNode('iframe_hosts')
                            ->info('Hosts (and their subdomains) the HTML node can load iframes from.')
                            ->scalarPrototype()->cannotBeEmpty()->end()
                            ->defaultValue(['www.youtube-nocookie.com', 'player.vimeo.com'])
                        ->end()
                        ->integerNode('words_per_minute')->info('Reading speed used for the reading time.')->defaultValue(200)->min(1)->end()
                        ->scalarNode('product_card_template')
                            ->info('Template of the product card of the shop, for the products and grids of the content.')
                            ->defaultValue(ProductNode::CARD_TEMPLATE)
                            ->cannotBeEmpty()
                        ->end()
                        ->arrayNode('media')
                            ->info('Files uploaded from the editor.')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->integerNode('prune_after_days')->info('Unused files younger than this are kept by odiseo:blog:media:prune.')->defaultValue(7)->min(0)->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('history')
                    ->info('The versions kept of each article.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('max_versions')->info('Versions kept per article; saving one more deletes the oldest.')->defaultValue(50)->min(1)->end()
                    ->end()
                ->end()
                ->arrayNode('preview')
                    ->info('The links to the preview of an article the admin shares.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('share_days')
                            ->info('How many days a link can last.')
                            ->integerPrototype()->min(1)->end()
                            ->defaultValue([1, 7, 30])
                            ->requiresAtLeastOneElement()
                        ->end()
                        ->integerNode('default_share_days')->info('The one picked at first; one of share_days.')->defaultValue(7)->end()
                    ->end()
                    ->validate()
                        ->ifTrue(static function (array $preview): bool {
                            /** @var array{share_days: list<int>, default_share_days: int} $preview */
                            return !in_array($preview['default_share_days'], $preview['share_days'], true);
                        })
                        ->thenInvalid('"default_share_days" must be one of "share_days": %s')
                    ->end()
                ->end()
                ->integerNode('featured_articles')
                    ->info('Featured articles shown above the others on the first page of the blog; 0 lists them with the others.')
                    ->defaultValue(3)->min(0)->max(12)
                ->end()
                ->arrayNode('social_networks')
                    ->info('Networks an author can link to. Each needs the translation odiseo_blog.social_network.<code>.')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultValue(['x', 'linkedin', 'facebook', 'instagram', 'youtube', 'tiktok', 'github', 'website'])
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
