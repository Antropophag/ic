<?php

declare(strict_types=1);

namespace Tests\Integration\Document;

use PHPUnit\Framework\TestCase;
use yii\caching\ArrayCache;
use yii\db\Connection;
use yii\db\IntegrityException;

/** DDL tests use disposable prefixed tables on a separate connection, without fixture transactions. */
final class OpinionNumberMigrationTest extends TestCase
{
    private Connection $db;
    private \m261209_000001_number_expert_opinions $migration;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/migrations/m261209_000001_number_expert_opinions.php';
        $this->db = new Connection([
            'dsn' => sprintf('mysql:host=%s;port=%s;dbname=%s', getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '3306', getenv('DB_NAME') ?: 'ic_test'),
            'username' => getenv('DB_USER') ?: 'ic',
            'password' => getenv('DB_PASSWORD') ?: '',
            'tablePrefix' => 'opinion_migration_' . bin2hex(random_bytes(6)) . '_',
            'schemaCache' => new ArrayCache(),
        ]);
        $this->db->createCommand()->createTable('{{%expert_opinions}}', ['id' => 'bigint unsigned primary key', 'body' => 'text'])->execute();
        $this->db->createCommand()->insert('{{%expert_opinions}}', ['id' => 1, 'body' => 'Историческое заключение'])->execute();
        $this->migration = new \m261209_000001_number_expert_opinions(['db' => $this->db]);
    }

    protected function tearDown(): void
    {
        foreach (['{{%opinion_number_sequence}}', '{{%expert_opinions}}'] as $table) {
            $this->db->createCommand('DROP TABLE IF EXISTS ' . $table)->execute();
        }
        $this->db->close();
    }

    public function testMigrationPreservesHistoryAndCanRollBackBeforeIssuingNumbers(): void
    {
        $this->expectOutputRegex('/drop column number/');
        $this->migration->safeUp();
        $row = $this->db->createCommand('SELECT body, number FROM {{%expert_opinions}} WHERE id = 1')->queryOne();
        self::assertIsArray($row);
        self::assertSame('Историческое заключение', $row['body']);
        self::assertNull($row['number']);
        self::assertSame(0, (int) $this->db->createCommand('SELECT value FROM {{%opinion_number_sequence}} WHERE id = 1')->queryScalar());
        self::assertTrue($this->migration->safeDown());
        self::assertSame('Историческое заключение', $this->db->createCommand('SELECT body FROM {{%expert_opinions}} WHERE id = 1')->queryScalar());
        $this->migration->safeUp();
        self::assertNull($this->db->createCommand('SELECT number FROM {{%expert_opinions}} WHERE id = 1')->queryScalar());
    }

    public function testRollbackCannotDiscardNumbersWhenSequenceWasReset(): void
    {
        $this->expectOutputRegex('/Cannot remove issued opinion numbers/');
        $this->migration->safeUp();
        $this->db->createCommand()->update('{{%expert_opinions}}', ['number' => 7], ['id' => 1])->execute();
        self::assertFalse($this->migration->safeDown());
        self::assertSame(7, (int) $this->db->createCommand('SELECT number FROM {{%expert_opinions}} WHERE id = 1')->queryScalar());
    }

    public function testIssuedNumbersPreventRollbackAndDuplicateNumbers(): void
    {
        $this->expectOutputRegex('/Cannot remove issued opinion numbers/');
        $this->migration->safeUp();
        $this->db->createCommand()->update('{{%expert_opinions}}', ['number' => 1], ['id' => 1])->execute();
        $this->db->createCommand()->update('{{%opinion_number_sequence}}', ['value' => 1], ['id' => 1])->execute();
        self::assertFalse($this->migration->safeDown());
        self::assertSame(1, (int) $this->db->createCommand('SELECT number FROM {{%expert_opinions}} WHERE id = 1')->queryScalar());
        $this->expectException(IntegrityException::class);
        $this->db->createCommand()->insert('{{%expert_opinions}}', ['id' => 2, 'body' => 'Дубликат', 'number' => 1])->execute();
    }
}
