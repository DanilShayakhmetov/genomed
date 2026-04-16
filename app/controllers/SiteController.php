<?php

namespace app\controllers;

use app\models\Url;
use app\models\UrlLog;
use Endroid\QrCode\Writer\PngWriter;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\VerbFilter;
use app\models\LoginForm;
use app\models\ContactForm;
use Endroid\QrCode\QrCode;
use function Psy\debug;

class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
            'captcha' => [
                'class' => 'yii\captcha\CaptchaAction',
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * Login action.
     *
     * @return Response|string
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';
        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return Response|string
     */
    public function actionContact()
    {
        $model = new ContactForm();
        if ($model->load(Yii::$app->request->post()) && $model->contact(Yii::$app->params['adminEmail'])) {
            Yii::$app->session->setFlash('contactFormSubmitted');

            return $this->refresh();
        }
        return $this->render('contact', [
            'model' => $model,
        ]);
    }

    /**
     * Displays about page.
     *
     * @return string
     */
    public function actionAbout()
    {
        return $this->render('about');
    }

    function isUrlAvailable($url)
    {
        if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) {
            return [
                'success' => false,
                'message' => 'Некорректный URL'
            ];
        }

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_USERAGENT => 'Mozilla/5.0',
        ]);

        curl_exec($ch);

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        return $httpCode >= 200 && $httpCode < 400;
    }

    function generateCode($length = 6)
    {
        return substr(md5(uniqid()), 0, $length);
    }

    public function actionCreate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $url = Yii::$app->request->post('url');

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return ['error' => 'Некорректный URL'];
        }

        if (!$this->isUrlAvailable($url)) {
            return ['error' => 'Данный URL не доступен'];
        }

        $shortUrl = Yii::$app->request->hostInfo . '/' . $this->generateCode();
        $qr = $this->generateQr($shortUrl);

        $model = Url::findOne(['url' => $url]) ?: new Url();
        $model->url = $url;
        $model->short_url = $shortUrl;
        $model->qr_code = $qr;
        $model->created_at = date('Y-m-d H:i:s');
        $model->save();

        return [
            'short_url' => $shortUrl,
            'qr' => $qr
        ];
    }

    private function generateQr($url)
    {
        $qrCode = new QrCode($url);

        $writer = new PngWriter();
        $result = $writer->write($qrCode);

        return $result->getDataUri();
    }

    public function actionRedirect($code)
    {
        $shortUrl = Yii::$app->request->hostInfo . '/' . $code;
        $model = Url::findOne(['short_url' => $shortUrl]);

        if (!$model) {
            throw new \yii\web\NotFoundHttpException('URL not found');
        }

        $ip = Yii::$app->request->userIP;

        $log = UrlLog::find()
            ->where([
                'url_id' => $model->id,
                'ip' => $ip
            ])
            ->one();

        if ($log) {
            $log->updateCounters(['count' => 1]);
        } else {
            $log = new UrlLog();
            $log->url_id = $model->id;
            $log->ip = $ip;
            $log->count = 1;
            $log->created_at = date('Y-m-d H:i:s');
            $log->save();
        }

        return $this->redirect($model->url);
    }
}
