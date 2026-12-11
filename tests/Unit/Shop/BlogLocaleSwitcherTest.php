<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Unit\Shop;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\SyliusBlogPlugin\Configuration\BlogChannelConfigurationProviderInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategory;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTag;
use Odiseo\SyliusBlogPlugin\Entity\BlogChannelConfiguration;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Odiseo\SyliusBlogPlugin\Shop\AlternateUrlResolver;
use Odiseo\SyliusBlogPlugin\Shop\BlogContext;
use Odiseo\SyliusBlogPlugin\Shop\BlogLocaleSwitcher;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\ShopBundle\Locale\LocaleSwitcherInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Router;

#[CoversClass(BlogLocaleSwitcher::class)]
final class BlogLocaleSwitcherTest extends TestCase
{
    public function testItStaysInThePage(): void
    {
        self::assertSame('/es_ES/blog/2026/05', $this->switchFrom('https://shop.example/en_US/blog/2026/05?page=2'));
    }

    public function testItGoesToTheIndexFromAPageOnlyOneLanguageHas(): void
    {
        self::assertSame('/es_ES/blog', $this->switchFrom('https://shop.example/en_US/blog/preview/POST?expires=1&_hash=x'));
    }

    #[DataProvider('elsewhere')]
    public function testTheStoreDecidesElsewhere(?string $referrer): void
    {
        self::assertSame('/store', $this->switchFrom($referrer));
    }

    /** @return iterable<string, array{string|null}> */
    public static function elsewhere(): iterable
    {
        yield 'no referrer' => [null];
        yield 'another site' => ['https://evil.example/en_US/blog/2026/05'];
        yield 'another page of the store' => ['https://shop.example/en_US/cart'];
        yield 'a page that does not exist' => ['https://shop.example/en_US/nothing/here/at/all'];
        yield 'not an address' => ['https:///x'];
    }

    public function testTheStoreDecidesWhereTheBlogIsDisabled(): void
    {
        self::assertSame('/store', $this->switchFrom('https://shop.example/en_US/blog/2026/05', enabled: false));
    }

    public function testInAStoreThatKeepsTheLanguageOutOfItsAddresses(): void
    {
        self::assertSame('/blog/2026/05', $this->switchFrom('https://shop.example/blog/2026/05', prefix: '/blog'));
    }

    public function testInAStoreInAFolder(): void
    {
        $server = ['SCRIPT_FILENAME' => '/var/www/store/index.php', 'SCRIPT_NAME' => '/store/index.php'];

        self::assertSame('/es_ES/blog/2026/05', $this->switchFrom('https://shop.example/store/en_US/blog/2026/05', server: $server, uri: 'https://shop.example/store/en_US/switch'));
    }

    /** @param array<string, string> $server */
    private function switchFrom(?string $referrer, string $prefix = '/{_locale}/blog', bool $enabled = true, array $server = [], string $uri = 'https://shop.example/en_US/switch'): string
    {
        $request = Request::create($uri, server: $server);
        if (null !== $referrer) {
            $request->headers->set('referer', $referrer);
        }

        $store = $this->createStub(LocaleSwitcherInterface::class);
        $store->method('handle')->willReturn(new RedirectResponse('/store'));
        $context = $this->context($enabled);
        $router = $this->router($prefix);

        return (new BlogLocaleSwitcher(
            $store,
            new AlternateUrlResolver(
                $context,
                $this->createStub(ArticleRepositoryInterface::class),
                $this->createStub(EntityManagerInterface::class),
                $router,
                ArticleCategory::class,
                ArticleTag::class,
            ),
            $context,
            $router,
        ))->handle($request, 'es_ES')->getTargetUrl();
    }

    private function context(bool $enabled): BlogContext
    {
        $channelContext = $this->createStub(ChannelContextInterface::class);
        $channelContext->method('getChannel')->willReturn(new Channel());
        $localeContext = $this->createStub(LocaleContextInterface::class);
        $localeContext->method('getLocaleCode')->willReturn('en_US');
        $configuration = new BlogChannelConfiguration();
        $configuration->setEnabled($enabled);
        $configurations = $this->createStub(BlogChannelConfigurationProviderInterface::class);
        $configurations->method('getConfiguration')->willReturn($configuration);

        return new BlogContext($channelContext, $localeContext, $configurations, new MockClock());
    }

    private function router(string $prefix): Router
    {
        $routes = new RouteCollection();
        $routes->add('odiseo_blog_shop_article_index', new Route($prefix));
        $routes->add('odiseo_blog_shop_article_preview', new Route($prefix . '/preview/{code}'));
        $routes->add('odiseo_blog_shop_archive', new Route($prefix . '/{year}/{month}'));
        $routes->add('sylius_shop_cart_summary', new Route('/{_locale}/cart'));
        $loader = $this->createStub(LoaderInterface::class);
        $loader->method('load')->willReturn($routes);

        return new Router($loader, 'routes');
    }
}
