<?php

use yii\db\Migration;

/**
 * Class m261203_000002_expand_idx_profile_schema
 * Memperluas skema database `rcp` agar dapat menampung 100% struktur data JSON
 * detail emiten IDX (`GetCompanyProfilesDetail`):
 * - Menambah kolom detail pada `profiles`, `shareholders`, `commisioners`, `directors`
 * - Membuat tabel `corporate_secretaries`, `audit_committees`, `subsidiaries`,
 *   `public_accountants`, `dividends`, `bonds_sukuk`, dan `issued_bonds`
 */
class m261203_000002_expand_idx_profile_schema extends Migration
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

        // 1. Perluas tabel profiles (seluruh field Profiles[0] IDX)
        $profileSchema = $this->db->schema->getTableSchema('{{%profiles}}', true);
        if ($profileSchema !== null) {
            $profileColumns = [
                'email' => $this->string(150)->null(),
                'npwp' => $this->string(50)->null(),
                'npkp' => $this->string(50)->null(),
                'bae' => $this->string(150)->null(),
                'listing_date' => $this->date()->null(),
                'listing_board' => $this->string(50)->null(),
                'main_business' => $this->text()->null(),
                'sector' => $this->string(100)->null(),
                'sub_sector' => $this->string(100)->null(),
                'industry' => $this->string(100)->null(),
                'sub_industry' => $this->string(100)->null(),
                'division' => $this->string(100)->null(),
                'division_code' => $this->string(50)->null(),
                'issuer_type' => $this->string(50)->null(),
                'efek_saham' => $this->boolean()->notNull()->defaultValue(false),
                'efek_obligasi' => $this->boolean()->notNull()->defaultValue(false),
                'efek_eba' => $this->boolean()->notNull()->defaultValue(false),
                'efek_etf' => $this->boolean()->notNull()->defaultValue(false),
                'efek_spei' => $this->boolean()->notNull()->defaultValue(false),
                'status' => $this->integer()->null(),
                'data_id' => $this->integer()->null(),
                'logo' => $this->string(255)->null(),
            ];
            foreach ($profileColumns as $col => $type) {
                if (!isset($profileSchema->columns[$col])) {
                    $this->addColumn('{{%profiles}}', $col, $type);
                }
            }
        }

        // 2. Perluas tabel shareholders (Kategori, Jumlah, Pengendali, presisi Persentase 3 desimal)
        $shSchema = $this->db->schema->getTableSchema('{{%shareholders}}', true);
        if ($shSchema !== null) {
            $this->alterColumn('{{%shareholders}}', 'shares', $this->decimal(6, 3)->notNull());
            if (!isset($shSchema->columns['category'])) {
                $this->addColumn('{{%shareholders}}', 'category', $this->string(100)->null());
            }
            if (!isset($shSchema->columns['share_count'])) {
                $this->addColumn('{{%shareholders}}', 'share_count', $this->bigInteger()->null());
            }
            if (!isset($shSchema->columns['is_controller'])) {
                $this->addColumn('{{%shareholders}}', 'is_controller', $this->boolean()->notNull()->defaultValue(false));
            }
        }

        // 3. Perluas tabel commisioners (Independen)
        $cmSchema = $this->db->schema->getTableSchema('{{%commisioners}}', true);
        if ($cmSchema !== null && !isset($cmSchema->columns['is_independent'])) {
            $this->addColumn('{{%commisioners}}', 'is_independent', $this->boolean()->notNull()->defaultValue(false));
        }

        // 4. Perluas tabel directors (Afiliasi)
        $drSchema = $this->db->schema->getTableSchema('{{%directors}}', true);
        if ($drSchema !== null && !isset($drSchema->columns['is_affiliated'])) {
            $this->addColumn('{{%directors}}', 'is_affiliated', $this->boolean()->notNull()->defaultValue(false));
        }

        // 5. Tabel corporate_secretaries (Sekretaris)
        if ($this->db->schema->getTableSchema('{{%corporate_secretaries}}', true) === null) {
            $this->createTable('{{%corporate_secretaries}}', [
                'id' => $this->primaryKey(),
                'comp_id' => $this->integer()->notNull(),
                'name' => $this->string(200)->notNull(),
                'phone' => $this->string(100)->null(),
                'fax' => $this->string(100)->null(),
                'mobile' => $this->string(100)->null(),
                'email' => $this->string(150)->null(),
                'website' => $this->string(255)->null(),
            ], $tableOptions);

            $this->createIndex('idx_corporate_secretaries_comp_id', '{{%corporate_secretaries}}', 'comp_id');
            $this->addForeignKey(
                'fk_corporate_secretaries_comp_id',
                '{{%corporate_secretaries}}',
                'comp_id',
                '{{%companies}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
        }

        // 6. Tabel audit_committees (KomiteAudit)
        if ($this->db->schema->getTableSchema('{{%audit_committees}}', true) === null) {
            $this->createTable('{{%audit_committees}}', [
                'id' => $this->primaryKey(),
                'comp_id' => $this->integer()->notNull(),
                'name' => $this->string(200)->notNull(),
                'position' => $this->string(100)->notNull(),
            ], $tableOptions);

            $this->createIndex('idx_audit_committees_comp_id', '{{%audit_committees}}', 'comp_id');
            $this->addForeignKey(
                'fk_audit_committees_comp_id',
                '{{%audit_committees}}',
                'comp_id',
                '{{%companies}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
        }

        // 7. Tabel subsidiaries (AnakPerusahaan)
        if ($this->db->schema->getTableSchema('{{%subsidiaries}}', true) === null) {
            $this->createTable('{{%subsidiaries}}', [
                'id' => $this->primaryKey(),
                'comp_id' => $this->integer()->notNull(),
                'name' => $this->string(200)->notNull(),
                'business_field' => $this->text()->null(),
                'location' => $this->string(150)->null(),
                'currency' => $this->string(10)->null(),
                'total_assets' => $this->decimal(20, 2)->null(),
                'unit' => $this->string(30)->null(),
                'percentage' => $this->decimal(6, 3)->null(),
                'operation_status' => $this->string(50)->null(),
                'commercial_year' => $this->string(20)->null(),
            ], $tableOptions);

            $this->createIndex('idx_subsidiaries_comp_id', '{{%subsidiaries}}', 'comp_id');
            $this->addForeignKey(
                'fk_subsidiaries_comp_id',
                '{{%subsidiaries}}',
                'comp_id',
                '{{%companies}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
        }

        // 8. Tabel public_accountants (KAP)
        if ($this->db->schema->getTableSchema('{{%public_accountants}}', true) === null) {
            $this->createTable('{{%public_accountants}}', [
                'id' => $this->primaryKey(),
                'comp_id' => $this->integer()->notNull(),
                'name' => $this->string(200)->notNull(),
                'partner_name' => $this->string(200)->null(),
                'fiscal_year' => $this->string(20)->null(),
                'notes' => $this->text()->null(),
            ], $tableOptions);

            $this->createIndex('idx_public_accountants_comp_id', '{{%public_accountants}}', 'comp_id');
            $this->addForeignKey(
                'fk_public_accountants_comp_id',
                '{{%public_accountants}}',
                'comp_id',
                '{{%companies}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
        }

        // 9. Tabel dividends (Dividen)
        if ($this->db->schema->getTableSchema('{{%dividends}}', true) === null) {
            $this->createTable('{{%dividends}}', [
                'id' => $this->primaryKey(),
                'comp_id' => $this->integer()->notNull(),
                'name' => $this->string(200)->null(),
                'dividend_type' => $this->string(50)->null(),
                'fiscal_year' => $this->string(20)->null(),
                'bonus_shares_total' => $this->decimal(20, 2)->null(),
                'cash_currency' => $this->string(10)->null(),
                'cash_per_share' => $this->decimal(20, 4)->null(),
                'cum_date' => $this->dateTime()->null(),
                'ex_date' => $this->dateTime()->null(),
                'recording_date' => $this->dateTime()->null(),
                'payment_date' => $this->dateTime()->null(),
                'ratio_1' => $this->integer()->null(),
                'ratio_2' => $this->integer()->null(),
                'total_currency' => $this->string(10)->null(),
                'cash_total' => $this->decimal(24, 2)->null(),
            ], $tableOptions);

            $this->createIndex('idx_dividends_comp_id', '{{%dividends}}', 'comp_id');
            $this->addForeignKey(
                'fk_dividends_comp_id',
                '{{%dividends}}',
                'comp_id',
                '{{%companies}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
        }

        // 10. Tabel bonds_sukuk (BondsAndSukuk)
        if ($this->db->schema->getTableSchema('{{%bonds_sukuk}}', true) === null) {
            $this->createTable('{{%bonds_sukuk}}', [
                'id' => $this->primaryKey(),
                'comp_id' => $this->integer()->notNull(),
                'external_id' => $this->integer()->null(),
                'emission_name' => $this->string(255)->notNull(),
                'listing_date' => $this->dateTime()->null(),
                'mature_date' => $this->dateTime()->null(),
                'rating' => $this->string(50)->null(),
                'nominal' => $this->decimal(24, 2)->null(),
                'margin' => $this->string(50)->null(),
                'trustee' => $this->string(200)->null(),
                'isin_code' => $this->string(50)->null(),
            ], $tableOptions);

            $this->createIndex('idx_bonds_sukuk_comp_id', '{{%bonds_sukuk}}', 'comp_id');
            $this->addForeignKey(
                'fk_bonds_sukuk_comp_id',
                '{{%bonds_sukuk}}',
                'comp_id',
                '{{%companies}}',
                'id',
                'RESTRICT',
                'CASCADE'
            );
        }

        // 11. Tabel issued_bonds (IssuedBond — jadwal kupon/seri obligasi)
        if ($this->db->schema->getTableSchema('{{%issued_bonds}}', true) === null) {
            $this->createTable('{{%issued_bonds}}', [
                'id' => $this->primaryKey(),
                'comp_id' => $this->integer()->notNull(),
                'external_id' => $this->integer()->null(),
                'series_name' => $this->string(255)->notNull(),
                'amortization_value' => $this->string(100)->null(),
                'sinking_fund' => $this->string(100)->null(),
                'coupon_payment_date' => $this->dateTime()->null(),
                'mature_date' => $this->dateTime()->null(),
                'coupon_number' => $this->string(50)->null(),
            ], $tableOptions);

            $this->createIndex('idx_issued_bonds_comp_id', '{{%issued_bonds}}', 'comp_id');
            $this->addForeignKey(
                'fk_issued_bonds_comp_id',
                '{{%issued_bonds}}',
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
        $newTables = [
            'issued_bonds' => 'fk_issued_bonds_comp_id',
            'bonds_sukuk' => 'fk_bonds_sukuk_comp_id',
            'dividends' => 'fk_dividends_comp_id',
            'public_accountants' => 'fk_public_accountants_comp_id',
            'subsidiaries' => 'fk_subsidiaries_comp_id',
            'audit_committees' => 'fk_audit_committees_comp_id',
            'corporate_secretaries' => 'fk_corporate_secretaries_comp_id',
        ];
        foreach ($newTables as $table => $fk) {
            if ($this->db->schema->getTableSchema("{{%{$table}}}", true) !== null) {
                $this->dropForeignKey($fk, "{{%{$table}}}");
                $this->dropTable("{{%{$table}}}");
            }
        }

        $drSchema = $this->db->schema->getTableSchema('{{%directors}}', true);
        if ($drSchema !== null && isset($drSchema->columns['is_affiliated'])) {
            $this->dropColumn('{{%directors}}', 'is_affiliated');
        }

        $cmSchema = $this->db->schema->getTableSchema('{{%commisioners}}', true);
        if ($cmSchema !== null && isset($cmSchema->columns['is_independent'])) {
            $this->dropColumn('{{%commisioners}}', 'is_independent');
        }

        $shSchema = $this->db->schema->getTableSchema('{{%shareholders}}', true);
        if ($shSchema !== null) {
            foreach (['is_controller', 'share_count', 'category'] as $col) {
                if (isset($shSchema->columns[$col])) {
                    $this->dropColumn('{{%shareholders}}', $col);
                }
            }
            $this->alterColumn('{{%shareholders}}', 'shares', $this->decimal(5, 2)->notNull());
        }

        $profileSchema = $this->db->schema->getTableSchema('{{%profiles}}', true);
        if ($profileSchema !== null) {
            $dropCols = [
                'logo', 'data_id', 'status', 'efek_spei', 'efek_etf', 'efek_eba',
                'efek_obligasi', 'efek_saham', 'issuer_type', 'division_code', 'division',
                'sub_industry', 'industry', 'sub_sector', 'sector', 'main_business',
                'listing_board', 'listing_date', 'bae', 'npkp', 'npwp', 'email',
            ];
            foreach ($dropCols as $col) {
                if (isset($profileSchema->columns[$col])) {
                    $this->dropColumn('{{%profiles}}', $col);
                }
            }
        }
    }
}
