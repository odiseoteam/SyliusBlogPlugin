<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractMigration;

/** MySQL/MariaDB. Version20261201120001 is the PostgreSQL twin. */
final class Version20261201120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds the history of the articles.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE odiseo_blog_article_version (snapshot JSON NOT NULL, hash VARCHAR(64) NOT NULL, changes JSON NOT NULL, created_at DATETIME NOT NULL, id INT AUTO_INCREMENT NOT NULL, article_id INT NOT NULL, admin_user_id INT DEFAULT NULL, INDEX IDX_16B92DE87294869C (article_id), INDEX IDX_16B92DE86352511C (admin_user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE odiseo_blog_article_version ADD CONSTRAINT FK_16B92DE87294869C FOREIGN KEY (article_id) REFERENCES odiseo_blog_article (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE odiseo_blog_article_version ADD CONSTRAINT FK_16B92DE86352511C FOREIGN KEY (admin_user_id) REFERENCES sylius_admin_user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_blog_article_version DROP FOREIGN KEY FK_16B92DE87294869C');
        $this->addSql('ALTER TABLE odiseo_blog_article_version DROP FOREIGN KEY FK_16B92DE86352511C');
        $this->addSql('DROP TABLE odiseo_blog_article_version');
    }
}
