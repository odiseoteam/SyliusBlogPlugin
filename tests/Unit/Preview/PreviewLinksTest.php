<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Unit\Preview;

use Odiseo\SyliusBlogPlugin\Entity\Article;
use Odiseo\SyliusBlogPlugin\Preview\PreviewLinks;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\CoreBundle\Twig\ChannelUrlExtension;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\Channel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

#[CoversClass(PreviewLinks::class)]
final class PreviewLinksTest extends TestCase
{
    public function testALinkSaysWhenItExpires(): void
    {
        $expiresAt = new \DateTimeImmutable('2026-06-08 10:00');

        self::assertEquals($expiresAt, $this->links()->getExpiration(Request::create($this->link($expiresAt))));
    }

    public function testALinkGoesToTheHostOfItsChannel(): void
    {
        self::assertStringStartsWith('https://shop.example/en_US/blog/preview/POST?', $this->link(new \DateTimeImmutable()));
        self::assertStringStartsWith('/en_US/blog/preview/POST?', $this->link(new \DateTimeImmutable(), null));
    }

    public function testALinkToTheCurrentHostIsOnlyItsPath(): void
    {
        $requestStack = new RequestStack();
        $requestStack->push(Request::create('http://shop.example:8089/admin'));

        self::assertStringStartsWith('/en_US/blog/preview/POST?', $this->link(new \DateTimeImmutable(), requestStack: $requestStack));
        self::assertStringStartsWith('https://other.example/', $this->link(new \DateTimeImmutable(), 'other.example', $requestStack));
    }

    public function testALinkWorksBehindAProxyOrWithParametersAddedWhereItIsShared(): void
    {
        $path = strstr($this->link(new \DateTimeImmutable('2026-06-08 10:00')), '/en_US');

        self::assertNotNull($this->links()->getExpiration(Request::create('http://10.0.0.5:8080' . $path)));
        self::assertNotNull($this->links()->getExpiration(Request::create('https://shop.example' . $path . '&utm_source=chat&fbclid=1')));
    }

    /** @param callable(string): string $alter */
    #[DataProvider('alterations')]
    public function testAnAlteredLinkIsRefused(callable $alter): void
    {
        $link = $this->link(new \DateTimeImmutable('2026-06-08 10:00'));
        $altered = $alter($link);

        self::assertNotSame($link, $altered);
        self::assertNull($this->links()->getExpiration(Request::create($altered)));
    }

    /** @return iterable<string, array{callable(string): string}> */
    public static function alterations(): iterable
    {
        yield 'another article' => [static fn (string $link): string => str_replace('/POST', '/OTHER', $link)];
        yield 'another language' => [static fn (string $link): string => str_replace('/en_US', '/es_ES', $link)];
        yield 'another expiration' => [static fn (string $link): string => (string) preg_replace('/expires=\d/', 'expires=9', $link)];
        yield 'no expiration' => [static fn (string $link): string => (string) preg_replace('/expires=\d+/', '', $link)];
        yield 'no signature' => [static fn (string $link): string => (string) preg_replace('/_hash=[^&]+/', '', $link)];
        yield 'a list for a signature' => [static fn (string $link): string => str_replace('_hash=', '_hash[]=', $link)];
        yield 'a list for an expiration' => [static fn (string $link): string => str_replace('expires=', 'expires[]=', $link)];
    }

    public function testALinkSignedWithAnotherSecretIsRefused(): void
    {
        self::assertNull($this->links('another secret')->getExpiration(Request::create($this->link(new \DateTimeImmutable()))));
    }

    private function link(\DateTimeImmutable $expiresAt, ?string $hostname = 'shop.example', RequestStack $requestStack = new RequestStack()): string
    {
        $article = new Article();
        $article->setCode('POST');
        $channel = new Channel();
        $channel->setHostname($hostname);

        return $this->links('secret', $requestStack)->generate($article, $channel, 'en_US', $expiresAt);
    }

    private function links(string $secret = 'secret', RequestStack $requestStack = new RequestStack()): PreviewLinks
    {
        $routes = new RouteCollection();
        $routes->add('odiseo_blog_shop_article_preview', new Route('/{_locale}/blog/preview/{code}'));

        return new PreviewLinks(
            new UrlGenerator($routes, new RequestContext()),
            new UriSigner($secret),
            new ChannelUrlExtension($this->createStub(ChannelContextInterface::class), new UrlHelper(new RequestStack())),
            $requestStack,
        );
    }
}
