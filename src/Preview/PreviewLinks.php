<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Preview;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Sylius\Bundle\CoreBundle\Twig\ChannelUrlExtension;
use Sylius\Component\Channel\Model\ChannelInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Signed links to the preview of an article. What is signed is the path and the expiration, not the host, so
 * the links work behind a proxy.
 */
final class PreviewLinks
{
    private const EXPIRATION = 'expires';

    private const SIGNATURE = '_hash';

    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly UriSigner $signer,
        private readonly ChannelUrlExtension $channelUrl,
        private readonly RequestStack $requestStack,
    ) {
    }

    /** A link in the host of the channel; only its path when the channel has none or it is the current one. */
    public function generate(ArticleInterface $article, ChannelInterface $channel, string $localeCode, \DateTimeInterface $expiresAt): string
    {
        $path = $this->urlGenerator->generate('odiseo_blog_shop_article_preview', [
            '_locale' => $localeCode,
            'code' => $article->getCode(),
            self::EXPIRATION => $expiresAt->getTimestamp(),
        ]);

        $link = $this->signer->sign($path);

        // Keeps the scheme and the port of the current host, which the channel does not know.
        return $channel->getHostname() === $this->requestStack->getMainRequest()?->getHost()
            ? $link
            : $this->channelUrl->generateChannelUrl($link, $channel);
    }

    /** When the link of a request expires, be it in the past; null when the link was not signed here. */
    public function getExpiration(Request $request): ?\DateTimeImmutable
    {
        $expiration = $request->query->all()[self::EXPIRATION] ?? null;
        $signature = $request->query->all()[self::SIGNATURE] ?? null;
        if (!is_string($expiration) || !ctype_digit($expiration) || !is_string($signature)) {
            return null;
        }

        // Other parameters are left out: the ones added where links are shared would break the signature.
        $signed = $request->getBaseUrl() . $request->getPathInfo() . '?' . http_build_query([
            self::SIGNATURE => $signature,
            self::EXPIRATION => $expiration,
        ]);

        return $this->signer->check($signed) ? (new \DateTimeImmutable())->setTimestamp((int) $expiration) : null;
    }
}
