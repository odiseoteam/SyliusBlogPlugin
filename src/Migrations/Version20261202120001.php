<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractPostgreSQLMigration;

/** PostgreSQL. Version20261202120000 is the MySQL/MariaDB twin. */
final class Version20261202120001 extends AbstractPostgreSQLMigration
{
    public function getDescription(): string
    {
        return 'Adds when an article was archived.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_blog_article ADD archived_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_blog_article DROP COLUMN archived_at');
    }
}
