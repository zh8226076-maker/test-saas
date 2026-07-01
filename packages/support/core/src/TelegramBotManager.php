<?php

namespace Support\Core;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TelegramBotManager extends AbstractManager
{
    /** @var \Illuminate\Http\Client\PendingRequest */
    protected $httpClient;

    /** @var \Illuminate\Http\Client\PendingRequest */
    protected $httpClientFile;

    public static function create(string $accessToken)
    {
        $instance = new self();

        return $instance->configure($accessToken);
    }

    public function configure(string $accessToken)
    {
        $this->httpClient = Http::baseUrl('https://api.telegram.org/bot' . $accessToken);

        $this->httpClientFile = Http::baseUrl('https://api.telegram.org/file/bot' . $accessToken);

        return $this;
    }

    public function parseEvent(Request $request)
    {
        // https://core.telegram.org/bots/api#update
        return $request->input();
    }

    public function sendMessage(string $to, array $message)
    {
        // 參考文件：https://core.telegram.org/bots/api#sendmessage
        $response = $this->httpClient->post('/sendMessage', [
            'chat_id' => $to,
            ...$message,
        ]);

        return $this->response($response);
    }

    public function sendPhoto(string $to, array $message)
    {
        // https://core.telegram.org/bots/api#sendphoto
        $response = $this->httpClient->post('/sendPhoto', [
            'chat_id' => $to,
            ...$message,
        ]);

        return $this->response($response);
    }

    public function setMyCommands(array $commands)
    {
        // https://core.telegram.org/bots/api#setmycommands
        $response = $this->httpClient->post('/setMyCommands', [
            'commands' => $commands,
        ]);

        return $this->response($response);
    }

    public function deleteMyCommands()
    {
        // https://core.telegram.org/bots/api#deletemycommands
        $response = $this->httpClient->post('/deleteMyCommands');

        return $this->response($response);
    }

    public function downloadMediaUrl(string $fileId, string $path, string $disk = 'public'): string
    {
        try {
            $response = $this->httpClient->post('/getFile', [
                'file_id' => $fileId,
            ]);

            $path .= '/' . $response->json('result.file_unique_id');

            $responseFile = $this->httpClientFile->get($response->json('result.file_path'));

            $path .= '/' . $response->json('result.file_path');

            \Illuminate\Support\Facades\Storage::disk($disk)->put($path, $responseFile->body());
        } catch (\Exception $e) {
        }

        return \Illuminate\Support\Facades\Storage::disk($disk)->url($path);
    }
}
