<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Publishing;

/** The state machine of the articles, a Symfony workflow. */
final class ArticleTransitions
{
    public const GRAPH = 'odiseo_blog_article';

    /** Draft to published; the publication date is now when it has none. */
    public const TRANSITION_PUBLISH = 'publish';

    /** Published back to draft, keeping its publication date. */
    public const TRANSITION_UNPUBLISH = 'unpublish';

    /** Draft or published to archived. */
    public const TRANSITION_ARCHIVE = 'archive';

    /** Archived back to draft. */
    public const TRANSITION_RESTORE = 'restore';

    public const TRANSITIONS = [
        self::TRANSITION_PUBLISH,
        self::TRANSITION_UNPUBLISH,
        self::TRANSITION_ARCHIVE,
        self::TRANSITION_RESTORE,
    ];

    private function __construct()
    {
    }
}
