[Docs index](README.md)

# Installation

## 1. Require the plugin

```bash
composer require odiseoteam/sylius-blog-plugin
```

## 2. Enable it

```php
// config/bundles.php
return [
    // ...
    Odiseo\SyliusBlogPlugin\OdiseoSyliusBlogPlugin::class => ['all' => true],
];
```

## 3. Import the configuration

```yaml
# config/packages/_sylius.yaml
imports:
    # ...
    - { resource: "@OdiseoSyliusBlogPlugin/config/config.yaml" }
```

## 4. Import the routes

```yaml
# config/routes/odiseo_sylius_blog.yaml
odiseo_blog_admin:
    resource: "@OdiseoSyliusBlogPlugin/config/routes/admin.yaml"
    prefix: '/%sylius_admin.path_name%'

odiseo_blog_shop:
    resource: "@OdiseoSyliusBlogPlugin/config/routes/shop.yaml"
    prefix: /{_locale}/blog
    trailing_slash_on_root: false
    requirements:
        _locale: ^[A-Za-z]{2,4}(_([A-Za-z]{4}|[0-9]{3}))?(_([A-Za-z]{2}|[0-9]{3}))?$
```

The shop pages hang from `/{_locale}/blog`; change `blog` to move them. See [shop](shop.md).

## 5. Install the assets

The content editor is a Stimulus controller with [Tiptap](https://tiptap.dev), and sharing a preview is
another one. In the shop, a controller copies the address of an article. Like Sylius' own controllers, they
ship as npm packages that your application depends on locally: one for the admin and one for the shop.

```json
// package.json
{
    "dependencies": {
        "@odiseoteam/sylius-blog-plugin": "file:vendor/odiseoteam/sylius-blog-plugin/assets/admin",
        "@odiseoteam/sylius-blog-plugin-shop": "file:vendor/odiseoteam/sylius-blog-plugin/assets/shop"
    }
}
```

```json
// assets/admin/controllers.json
{
    "controllers": {
        "@odiseoteam/sylius-blog-plugin": {
            "editor": {
                "enabled": true,
                "fetch": "lazy",
                "autoimport": {
                    "@odiseoteam/sylius-blog-plugin/styles/editor.css": true
                }
            },
            "share-preview": {
                "enabled": true,
                "fetch": "lazy"
            }
        }
    }
}
```

```json
// assets/shop/controllers.json
{
    "controllers": {
        "@odiseoteam/sylius-blog-plugin-shop": {
            "copy-link": {
                "enabled": true,
                "fetch": "lazy"
            }
        }
    }
}
```

```bash
yarn install --force
yarn build
```

Skip this step and the content is still typed as Tiptap JSON, previews can't be shared, and articles have no
button to copy their address. See [the editor](editor.md).

## 6. Run the migrations

```bash
bin/console doctrine:migrations:migrate
```

The plugin registers its own migrations, for MySQL and PostgreSQL, so there is nothing to
configure. If your application does not use `sylius-labs/doctrine-migrations-extra-bundle`,
register them yourself:

```yaml
# config/packages/doctrine_migrations.yaml
doctrine_migrations:
    migrations_paths:
        # ...
        'Odiseo\SyliusBlogPlugin\Migrations': '%kernel.project_dir%/vendor/odiseoteam/sylius-blog-plugin/src/Migrations'
```

## Coming from 1.x

The migrations keep the 1.x data: they rename its tables to `odiseo_blog_legacy_*` before creating
the new ones. Doctrine's schema tools ignore those tables, so `doctrine:migrations:diff` never drops
them. The 1.x images are already in Sylius' image storage, `public/media/image`, and stay there.

The partial routes of 1.x are gone: the latest articles (`odiseo_sylius_blog_plugin_shop_partial_article_index_latest`)
are now the `odiseo_blog_shop:article:latest` component, and the categories are in the sidebar of the blog. See
[articles in other pages](shop.md#articles-in-other-pages).

Doctrine warns that the 1.x migration is executed but no longer exists. Remove it from the
migrations table:

```bash
bin/console doctrine:migrations:version 'Odiseo\SyliusBlogPlugin\Migrations\Version20240309220727' --delete
```
