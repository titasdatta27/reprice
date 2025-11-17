<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OpenAiService
{
    protected $key;
    protected $base = 'https://api.openai.com/v1';

    public function __construct()
    {
        $this->key = config('services.openai.key') ?? env('OPENAI_API_KEY');
        if (!$this->key) {
            throw new \Exception("OPENAI_API_KEY not set in .env or services.php");
        }
    }

    /**
     * Call OpenAI Chat API
     *
     * @param array $messages Array of messages: [["role"=>"system","content"=>"..."], ["role"=>"user","content"=>"..."]]
     * @param array $options Optional parameters: temperature, max_tokens, model
     * @return array API response
     */
    public function chat(array $messages, array $options = []): array
    {
        $payload = array_merge([
            'model' => 'gpt-4',
            'messages' => $messages,
            // Remove temperature if not supported, or set to 1
            'temperature' => 0,
        ], $options['extra'] ?? []);


        $resp = Http::withToken($this->key)
            ->acceptJson()
            ->post($this->base . '/chat/completions', $payload);

        if (!$resp->ok()) {
            throw new \Exception("OpenAI API error: " . $resp->body());
        }

        return $resp->json();
    }
}
