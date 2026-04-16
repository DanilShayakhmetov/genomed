<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "url_log".
 *
 * @property int $id
 * @property int $url_id
 * @property int $count
 * @property string $ip
 * @property string $created_at
 *
 * @property Url $url
 */
class UrlLog extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'url_log';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['url_id', 'count', 'ip', 'created_at'], 'required'],
            [['url_id', 'count'], 'integer'],
            [['ip'], 'string', 'max' => 45],
            [['url_id'], 'exist', 'skipOnError' => true, 'targetClass' => Url::class, 'targetAttribute' => ['url_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'url_id' => 'Url ID',
            'count' => 'Count',
            'ip' => 'Ip',
            'created_at' => 'Created At',
        ];
    }

    /**
     * Gets query for [[Url]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUrl()
    {
        return $this->hasOne(Url::class, ['id' => 'url_id']);
    }

}
