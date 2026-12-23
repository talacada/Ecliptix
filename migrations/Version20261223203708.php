<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223203708 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Insert default achievement series and definitions';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            INSERT INTO achievement_series (code, name, description)
            VALUES ('fighter', 'Fighter', 'Win fights to prove your strength.')
            ON CONFLICT (code) DO NOTHING
            SQL);

        $this->addSql(<<<'SQL'
            INSERT INTO achievement_definition (code, name, description, condition_type, threshold, reward_gold, reward_diamonds)
            VALUES
                ('equip_first_item', 'First Gear', 'Equip your first item.', 'EquipFirstItem', 1, 50, 0),
                ('equip_all_slots', 'Fully Equipped', 'Have an item equipped in every slot.', 'EquipAllSlots', 7, 200, 5),
                ('full_backpack', 'Pack Rat', 'Fill your backpack to its capacity.', 'FullBackpack', NULL, 100, 0)
            ON CONFLICT (code) DO NOTHING
            SQL);

        $this->addSql(<<<'SQL'
            INSERT INTO achievement_definition (code, name, description, condition_type, threshold, series_id, series_order, reward_gold, reward_diamonds)
            SELECT stage.code, stage.name, stage.description, 'FightsWon', stage.threshold, series.id, stage.series_order, stage.reward_gold, stage.reward_diamonds
            FROM (VALUES
                ('wins_1', 'First Blood', 'Win your first fight.', 1, 1, 50, 0),
                ('wins_5', 'Brawler', 'Win 5 fights.', 5, 2, 100, 0),
                ('wins_10', 'Gladiator', 'Win 10 fights.', 10, 3, 200, 5),
                ('wins_50', 'Champion', 'Win 50 fights.', 50, 4, 1000, 20)
            ) AS stage (code, name, description, threshold, series_order, reward_gold, reward_diamonds)
            CROSS JOIN achievement_series series
            WHERE series.code = 'fighter'
            ON CONFLICT (code) DO NOTHING
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM achievement_definition WHERE code IN ('equip_first_item', 'equip_all_slots', 'full_backpack', 'wins_1', 'wins_5', 'wins_10', 'wins_50')");
        $this->addSql("DELETE FROM achievement_series WHERE code = 'fighter'");
    }
}
