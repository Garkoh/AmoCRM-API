<?php
//
//
//
//ini_set('display_errors', 1);
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);
//
//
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
//
//
///** Соберем данные для запроса */
//$data = [
//    'client_id' => $config['amocrm']['client_id'],
//    'client_secret' => $config['amocrm']['client_secret'],
//    'grant_type' => 'authorization_code',
//    'code' => 'def50200b4a1d1b620517a4adfc347b57f6e273ecac467dfc65785f74b76da6d6cb8679cd3ad406b93655b1934163003b77b7c2d420957a44e8f869196813d42a1f0cb214d0785e4e258c304e0b929e69b4803a4d0e9fda1b579e605103a5e5fa31ef6db45d4b36507e5fce53d16985e1e64e06a337da70387646646d439a8c93eb48bfa3f9c144fce8322a31809f2d70fb7ebf664a91dbe78f5005ce283ec8b673ab795a1694c32fd691d8dbcadd0ca1ae06cf26c66cf9b9bb50d946b40adb424b47b523bf12740bfee00d3b29415a52e3a81704ffd2328f4d6338c89d1a2d5a054906f2aabd04087c72368f92f0917d1a424fe736509a65785b56e120f25fffa9e04e0cd3847cb648907f92f4cf9b052271790a5a7fd1632cff6ab5e5204914fa2f44b599b4bfbf2ee57ac995fdce7578af8c5f2606d95e7dcd94716a72297c014dc1cd9aa679969d32b86a91473a549b482c4fce57711be64a5c790ce13236fbca1efa06a871fd0c8e96fe4107a3aa7f6a11f4259ab0a8a611cd6bbbc0dccd1bf16b09d962ef89de6e745e355e3c4132323d0170a23a157d4dba66cc83f2facad6414c4000226e589133498bff07fb9a52a8fca78dc6560a942b1239e80f3e890a6d2080374195e6c6742d95e4449df21eee9865dfa3f2c6078a95afca455d5c3aa28301eb6dceeb9631375b62719a8232c39655d060fa84b0219ac69ac',
//    'redirect_uri' => $config['amocrm']['redirect_uri'],
//];
//
///**
// * Нам необходимо инициировать запрос к серверу.
// * Воспользуемся библиотекой cURL (поставляется в составе PHP).
// * Вы также можете использовать и кроссплатформенную программу cURL, если вы не программируете на PHP.
// */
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
//    400 => 'Bad request',
//    401 => 'Unauthorized',
//    403 => 'Forbidden',
//    404 => 'Not found',
//    500 => 'Internal server error',
//    502 => 'Bad gateway',
//    503 => 'Service unavailable',
//];
//
//try
//{
//    /** Если код ответа не успешный - возвращаем сообщение об ошибке  */
//    if ($code < 200 || $code > 204) {
//        throw new Exception(isset($errors[$code]) ? $errors[$code] : 'Undefined error', $code);
//    }
//}
//catch(\Exception $e)
//{
//    die('Ошибка: ' . $e->getMessage() . PHP_EOL . 'Код ошибки: ' . $e->getCode());
//}
//
///**
// * Данные получаем в формате JSON, поэтому, для получения читаемых данных,
// * нам придётся перевести ответ в формат, понятный PHP
// */
//$response = json_decode($out, true);
//
//$tokens = [
//    'access_token' => $response['access_token'],
//    'refresh_token' => $response['refresh_token'],
//    'token_type' => $response['token_type'],
//    'expires_in' => $response['expires_in'],
//];
//
////$access_token = $response['access_token']; //Access токен
////$refresh_token = $response['refresh_token']; //Refresh токен
////$token_type = $response['token_type']; //Тип токена
////$expires_in = $response['expires_in']; //Через сколько действие токена истекает
//
//require_once __DIR__ . '/database.php';
//
//$tokenStorage = new AmoCrmTokenStorageDb($pdo);
//
//$tokenStorage->saveTokens($domain, $tokens);


class AmoCrmAuthManager
{
    private $config;
    private $pdo;
    private $tokenStorage;
    private $domain;

    private $authorizationCode;

    public function __construct(string $authorizationCode)
    {
        $this->authorizationCode = $authorizationCode;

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

    public function requestAccessToken(): array
    {
        $data = [
            'client_id' => $this->config['amocrm']['client_id'],
            'client_secret' => $this->config['amocrm']['client_secret'],
            'grant_type' => 'authorization_code',
            'code' => $this->authorizationCode,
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
        if (!$response) {
            throw new Exception('Ошибка при разборе JSON ответа от сервера');
        }

        $tokens = [
            'access_token' => $response['access_token'] ?? null,
            'refresh_token' => $response['refresh_token'] ?? null,
            'token_type' => $response['token_type'] ?? null,
            'expires_in' => $response['expires_in'] ?? null,
        ];

        // Сохраняем полученные токены в базу
        $this->tokenStorage->saveTokens($this->domain, $tokens);

        return $tokens;
    }
}

// Использование класса:
// Вставьте сюда реальный authorization code который вы получили
$authorizationCode = 'def50200190400aff21dab1a557a4c6561f0cd92f2af8ac3e596062d4330d030cdef5050879ed49ed326cf78c666a604b1d1d9b55f33c01638484399b08cd1db9af39968824a0a4ee032a65e06d8a55f0e24fe0d29abb09573cdd180463f0024a85cdf7fd02cc8633b9503155c313a3a3e7f45c78f08c10f77d511c8f2ac7d988741292b458446a23c81307693ad3ed7bcf5f8a0b3206ac93ab108ff61a04fab343d65038e784cc45a076029218c21d9da008ca7a3ef38a3aa0ec7e092828d1f4b93b24cd8d62b5eb7b3c110c55137af1c1357a1de899b048398250773a79d31d7a2bde38a70398626cdb88c86f267c26da3524589376aacc1c32e6221b9812c76082627173cd86b7e48cc59a1864fb61dd0b07e90f2c52f8e7340f0088e0fb55723b0977e7b651732486c67314a61cc11374f5f5b263ba3e7671d02b7bb51e8ab935581a9312a5883eaa39c747ecc64b607b196f08a7abd3028f6f70b0135edec5135aa640352b708a15c9763fa8127df3089508712707baef76c1a1dbdd664b0e0802c800c27717215efc151c004307fe3f41ede425a4d9cab03eab67e8b120ef8987306444fa7d7eafe5849dca3420d56678b3294c0709031c06600f49e59c05e82fc964e66b038d6da3ffda52fe9fbb8eda23dd1574ea96a76058da729303f68dd0fab923324b6786e563f3fbf8a7800385de9b8ed81fd30de799d0079';

try {
    $authManager = new AmoCrmAuthManager($authorizationCode);
    $tokens = $authManager->requestAccessToken();
    print_r($tokens);
} catch (Exception $e) {
    die('Ошибка: ' . $e->getMessage() . PHP_EOL . 'Код ошибки: ' . $e->getCode());
}
