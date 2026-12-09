<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261209_000001_number_expert_opinions extends Migration
{
    private const OPINIONS = '{{%expert_opinions}}';
    private const SEQUENCE = '{{%opinion_number_sequence}}';

    public function safeUp(): void
    {
        // Existing PDFs remain unnumbered; the first new publication starts at 1.
        $this->addColumn(self::OPINIONS, 'number', $this->bigInteger()->unsigned()->null());
        $this->createIndex('uq_opinion_number', self::OPINIONS, 'number', true);
        $this->createTable(self::SEQUENCE, [
            'id' => $this->tinyInteger()->unsigned()->notNull(),
            'value' => $this->bigInteger()->unsigned()->notNull(),
            'PRIMARY KEY ([[id]])',
        ], 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');
        $this->insert(self::SEQUENCE, ['id' => 1, 'value' => 0]);
    }

    public function safeDown(): bool
    {
        if (
            (int) $this->db->createCommand('SELECT value FROM {{%opinion_number_sequence}} WHERE id = 1')->queryScalar() > 0
            || $this->db->createCommand('SELECT 1 FROM {{%expert_opinions}} WHERE number IS NOT NULL LIMIT 1')->queryScalar() !== false
        ) {
            echo "Cannot remove issued opinion numbers. Restore the coordinated database and document backup instead.\n";
            return false;
        }
        $this->dropTable(self::SEQUENCE);
        $this->dropIndex('uq_opinion_number', self::OPINIONS);
        $this->dropColumn(self::OPINIONS, 'number');
        return true;
    }
}
