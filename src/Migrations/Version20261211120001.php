<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractPostgreSQLMigration;

/** PostgreSQL. Version20261211120000 is the MySQL/MariaDB twin. */
final class Version20261211120001 extends AbstractPostgreSQLMigration
{
    public function getDescription(): string
    {
        return 'Adds the redirects of the old slugs of the articles.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE SEQUENCE odiseo_blog_article_slug_redirect_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE odiseo_blog_article_slug_redirect (locale VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, id INT NOT NULL, article_id INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_A4EACD0D7294869C ON odiseo_blog_article_slug_redirect (article_id)');
        $this->addSql('CREATE UNIQUE INDEX odiseo_blog_article_slug_redirect_slug_uidx ON odiseo_blog_article_slug_redirect (locale, slug)');
        $this->addSql('ALTER TABLE odiseo_blog_article_slug_redirect ADD CONSTRAINT FK_A4EACD0D7294869C FOREIGN KEY (article_id) REFERENCES odiseo_blog_article (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_blog_article_slug_redirect DROP CONSTRAINT FK_A4EACD0D7294869C');
        $this->addSql('DROP SEQUENCE odiseo_blog_article_slug_redirect_id_seq CASCADE');
        $this->addSql('DROP TABLE odiseo_blog_article_slug_redirect');
    }
}
