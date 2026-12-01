<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractPostgreSQLMigration;

/** PostgreSQL. Version20261201120000 is the MySQL/MariaDB twin. */
final class Version20261201120001 extends AbstractPostgreSQLMigration
{
    public function getDescription(): string
    {
        return 'Adds the history of the articles.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE SEQUENCE odiseo_blog_article_version_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE odiseo_blog_article_version (snapshot JSON NOT NULL, hash VARCHAR(64) NOT NULL, changes JSON NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id INT NOT NULL, article_id INT NOT NULL, admin_user_id INT DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_16B92DE87294869C ON odiseo_blog_article_version (article_id)');
        $this->addSql('CREATE INDEX IDX_16B92DE86352511C ON odiseo_blog_article_version (admin_user_id)');
        $this->addSql('ALTER TABLE odiseo_blog_article_version ADD CONSTRAINT FK_16B92DE87294869C FOREIGN KEY (article_id) REFERENCES odiseo_blog_article (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE odiseo_blog_article_version ADD CONSTRAINT FK_16B92DE86352511C FOREIGN KEY (admin_user_id) REFERENCES sylius_admin_user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_blog_article_version DROP CONSTRAINT FK_16B92DE87294869C');
        $this->addSql('ALTER TABLE odiseo_blog_article_version DROP CONSTRAINT FK_16B92DE86352511C');
        $this->addSql('DROP SEQUENCE odiseo_blog_article_version_id_seq CASCADE');
        $this->addSql('DROP TABLE odiseo_blog_article_version');
    }
}
