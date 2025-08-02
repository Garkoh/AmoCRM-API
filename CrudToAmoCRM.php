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

    public function createLead(array $leadData): array
    {
        return $this->sendRequest('/leads', 'POST', [$leadData]);
    }

    public function getLead(int $leadId): array
    {
        return $this->sendRequest("/leads/{$leadId}", 'GET');
    }

    public function getLeads(array $queryParams = []): array
    {
        $query = $queryParams ? '?' . http_build_query($queryParams) : '';
        return $this->sendRequest("/leads{$query}", 'GET');
    }

    public function updateLead(int $leadId, array $leadData): array
    {
        $leadData['id'] = $leadId;
        // Для массового обновления нужен массив, even if updating one
        return $this->sendRequest('/leads', 'PATCH', [$leadData]);
    }

    public function deleteLead(int $leadId): bool
    {
        // AmoCRM поддерживает только "мягкое удаление" через PATCH — устанавливая is_deleted= true,
        // но через DELETE можно убрать сделку, возвращает 204 No Content при успехе
        $this->sendRequest("/leads/{$leadId}", 'DELETE');
        return true;
    }

    private function sendRequest(string $endpoint, string $method = 'GET', array $data = null)
    {
        $url = $this->apiBaseUrl . $endpoint;
        $curl = curl_init($url);

        $headers = [
            "Authorization: Bearer {$this->accessToken}",
            "Content-Type: application/json"
        ];

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

        switch ($method) {
            case 'POST':
                curl_setopt($curl, CURLOPT_POST, true);
                curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
                break;
            case 'PATCH':
                curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'PATCH');
                curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
                break;
            case 'DELETE':
                curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'DELETE');
                break;
            default:
                // GET по умолчанию
                break;
        }

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($method === 'DELETE') {
            if ($httpCode === 204) return true;
            throw new Exception("Ошибка при удалении сделки: HTTP {$httpCode} - {$response}");
        }

        $result = json_decode($response, true);

        if ($httpCode >= 200 && $httpCode < 300) {
            return $result;
        } else {
            $msg = isset($result['title']) ? $result['title'] : $response;
            throw new Exception("Ошибка запроса: HTTP {$httpCode} - {$msg}");
        }
    }
}


$accessToken = 'ваш_access_token';
$subdomain = 'ваш_поддомен';

$manager = new AmoCrmLeadManager($accessToken, $subdomain);

// CREATE
$newLead = [
    'name' => 'Новая сделка',
    'price' => 20000,
];
$result = $manager->createLead($newLead);
$leadId = $result['_embedded']['leads'][0]['id'];
echo "Создана сделка ID: {$leadId}\n";

// READ ONE
$leadInfo = $manager->getLead($leadId);
print_r($leadInfo);

// READ LIST
$leads = $manager->getLeads(['limit' => 10]);
print_r($leads);

// UPDATE
$update = [
    'name' => 'Обновленное имя сделки',
    'price' => 25000,
];
$updated = $manager->updateLead($leadId, $update);
print_r($updated);

// DELETE
$deleted = $manager->deleteLead($leadId);
echo $deleted ? "Сделка удалена\n" : "Ошибка удаления\n";
