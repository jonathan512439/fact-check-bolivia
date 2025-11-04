<?php

namespace App\Services;

use GuzzleHttp\Client;

/**
 * Cliente HTTP del microservicio de ML.
 * Encapsula timeouts/errores y provee un método de predicción estable.
 */
class MLClientService
{
    private Client $http;
    public function __construct()
    {
        $this->http = new Client([
            'timeout' => (float) env('ML_TIMEOUT', 8.0),
            'connect_timeout' => (float) env('ML_CONNECT_TIMEOUT', 4.0),
            'http_errors' => false,
        ]);
    }

    /**
     * Invoca el endpoint /predict del servicio ML.
     *
     * @param string $title  Título o encabezado de la noticia
     * @param string $text   Texto/cuerpo a clasificar
     * @return array{label: (string|null), confidence: (float|null), model_version: (string|null)}
     */
    public function predict(string $title, string $text): array
    {
        $url = rtrim(config('services.ml.url', env('ML_SERVICE_URL', '')), '/').'/predict';
        if ($url === '/predict') {
            return ['label'=>null,'confidence'=>null,'model_version'=>null];
        }

        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
        $token = config('services.ml.token', env('ML_SERVICE_TOKEN'));
        if ($token) $headers['Authorization'] = "Bearer {$token}";

        try {
            $res = $this->http->post($url, [
                'headers' => $headers,
                'json' => ['title'=>$title, 'text'=>$text],
            ]);

            if ($res->getStatusCode() !== 200) {
                return ['label'=>null,'confidence'=>null,'model_version'=>null];
            }
            $data = json_decode((string)$res->getBody(), true);
            return [
                'label'         => $data['label']        ?? null,
                'confidence'    => $data['confidence']   ?? null,
                'model_version' => $data['model_version']?? null,
            ];
        } catch (\Throwable $e) {
            return ['label'=>null,'confidence'=>null,'model_version'=>null];
        }
    }
}
