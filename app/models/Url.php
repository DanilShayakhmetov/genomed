<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "url".
 *
 * @property int $id
 * @property string $url
 * @property string $short_url
 * @property string $qr_code
 * @property string|null $created_at
 *
 * @property UrlLog[] $urlLogs
 */
class Url extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'url';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['url', 'short_url', 'qr_code'], 'required'],
            [['created_at'], 'safe'],
            [['url', 'short_url'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'url' => 'Url',
            'short_url' => 'Short Url',
            'qr_code' => 'Qr Code',
            'created_at' => 'Created At',
        ];
    }

    /**
     * Gets query for [[UrlLogs]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUrlLogs()
    {
        return $this->hasMany(UrlLog::class, ['url_id' => 'id']);
    }

}
