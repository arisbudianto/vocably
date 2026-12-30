<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Panggilan ke API chat yang kompatibel dengan OpenAI. Kunci API hanya ada di server. */
class AiClient
{
    /**
     * @return array<string, mixed>|null JSON jawaban model, atau null bila bukan objek JSON.
     *
     * @throws AiException bila layanan tidak bisa dihubungi atau menolak permintaan.
     */
    public function json(string $system, array $input, float $temperature): ?array
    {
        $config = config('services.ai');
        if (blank($config['key'])) {
            throw new AiException('OPENAI_API_KEY belum diisi.');
        }

        try {
            $response = Http::withToken($config['key'])->timeout($config['timeout'])->connectTimeout(10)
                ->post(rtrim($config['base_url'], '/').$config['path'], [
                    'model' => $config['model'],
                    'temperature' => $temperature,
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => json_encode($input, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new AiException('Layanan AI tidak bisa dihubungi: '.$e->getMessage(), previous: $e);
        }

        if ($response->failed()) {
            throw new AiException("Layanan AI menjawab {$response->status()}: ".mb_substr($response->body(), 0, 300));
        }
        $content = $response->json('choices.0.message.content');
        if (! is_string($content)) {
            throw new AiException('Jawaban layanan AI tidak berisi pesan.');
        }

        // Model kadang membungkus JSON dengan ``` walau sudah dilarang.
        $content = preg_replace(['/^```(?:json)?\s*/', '/\s*```$/'], '', trim($content));
        $decoded = json_decode($content, true);

        return is_array($decoded) && ! array_is_list($decoded) ? $decoded : null;
    }
}
