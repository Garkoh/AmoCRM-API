<?php


class AmoCrmTokenManager
{
    private $config;
    private $pdo;
    private $tokenStorage;
    private $domain;

    public function __construct()
    {
        $this->config = include __DIR__ . '/config.php';
        $dsn = "mysql:host={$this->config['database']['host']};dbname={$this->config['database']['database']}";
        $this->pdo = new PDO($dsn, $this->config['database']['username'], $this->config['database']['password']);

        require_once __DIR__ . '/database.php';

        if (!class_exists('AmoCrmTokenStorageDb')) {
            throw new Exception('Класс AmoCrmTokenStorageDb не найден. Проверьте подключение файла database.php');
        }
        $this->tokenStorage = new AmoCrmTokenStorageDb($this->pdo);

        $subdomain = $this->config['amocrm']['subdomain'];
        $this->domain = 'https://' . $subdomain . '.amocrm.ru/oauth2/access_token';
    }

    public function getRefreshToken()
    {
        $result = $this->tokenStorage->loadTokens($this->domain);
        return $result['refresh_token'] ?? null;
    }

    public function refreshTokens()
    {
        $refreshToken = $this->getRefreshToken();

        if (!$refreshToken) {
            throw new Exception('Refresh token not found in DB for domain: ' . $this->domain);
        }

        $data = [
            'client_id' => $this->config['amocrm']['client_id'],
            'client_secret' => $this->config['amocrm']['client_secret'],
            'grant_type' => 'authorization_code',
            'refresh_token' => $refreshToken,
            'redirect_uri' => $this->config['amocrm']['redirect_uri'],
        ];

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_USERAGENT, 'amoCRM-oAuth-client/1.0');
        curl_setopt($curl, CURLOPT_URL, $this->domain);
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type:application/json']);
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 1);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 2);
        $out = curl_exec($curl);
        $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $code = (int)$code;
        $errors = [
            400 => 'Bad request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not found',
            500 => 'Internal server error',
            502 => 'Bad gateway',
            503 => 'Service unavailable',
        ];

        if ($code < 200 || $code > 204) {
            throw new Exception($errors[$code] ?? 'Undefined error', $code);
        }

        $response = json_decode($out, true);

        $tokens = [
            'access_token' => $response['access_token'],
            'refresh_token' => $response['refresh_token'],
            'token_type' => $response['token_type'],
            'expires_in' => $response['expires_in'],
        ];

        // Сохранение новых токенов в storage, если необходимо
        //$this->tokenStorage->saveTokens($this->domain, $tokens);

        return $tokens;
    }
}

try {
    // Создаём объект класса
    $manager = new AmoCrmTokenManager();

    // Вызываем метод для обновления токенов
    $tokens = $manager->refreshTokens();

    // Выводим полученные токены
    print_r($tokens);
} catch (Exception $e) {
    // Обрабатываем ошибки, если возникнут
    die('Ошибка: ' . $e->getMessage() . PHP_EOL . 'Код ошибки: ' . $e->getCode());
}


//
//$config = include __DIR__ . '/config.php';
//
//$dsn = "mysql:host={$config['database']['host']};dbname={$config['database']['database']}";
//
//$pdo = new PDO('mysql:host=127.0.0.1;dbname=AmoCrm_db', 'root', 'password');
//
//
//
//$subdomain = $config['amocrm']['subdomain']; //Поддомен нужного аккаунта
//$domain = 'https://' . $subdomain . '.amocrm.ru/oauth2/access_token'; //Формируем URL для запроса
//
//require_once __DIR__ . '/database.php';
//
//$tokenStorage = new AmoCrmTokenStorageDb($pdo);
//
//$result = $tokenStorage->loadTokens($domain);
//
//if ($result !== null) {
//    $refreshToken = $result['refresh_token'];
//    // Теперь переменная $refreshToken содержит нужный refresh_token
//} else {
//    // Записей для такого domain нет в базе
//    $refreshToken = null;
//}
//
//
///** Соберем данные для запроса */
//$data = [
//'client_id' => $config['amocrm']['client_id'],
//'client_secret' => $config['amocrm']['client_secret'],
//'grant_type' => 'authorization_code',
//'refresh_token' => $result['refresh_token'],
//'redirect_uri' => $config['amocrm']['redirect_uri'],
//];
//
///**
//* Нам необходимо инициировать запрос к серверу.
//* Воспользуемся библиотекой cURL (поставляется в составе PHP).
//* Вы также можете использовать и кроссплатформенную программу cURL, если вы не программируете на PHP.
//*/
//$curl = curl_init(); //Сохраняем дескриптор сеанса cURL
///** Устанавливаем необходимые опции для сеанса cURL  */
//curl_setopt($curl,CURLOPT_RETURNTRANSFER, true);
//curl_setopt($curl,CURLOPT_USERAGENT,'amoCRM-oAuth-client/1.0');
//curl_setopt($curl,CURLOPT_URL, $domain);
//curl_setopt($curl,CURLOPT_HTTPHEADER,['Content-Type:application/json']);
//curl_setopt($curl,CURLOPT_HEADER, false);
//curl_setopt($curl,CURLOPT_CUSTOMREQUEST, 'POST');
//curl_setopt($curl,CURLOPT_POSTFIELDS, json_encode($data));
//curl_setopt($curl,CURLOPT_SSL_VERIFYPEER, 1);
//curl_setopt($curl,CURLOPT_SSL_VERIFYHOST, 2);
//$out = curl_exec($curl); //Инициируем запрос к API и сохраняем ответ в переменную
//$code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
//curl_close($curl);
///** Теперь мы можем обработать ответ, полученный от сервера. Это пример. Вы можете обработать данные своим способом. */
//$code = (int)$code;
//$errors = [
//400 => 'Bad request',
//401 => 'Unauthorized',
//403 => 'Forbidden',
//404 => 'Not found',
//500 => 'Internal server error',
//502 => 'Bad gateway',
//503 => 'Service unavailable',
//];
//
//try
//{
///** Если код ответа не успешный - возвращаем сообщение об ошибке  */
//if ($code < 200 || $code > 204) {
//throw new Exception(isset($errors[$code]) ? $errors[$code] : 'Undefined error', $code);
//}
//}
//catch(\Exception $e)
//{
//die('Ошибка: ' . $e->getMessage() . PHP_EOL . 'Код ошибки: ' . $e->getCode());
//}
//
///**
//* Данные получаем в формате JSON, поэтому, для получения читаемых данных,
//* нам придётся перевести ответ в формат, понятный PHP
//*/
//$response = json_decode($out, true);
//
//$tokens = [
//'access_token' => $response['access_token'],
//'refresh_token' => $response['refresh_token'],
//'token_type' => $response['token_type'],
//'expires_in' => $response['expires_in'],
//];

//$access_token = $response['access_token']; //Access токен
//$refresh_token = $response['refresh_token']; //Refresh токен
//$token_type = $response['token_type']; //Тип токена
//$expires_in = $response['expires_in']; //Через сколько действие токена истекает

//$tokenStorage->saveTokens($domain, $tokens);