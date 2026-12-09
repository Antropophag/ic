<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261209_000001_number_expert_opinions extends Migration
{
    public function safeUp(): void
    {
        // Existing PDFs remain unnumbered; the first new publication starts at 1.
        $this->addColumn('{{%expert_opinions}}', 'number', $this->bigInteger()->unsigned()->null());
        $this->createIndex('uq_opinion_number', '{{%expert_opinions}}', 'number', true);
        $this->createTable('{{%opinion_number_sequence}}', [
            'id' => $this->tinyInteger()->unsigned()->notNull(),
            'value' => $this->bigInteger()->unsigned()->notNull(),
            'PRIMARY KEY ([[id]])',
        ], 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');
        $this->insert('{{%opinion_number_sequence}}', ['id' => 1, 'value' => 0]);
    }

    public function safeDown(): bool
    {
        if ((int) $this->db->createCommand('SELECT value FROM {{%opinion_number_sequence}} WHERE id = 1')->queryScalar() > 0) {
            echo "Cannot remove issued opinion numbers. Restore the coordinated database and document backup instead.\n";
            return false;
        }
        $this->dropTable('{{%opinion_number_sequence}}');
        $this->dropIndex('uq_opinion_number', '{{%expert_opinions}}');
        $this->dropColumn('{{%expert_opinions}}', 'number');
        return true;
    }
}
