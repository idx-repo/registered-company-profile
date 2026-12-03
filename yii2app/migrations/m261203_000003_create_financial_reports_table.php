<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%financial_reports}}` for XBRL financial report facts.
 */
class m261203_000003_create_financial_reports_table extends Migration
{
    public function safeUp()
    {
        $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

        $this->createTable('{{%financial_reports}}', [
            'id' => $this->primaryKey(),
            'company_id' => $this->integer()->notNull(),
            'period_type' => $this->string(16)->notNull()->defaultValue('annual'),
            'fiscal_year' => $this->smallInteger()->null(),
            'period_start' => $this->date()->null(),
            'period_end' => $this->date()->null(),
            'currency' => $this->string(16)->notNull()->defaultValue('IDR'),
            'taxonomy_namespace' => $this->string(255)->null(),
            'concept' => $this->string(191)->notNull(),
            'label' => $this->string(255)->null(),
            'context_ref' => $this->string(128)->notNull(),
            'unit_ref' => $this->string(64)->null(),
            'decimals' => $this->string(16)->null(),
            'value_numeric' => $this->decimal(24, 4)->null(),
            'value_text' => $this->text()->null(),
            'source_file' => $this->string(255)->null(),
            'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], $tableOptions);

        $this->createIndex(
            'ux_financial_reports_company_context_concept',
            '{{%financial_reports}}',
            ['company_id', 'context_ref', 'concept'],
            true
        );

        $this->createIndex(
            'ix_financial_reports_company_year_concept',
            '{{%financial_reports}}',
            ['company_id', 'fiscal_year', 'concept']
        );

        $this->addForeignKey(
            'fk_financial_reports_company',
            '{{%financial_reports}}',
            'company_id',
            '{{%companies}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk_financial_reports_company', '{{%financial_reports}}');
        $this->dropTable('{{%financial_reports}}');
    }
}
