<?php

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "{{%financial_reports}}".
 *
 * @property int $id
 * @property int $company_id
 * @property string $period_type
 * @property int|null $fiscal_year
 * @property string|null $period_start
 * @property string|null $period_end
 * @property string $currency
 * @property string|null $taxonomy_namespace
 * @property string $concept
 * @property string|null $label
 * @property string $context_ref
 * @property string|null $unit_ref
 * @property string|null $decimals
 * @property string|null $value_numeric
 * @property string|null $value_text
 * @property string|null $source_file
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property Company $company
 */
class FinancialReport extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%financial_reports}}';
    }

    public function rules(): array
    {
        return [
            [['company_id', 'concept', 'context_ref'], 'required'],
            [['company_id', 'fiscal_year'], 'integer'],
            [['period_start', 'period_end', 'created_at', 'updated_at'], 'safe'],
            [['value_numeric'], 'number'],
            [['value_text'], 'string'],
            [['period_type', 'currency', 'decimals'], 'string', 'max' => 16],
            [['taxonomy_namespace', 'label', 'source_file'], 'string', 'max' => 255],
            [['concept'], 'string', 'max' => 191],
            [['context_ref'], 'string', 'max' => 128],
            [['unit_ref'], 'string', 'max' => 64],
            [['company_id', 'context_ref', 'concept'], 'unique', 'targetAttribute' => ['company_id', 'context_ref', 'concept']],
            [['company_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::class, 'targetAttribute' => ['company_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'company_id' => 'Company',
            'period_type' => 'Period Type',
            'fiscal_year' => 'Fiscal Year',
            'period_start' => 'Period Start',
            'period_end' => 'Period End',
            'currency' => 'Currency',
            'taxonomy_namespace' => 'Taxonomy Namespace',
            'concept' => 'Concept',
            'label' => 'Label',
            'context_ref' => 'Context Ref',
            'unit_ref' => 'Unit Ref',
            'decimals' => 'Decimals',
            'value_numeric' => 'Numeric Value',
            'value_text' => 'Text Value',
            'source_file' => 'Source File',
        ];
    }

    public function getCompany(): ActiveQuery
    {
        return $this->hasOne(Company::class, ['id' => 'company_id']);
    }
}
