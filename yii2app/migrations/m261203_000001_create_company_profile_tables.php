<?php

use yii\db\Migration;

/**
 * Class m261203_000001_create_company_profile_tables
 * Membuat tabel struktur profil perusahaan (diadopsi dari simple-profile)
 * menggunakan InnoDB + utf8mb4 dengan ukuran kolom siap data asli IDX.
 */
class m261203_000001_create_company_profile_tables extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $tableOptions = null;
        if ($this->db->driverName === 'mysql') {
            $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';
        }

        if ($this->db->schema->getTableSchema('{{%companies}}', true) === null) {
            $this->createTable('{{%companies}}', [
                'id' => $this->primaryKey(),
                'code' => $this->char(4)->notNull()->unique(),
                'name' => $this->string(200)->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_companies_name', '{{%companies}}', 'name');
        }

        if ($this->db->schema->getTableSchema('{{%profiles}}', true) === null) {
            $this->createTable('{{%profiles}}', [
                'id' => $this->primaryKey(),
                'comp_id' => $this->integer()->notNull(),
                'hq_address' => $this->text()->notNull(),
                'hq_phone' => $this->string(100)->notNull(),
                'hq_fax' => $this->string(100)->notNull(),
                'website' => $this->string(255)->notNull(),
                'started_operation' => $this->string(20)->notNull(),
                'associated_companies' => $this->text()->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_profiles_comp_id', '{{%profiles}}', 'comp_id');
            $this->addForeignKey(
                'fk_profiles_comp_id',
                '{{%profiles}}',
                'comp_id',
                '{{%companies}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
        }

        if ($this->db->schema->getTableSchema('{{%shareholders}}', true) === null) {
            $this->createTable('{{%shareholders}}', [
                'id' => $this->primaryKey(),
                'comp_id' => $this->integer()->notNull(),
                'name' => $this->string(200)->notNull(),
                'shares' => $this->decimal(5, 2)->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_shareholders_comp_id', '{{%shareholders}}', 'comp_id');
            $this->addForeignKey(
                'fk_shareholders_comp_id',
                '{{%shareholders}}',
                'comp_id',
                '{{%companies}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
        }

        if ($this->db->schema->getTableSchema('{{%commisioners}}', true) === null) {
            $this->createTable('{{%commisioners}}', [
                'id' => $this->primaryKey(),
                'comp_id' => $this->integer()->notNull(),
                'name' => $this->string(200)->notNull(),
                'job_desc' => $this->string(100)->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_commisioners_comp_id', '{{%commisioners}}', 'comp_id');
            $this->addForeignKey(
                'fk_commisioners_comp_id',
                '{{%commisioners}}',
                'comp_id',
                '{{%companies}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
        }

        if ($this->db->schema->getTableSchema('{{%directors}}', true) === null) {
            $this->createTable('{{%directors}}', [
                'id' => $this->primaryKey(),
                'comp_id' => $this->integer()->notNull(),
                'name' => $this->string(200)->notNull(),
                'job_desc' => $this->string(100)->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_directors_comp_id', '{{%directors}}', 'comp_id');
            $this->addForeignKey(
                'fk_directors_comp_id',
                '{{%directors}}',
                'comp_id',
                '{{%companies}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('{{%directors}}', true) !== null) {
            $this->dropForeignKey('fk_directors_comp_id', '{{%directors}}');
            $this->dropTable('{{%directors}}');
        }

        if ($this->db->schema->getTableSchema('{{%commisioners}}', true) !== null) {
            $this->dropForeignKey('fk_commisioners_comp_id', '{{%commisioners}}');
            $this->dropTable('{{%commisioners}}');
        }

        if ($this->db->schema->getTableSchema('{{%shareholders}}', true) !== null) {
            $this->dropForeignKey('fk_shareholders_comp_id', '{{%shareholders}}');
            $this->dropTable('{{%shareholders}}');
        }

        if ($this->db->schema->getTableSchema('{{%profiles}}', true) !== null) {
            $this->dropForeignKey('fk_profiles_comp_id', '{{%profiles}}');
            $this->dropTable('{{%profiles}}');
        }

        if ($this->db->schema->getTableSchema('{{%companies}}', true) !== null) {
            $this->dropTable('{{%companies}}');
        }
    }
}
