<?php

/** @var yii\web\View $this */

$this->title = 'My Yii Application';
?>
<div class="site-index">

    <div class="body-content">

        <?php
        use yii\helpers\Url;

        $this->title = 'Short URL + QR';
        ?>

        <div class="site-index container mt-5">

            <h1 class="mb-4">Сервис коротких ссылок + QR</h1>

            <div class="card p-4">
                <div class="form-group mb-3">
                    <input type="text" id="url-input" class="form-control" placeholder="Введите URL (https://example.com)">
                </div>

                <button id="generate-btn" class="btn btn-primary">
                    OK
                </button>
            </div>

            <div id="result" class="mt-4"></div>

        </div>

    </div>
</div>

<?php
$createUrl = Url::to(['site/create']);

$js = <<<JS
$('#generate-btn').on('click', function() {
    let url = $('#url-input').val();

    $('#result').html('<div class="text-muted">Обработка...</div>');

    $.ajax({
        url: '$createUrl',
        type: 'POST',
        data: { url: url },
        success: function(res) {
            if (res.error) {
                $('#result').html('<div class="alert alert-danger">' + res.error + '</div>');
            } else {
                $('#result').html(`
                    <div class="card p-4 text-center">
                        <h5>Ваша короткая ссылка:</h5>
                        <a href="\${res.short_url}" target="_blank">\${res.short_url}</a>
                        
                        <div class="mt-3">
                            <img src="\${res.qr}" alt="QR Code"/>
                        </div>
                    </div>
                `);
            }
        },
        error: function() {
            $('#result').html('<div class="alert alert-danger">Ошибка сервера</div>');
        }
    });
});
$('#url-input').on('keypress', function(e) {
    if (e.which === 13) {
        $('#generate-btn').click();
    }
});
JS;

$this->registerJs($js);
?>