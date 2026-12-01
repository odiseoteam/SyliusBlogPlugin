<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractMigration;

/** MySQL/MariaDB. Version20261202120001 is the PostgreSQL twin. */
final class Version20261202120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds when an article was archived.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_blog_article ADD archived_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_blog_article DROP COLUMN archived_at');
    }
}
