<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Shop;

use Sylius\Bundle\ShopBundle\Locale\LocaleSwitcherInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * Stays in the page of the blog where the language is switched, or goes to the index when the page is not
 * written in the new one. Elsewhere, the store decides.
 */
final class BlogLocaleSwitcher implements LocaleSwitcherInterface
{
    private const ROUTES = 'odiseo_blog_shop_';

    public function __construct(
        private readonly LocaleSwitcherInterface $switcher,
        private readonly AlternateUrlResolver $alternateUrlResolver,
        private readonly BlogContext $context,
        private readonly RouterInterface $router,
    ) {
    }

    public function handle(Request $request, string $localeCode): RedirectResponse
    {
        $page = $this->page($request);
        if (null === $page || !$this->context->isEnabled()) {
            return $this->switcher->handle($request, $localeCode);
        }

        ['route' => $route, 'parameters' => $parameters] = $page;
        // The switcher may change the current locale, so it is read before.
        $fromLocale = $parameters['_locale'] ?? $this->context->getLocaleCode();
        $response = $this->switcher->handle($request, $localeCode);

        $url = is_string($fromLocale) ? $this->alternateUrlResolver->resolve($route, $parameters, $fromLocale, $localeCode) : null;

        return $response->setTargetUrl($url ?? $this->router->generate(
            'odiseo_blog_shop_article_index',
            isset($parameters['_locale']) ? ['_locale' => $localeCode] : [],
        ));
    }

    /**
     * The page of the blog the request comes from, which only its referrer tells.
     *
     * @return array{route: string, parameters: array<string, mixed>}|null
     */
    private function page(Request $request): ?array
    {
        $referrer = parse_url((string) $request->headers->get('referer'));
        if (false === $referrer || ($referrer['host'] ?? null) !== $request->getHost()) {
            return null;
        }

        $path = $referrer['path'] ?? '/';
        $baseUrl = $request->getBaseUrl();
        if ('' !== $baseUrl && str_starts_with($path, $baseUrl . '/')) {
            $path = substr($path, strlen($baseUrl));
        }

        try {
            /** @var array<string, mixed> $parameters */
            $parameters = $this->router->match($path);
        } catch (ExceptionInterface) {
            return null;
        }

        $route = $parameters['_route'] ?? null;
        if (!is_string($route) || !str_starts_with($route, self::ROUTES)) {
            return null;
        }
        unset($parameters['_route'], $parameters['_controller']);

        return ['route' => $route, 'parameters' => $parameters];
    }
}
