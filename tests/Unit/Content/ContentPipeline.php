<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Unit\Content;

use Odiseo\SyliusBlogPlugin\Content\Document\DocumentParser;
use Odiseo\SyliusBlogPlugin\Content\Extractor\PlainTextExtractor;
use Odiseo\SyliusBlogPlugin\Content\Extractor\TocExtractor;
use Odiseo\SyliusBlogPlugin\Content\HtmlSanitizerFactory;
use Odiseo\SyliusBlogPlugin\Content\Marks;
use Odiseo\SyliusBlogPlugin\Content\Media\ImageUrlResolverInterface;
use Odiseo\SyliusBlogPlugin\Content\Nodes;
use Odiseo\SyliusBlogPlugin\Content\Product\CatalogLinks;
use Odiseo\SyliusBlogPlugin\Content\Product\ProductFinderInterface;
use Odiseo\SyliusBlogPlugin\Content\Product\ProductPriceInterface;
use Odiseo\SyliusBlogPlugin\Content\Registry\ContentRegistry;
use Odiseo\SyliusBlogPlugin\Content\Renderer\HtmlRenderer;
use Odiseo\SyliusBlogPlugin\Content\Renderer\MarkdownRenderer;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/** The content pipeline with every node and mark of the plugin, without the container. */
final class ContentPipeline
{
    public readonly ContentRegistry $registry;

    public readonly DocumentParser $parser;

    public readonly PlainTextExtractor $plainText;

    public readonly TocExtractor $toc;

    public readonly HtmlRenderer $html;

    public readonly MarkdownRenderer $markdown;

    /**
     * @param list<string> $iframeHosts
     * @param array<string, ProductInterface> $products The products of the channel, by code.
     * @param array<string, TaxonInterface> $taxons The enabled taxons, by code, with their products in order.
     */
    public function __construct(array $iframeHosts = ['www.youtube-nocookie.com', 'player.vimeo.com'], array $products = [], array $taxons = [])
    {
        $productFinder = new class($products, $taxons) implements ProductFinderInterface {
            /**
             * @param array<string, ProductInterface> $products
             * @param array<string, TaxonInterface> $taxons
             */
            public function __construct(private readonly array $products, private readonly array $taxons)
            {
            }

            public function find(string $code): ?ProductInterface
            {
                return $this->products[$code] ?? null;
            }

            public function preload(array $codes): void
            {
            }

            public function inTaxon(string $taxonCode, int $limit): array
            {
                $taxon = $this->taxons[$taxonCode] ?? null;
                $products = array_filter($this->products, static fn (ProductInterface $product): bool => null !== $taxon && $product->hasTaxon($taxon));

                return array_slice(array_values($products), 0, $limit);
            }

            public function findTaxon(string $code): ?TaxonInterface
            {
                return $this->taxons[$code] ?? null;
            }
        };
        // Every product costs the same in the channel.
        $price = new class() implements ProductPriceInterface {
            public function format(ProductInterface $product): string
            {
                return '$12.00';
            }
        };
        // Addresses like the ones of LiipImagine, on the host of the shop.
        $imageUrls = new class() implements ImageUrlResolverInterface {
            public function resolve(string $path, string $filter): string
            {
                return sprintf('https://shop.example.com/media/cache/%s/%s', $filter, $path);
            }
        };
        $routes = new RouteCollection();
        $routes->add('sylius_shop_product_show', new Route('/products/{slug}'));
        $routes->add('sylius_shop_product_index', new Route('/taxons/{slug}'));
        $links = new CatalogLinks(new UrlGenerator($routes, new RequestContext(host: 'shop.example.com', scheme: 'https')), $price);

        $this->registry = new ContentRegistry(
            [
                new Nodes\ParagraphNode(), new Nodes\HeadingNode(), new Nodes\BlockquoteNode(), new Nodes\BulletListNode(),
                new Nodes\OrderedListNode(), new Nodes\ListItemNode(), new Nodes\CodeBlockNode(), new Nodes\HorizontalRuleNode(),
                new Nodes\HardBreakNode(), new Nodes\TableNode(), new Nodes\TableRowNode(), new Nodes\TableHeaderNode(),
                new Nodes\TableCellNode(), new Nodes\VideoNode(), new Nodes\HtmlNode(HtmlSanitizerFactory::create($iframeHosts)),
                new Nodes\ProductNode($productFinder, $links), new Nodes\ProductGridNode($productFinder, $links), new Nodes\CtaNode($productFinder, $links),
                new Nodes\ImageNode($imageUrls), new Nodes\GalleryNode($imageUrls), new Nodes\CalloutNode(), new Nodes\FaqNode(),
                new Nodes\FaqItemNode(), new Nodes\FaqQuestionNode(), new Nodes\FaqAnswerNode(),
            ],
            [
                new Marks\BoldMark(), new Marks\ItalicMark(), new Marks\UnderlineMark(),
                new Marks\StrikeMark(), new Marks\CodeMark(), new Marks\LinkMark(),
            ],
        );

        $loader = new FilesystemLoader();
        $loader->addPath(__DIR__ . '/../../../templates', 'OdiseoSyliusBlogPlugin');
        $twig = new Environment($loader, ['strict_variables' => true]);
        $twig->addFilter(new TwigFilter('trans', static fn (string $key): string => $key));
        // The product card of the shop, reduced to the code of its product.
        $twig->addFunction(new TwigFunction(
            'component',
            static fn (string $name, array $props): string => sprintf('<%s product="%s"></%1$s>', str_replace(':', '-', $name), $props['product'] instanceof ProductInterface ? $props['product']->getCode() : ''),
            ['is_safe' => ['html']],
        ));

        $this->parser = new DocumentParser();
        $this->plainText = new PlainTextExtractor($this->registry);
        $this->toc = new TocExtractor($this->registry, $this->plainText);
        $this->html = new HtmlRenderer($this->registry, $this->toc, $twig);
        $this->markdown = new MarkdownRenderer($this->registry);
    }
}
