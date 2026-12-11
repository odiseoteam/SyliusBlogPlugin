<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractMigration;

/** MySQL/MariaDB. Version20261211120001 is the PostgreSQL twin. */
final class Version20261211120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds the redirects of the old slugs of the articles.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE odiseo_blog_article_slug_redirect (locale VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, id INT AUTO_INCREMENT NOT NULL, article_id INT NOT NULL, INDEX IDX_A4EACD0D7294869C (article_id), UNIQUE INDEX odiseo_blog_article_slug_redirect_slug_uidx (locale, slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE odiseo_blog_article_slug_redirect ADD CONSTRAINT FK_A4EACD0D7294869C FOREIGN KEY (article_id) REFERENCES odiseo_blog_article (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_blog_article_slug_redirect DROP FOREIGN KEY FK_A4EACD0D7294869C');
        $this->addSql('DROP TABLE odiseo_blog_article_slug_redirect');
    }
}
