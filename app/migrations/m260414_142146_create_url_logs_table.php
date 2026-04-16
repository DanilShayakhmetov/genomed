<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%url_logs}}`.
 */
class m260414_142146_create_url_logs_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%url_log}}', [
            'id' => $this->primaryKey(),
            'url_id' => $this->integer()->notNull(),
            'count' => $this->integer()->notNull(),
            'ip' => $this->string(45)->notNull(),
            'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
        ]);

        $this->addForeignKey(
            'fk-url_log-url_id',
            '{{%url_log}}',
            'url_id',
            '{{%url}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // индексы
        $this->createIndex('idx-url_log-url_id', '{{%url_log}}', 'url_id');
        $this->createIndex('idx-url_log-ip', '{{%url_log}}', 'ip');
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-url_log-url_id', '{{%url_log}}');
        $this->dropTable('{{%url_log}}');
    }
}
