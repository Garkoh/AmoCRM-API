<?php

class AmoCrmLeadManager
{
    private $accessToken;
    private $subdomain;
    private $apiBaseUrl;

    public function __construct(string $accessToken, string $subdomain)
    {
        $this->accessToken = $accessToken;
        $this->subdomain = $subdomain;
        $this->apiBaseUrl = "https://{$subdomain}.amocrm.ru/api/v4";
    }


    public function getPipelinesWithStatuses(): array
    {
        $url = $this->apiBaseUrl . '/leads/pipelines';
        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$this->accessToken}",
            "Content-Type: application/json"
        ]);
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($httpCode >= 200 && $httpCode < 300) {
            $result = json_decode($response, true);
            return $result['_embedded']['pipelines'] ?? [];
        } else {
            throw new Exception("Ошибка при получении воронок: HTTP {$httpCode}");
        }
    }

    /**
     * Создать сделку.
     *
     * @param array $leadData Массив с данными сделки, например:
     * [
     *   'name' => 'Новая сделка',
     *   'price' => 10000,
     *   'status_id' => 123456,
     *   'pipeline_id' => 654321,
     *   'responsible_user_id' => 111111,
     *   '_embedded' => ['contacts' => [['id' => 222222]]]
     * ]
     *
     * @return array Ответ API или исключение при ошибке.
     * @throws Exception
     */
    public function createLead(array $leadData): array
    {
        $url = $this->apiBaseUrl . '/leads';

        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$this->accessToken}",
            "Content-Type: application/json"
        ]);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($leadData));

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($httpCode >= 200 && $httpCode < 300) {
            $result = json_decode($response, true);
            if ($result === null) {
                throw new Exception('Ошибка декодирования ответа от сервера');
            }
            return $result;
        } else {
            throw new Exception("Ошибка создания сделки: HTTP {$httpCode} - {$response}");
        }
    }
}

$config = include __DIR__ . '/config.php';

$dsn = "mysql:host={$config['database']['host']};dbname={$config['database']['database']}";
$pdo = new PDO($dsn, $config['database']['username'], $config['database']['password']);

require_once __DIR__ . '/database.php';
$tokenStorage = new AmoCrmTokenStorageDb($pdo);
$result = $tokenStorage->loadTokens('https://wsgbkmz.amocrm.ru/oauth2/access_token');

$accessToken = $result['access_token'];
$subdomain = $config['amocrm']['subdomain'];

$leadManager = new AmoCrmLeadManager($accessToken, $subdomain);
//$manager = new AmoCrmLeadManager($accessToken, $subdomain);
//
//$pipelines = $manager->getPipelinesWithStatuses();

// Найти нужную воронку и статус по имени:

//$debugData = [];
//foreach ($pipelines as $pipeline) {
//    $pipelineData = [
//        'name' => $pipeline['name'],
//        'id' => $pipeline['id'],
//        'statuses' => []
//    ];
//
//    foreach ($pipeline['_embedded']['statuses'] as $status) {
//        $pipelineData['statuses'][] = [
//            'name' => $status['name'],
//            'id' => $status['id']
//        ];
//    }
//
//    $debugData[] = $pipelineData;
//}
//
//// Сохранить в файл
//file_put_contents('pipelines.json', json_encode($debugData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
//
//// Или вывести на экран
//header('Content-Type: application/json; charset=utf-8');
//echo json_encode($debugData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

$leadData = [[
    'name' => 'Бесполезный мусор',
    'price' => 1000,
    'status_id' => 78785450,   // например, "Неразобранное"
    'pipeline_id' => 9915902,
    // другие поля по желанию
]];

try {
    $result = $leadManager->createLead($leadData);
    echo "Сделка создана! ID: " . $result['_embedded']['leads'][0]['id'];
} catch (Exception $e) {
    echo 'Ошибка: ' . $e->getMessage();
}

//$leadData = [[
//    'name' => 'Тестовая сделка',
//    'price' => 15000,
//    'status_id' => 78785446,       // укажите ID вашего статуса
//    'pipeline_id' => 9915902,     // укажите ID вашей воронки
////    'responsible_user_id' => 111111, // укажите ID ответственного пользователя
//    // Можно добавить контакты или компании:
//    // '_embedded' => [
//    //     'contacts' => [
//    //         ['id' => 222222]
//    //     ],
//    // ],
//]];
//
//
//
//try {
//    $result = $leadManager->createLead($leadData);
//    echo "Сделка создана! ID: " . $result['_embedded']['leads'][0]['id'];
//} catch (Exception $e) {
//    echo 'Ошибка: ' . $e->getMessage();
//}
