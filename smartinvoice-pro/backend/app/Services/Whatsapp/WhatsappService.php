<?php

namespace App\Services\Whatsapp;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

/**
 * WhatsApp Cloud API client.
 * Reference: https://developers.facebook.com/docs/whatsapp/cloud-api
 */
class WhatsappService
{
    private string $base;
    private string $phoneId;
    private string $token;

    public function __construct()
    {
        $this->base    = rtrim(env('WHATSAPP_API_URL'), '/');
        $this->phoneId = env('WHATSAPP_PHONE_NUMBER_ID', '');
        $this->token   = env('WHATSAPP_ACCESS_TOKEN', '');
    }

    public function sendTemplate(string $to, string $templateName, array $components = [], string $lang = 'en'): array
    {
        return $this->call([
            'messaging_product' => 'whatsapp',
            'to'                => $this->normalize($to),
            'type'              => 'template',
            'template'          => [
                'name'       => $templateName,
                'language'   => ['code' => $lang],
                'components' => $components,
            ],
        ]);
    }

    public function sendDocument(string $to, string $linkOrId, string $caption = '', string $filename = 'document.pdf'): array
    {
        return $this->call([
            'messaging_product' => 'whatsapp',
            'to'                => $this->normalize($to),
            'type'              => 'document',
            'document'          => array_filter([
                'link'     => str_starts_with($linkOrId, 'http') ? $linkOrId : null,
                'id'       => !str_starts_with($linkOrId, 'http') ? $linkOrId : null,
                'caption'  => $caption,
                'filename' => $filename,
            ]),
        ]);
    }

    private function call(array $body): array
    {
        if (!$this->phoneId || !$this->token) {
            Log::warning('WhatsApp credentials missing — message skipped.', $body);
            return ['skipped' => true];
        }
        $client = new Client(['timeout' => 10]);
        $res = $client->post("{$this->base}/{$this->phoneId}/messages", [
            'headers' => [
                'Authorization' => "Bearer {$this->token}",
                'Content-Type'  => 'application/json',
            ],
            'json' => $body,
            'http_errors' => false,
        ]);
        $out = json_decode((string) $res->getBody(), true);
        if ($res->getStatusCode() >= 400) {
            Log::error('WhatsApp send failed', ['status' => $res->getStatusCode(), 'body' => $out]);
        }
        return $out ?? [];
    }

    private function normalize(string $mobile): string
    {
        $m = preg_replace('/\D/', '', $mobile);
        if (str_starts_with($m, '0'))  $m = substr($m, 1);
        if (strlen($m) === 10)         $m = '91' . $m;
        return $m;
    }
}
