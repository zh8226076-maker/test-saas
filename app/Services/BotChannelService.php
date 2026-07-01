<?php

namespace App\Services;

use Akaunting\Setting\Support\Arr;
use App\Enums\BotChannel\BotChannelStatusEnum;
use App\Enums\ChannelPlatformEnum;
use App\Repositories\BotChannelRepository;
use App\Services\Service;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Support\Core\LineBotManager;

class BotChannelService extends Service
{
    public function __construct(protected BotChannelRepository $botChannelRepository) {}

    public function saveBotChannel(array $attributes, string|int $id = null)
    {
        $record = $this->botChannelRepository->findOrNew($id);

        if (!$record->exists) {
            $record->fill([
                'platform' => $attributes['platform'],
            ]);
        }

        $gate = match ($record->platform) {
            ChannelPlatformEnum::Line官方帳號 => true,
            ChannelPlatformEnum::Facebook => Gate::allows('manage'),
            ChannelPlatformEnum::Instagram => Gate::allows('manage'),
            ChannelPlatformEnum::Telegram => Gate::allows('manage'),
            default => true,
        };

        if (!$gate) throw new \Exception('您沒有足夠的權限來進行這項操作');

        if ($record->platform === ChannelPlatformEnum::Line官方帳號) {
            $manager = LineBotManager::config($channelSecret = $attributes['channel_secret'], $channelAccessToken = $attributes['channel_access_token']);

            $response = $manager->getBotInfo();

            $record->fill([
                'id'                    => $channelId = $attributes['channel_id'],
                'name'                  => $response->json('displayName'),
                'picture_url'           => $response->json('pictureUrl'),
                // 額外
                'basic_id'              => $response->json('basicId'),
                'channel_id'            => $channelId,
                'channel_secret'        => $channelSecret,
                'channel_access_token'  => $channelAccessToken,
                'client_id'             => $attributes['client_id'] ?? null,
                'client_secret'         => $attributes['client_secret'] ?? null,
            ]);

            $record->save();

            return $record;
        }

        if ($record->platform === ChannelPlatformEnum::Telegram) {
            // 參考文件：https://core.telegram.org/bots/api#getme
            $response = Http::baseUrl('https://api.telegram.org/bot' . ($accessToken = $attributes['access_token']))->get('/getMe');

            if (!$response->ok()) throw new \Exception($response->json('description', $response->body()));

            // $responseProfile = Http::baseUrl('https://api.telegram.org/bot' . $accessToken)->get('/getUserProfilePhotos?user_id=' . $response->json('result.id'));

            // $photo = $responseProfile->collect('result.photos.0')->reduce(fn ($carry, $item) => is_null($carry) || $item['file_size'] < $carry['file_size'] ? $item : $carry);

            // $responseFile = Http::baseUrl('https://api.telegram.org/bot' . ($accessToken = $attributes['access_token']))->get('/getFile?file_id=' . $photo['file_id']);

            // $responseDownload = Http::baseUrl('https://api.telegram.org/file/bot' . $accessToken)->get($responseFile->json('result.file_path'));

            $record->fill([
                'id'                    => $response->json('result.id'),
                'name'                  => $response->json('result.first_name'),
                'picture_url'           => null,
                // 額外
                'username'              => $response->json('result.username'),
                'access_token'          => $accessToken,
                // 'picture_base64'        => 'data:image/jpeg;base64, ' . base64_encode($responseDownload->body()),
            ]);

            $record->save();

            return $record;
        }

        throw new \Exception('不支援的平台');
    }


    public function authorize(string $platform, string $accessToken)
    {
        $fields = match (ChannelPlatformEnum::tryFrom($platform)) {
            ChannelPlatformEnum::Facebook => 'global_brand_page_name,name,tasks,access_token,category,category_list,picture,is_webhooks_subscribed,has_transitioned_to_new_page_experience',
            ChannelPlatformEnum::Instagram => 'instagram_business_account,global_brand_page_name,name,tasks,access_token,category,category_list,picture,is_webhooks_subscribed,has_transitioned_to_new_page_experience',
            default => throw new \Exception('不支援的平台'),
        };

        $response = Http::get('https://graph.facebook.com/me/accounts', [
            'fields' => $fields,
            'access_token' => $accessToken,
        ]);

        foreach ($response->json('data') as $account) {
            $record = $this->botChannelRepository->findOrNew($pageId = $account['id']);

            if (!$record->exists) $record->fill(['platform' => ChannelPlatformEnum::Facebook]);

            $record->fill([
                'id'                => $pageId,
                'name'              => $account['name'],
                'picture_url'       => Arr::get($account, 'picture.data.url'),
                // 額外
                'page_id'           => $pageId,
                'page_access_token' => $account['access_token'],
            ]);

            $record->save();

            $this->setConnect($record->getKey());

            if (isset($account['instagram_business_account']['id'])) {
                $response = Http::get('https://graph.facebook.com/' . $account['instagram_business_account']['id'], [
                    'fields' => 'followers_count,username,profile_picture_url',
                    'access_token' => $accessToken,
                ]);

                $record = $this->botChannelRepository->findOrNew($pageId = $response->json('id'));

                if (!$record->exists) $record->fill(['platform' => ChannelPlatformEnum::Instagram]);

                $record->fill([
                    'id'                    => $pageId,
                    'name'                  => $username = $response->json('username'),
                    'picture_url'           => $response->json('profile_picture_url'),
                    // 額外
                    'username'              => $username,
                    'page_id'               => $account['id'],
                    'page_access_token'     => $account['access_token'],
                ]);

                $record->save();

                $this->setConnect($record->getKey());
            }
        }
    }

    public function setConnect(string|int $id)
    {
        $record = $this->botChannelRepository->findOrFail($id);

        if ($record->platform === ChannelPlatformEnum::Line官方帳號) {
            $manager = LineBotManager::config($channelSecret = $record['channel_secret'], $record['channel_access_token']);

            $endpoint = secure_url(config('app.url') . route('line.webhook', ['channel' => $record], false));

            $manager->testWebhookEndpoint($endpoint);

            $manager->setWebhookEndpoint($endpoint);

            $record->fill([
                'status' => BotChannelStatusEnum::運作中,
            ]);

            if (isset($record['client_id']) && isset($record['client_secret'])) {
                $record->fill([
                    'client_access_token' => $accessToken = $manager->getAccessToken($record['client_id'], $record['client_secret']),
                    'liff_webview' => $manager->createLiffApps($accessToken, 'tall', config('services.liff.url'), "Tall LIFF ({$record->id})"),
                ]);
            }

            $record->save();

            return;
        }

        if ($record->platform === ChannelPlatformEnum::Facebook) {
            $response = Http::post('https://graph.facebook.com/' . $record->page_id . '/subscribed_apps', [
                'access_token' => $record->page_access_token,
                'subscribed_fields' => 'feed,mention,name,picture,category,description,conversations,feature_access_list,standby,messages,messaging_account_linking,message_echoes,messaging_game_plays,messaging_optins,messaging_optouts,messaging_payments,messaging_postbacks,messaging_pre_checkouts,message_reads,messaging_referrals,messaging_handovers,messaging_policy_enforcement,messaging_feedback,messaging_appointments,messaging_direct_sends,founded,company_overview,mission,products,general_info,leadgen_fat,location,hours,parking,public_transit,page_about_story,phone,email,website,ratings,attire,payment_options,culinary_team,general_manager,price_range,awards,hometown,current_location,bio,affiliation,birthday,personal_info,personal_interests,publisher_subscriptions,members,checkins,page_upcoming_change,page_change_proposal,merchant_review,product_review,videos,live_videos,video_text_question_responses,registration',
            ]);

            if (!$response->ok()) throw new \Exception($response->collect('error')->get('message'));

            $record->update(['status' => BotChannelStatusEnum::運作中]);

            return;
        }

        if ($record->platform === ChannelPlatformEnum::Instagram) {
            $response = Http::post('https://graph.facebook.com/' . $record->page_id . '/subscribed_apps', [
                'access_token' => $record->page_access_token,
                'subscribed_fields' => 'feed,mention,name,picture,category,description,conversations,feature_access_list,standby,messages,messaging_account_linking,message_echoes,messaging_game_plays,messaging_optins,messaging_optouts,messaging_payments,messaging_postbacks,messaging_pre_checkouts,message_reads,messaging_referrals,messaging_handovers,messaging_policy_enforcement,messaging_feedback,messaging_appointments,messaging_direct_sends,founded,company_overview,mission,products,general_info,leadgen_fat,location,hours,parking,public_transit,page_about_story,phone,email,website,ratings,attire,payment_options,culinary_team,general_manager,price_range,awards,hometown,current_location,bio,affiliation,birthday,personal_info,personal_interests,publisher_subscriptions,members,checkins,page_upcoming_change,page_change_proposal,merchant_review,product_review,videos,live_videos,video_text_question_responses,registration',
            ]);

            if (!$response->ok()) throw new \Exception($response->collect('error')->get('message'));

            $record->update(['status' => BotChannelStatusEnum::運作中]);

            return;
        }

        if ($record->platform === ChannelPlatformEnum::Telegram) {
            // 參考文件：https://core.telegram.org/bots/api#setwebhook
            $response = Http::baseUrl('https://api.telegram.org/bot' . $record['access_token'])->post('/setWebhook', [
                'url' => secure_url(config('app.url') . route('telegram.webhook', ['channel' => $record], false)),
            ]);

            if (!$response->ok()) throw new \Exception($response->json('description', $response->body()));

            $record->update(['status' => BotChannelStatusEnum::運作中]);

            return;
        }

        throw new \Exception('不支援的平台');
    }

    public function setDisconnect(string|int $id)
    {
        $record = $this->botChannelRepository->findOrFail($id);

        if ($record->platform === ChannelPlatformEnum::Line官方帳號) {
            $manager = LineBotManager::config($record->channel_secret, $record->channel_access_token);

            if (isset($record['client_access_token']) && isset($record['liff_webview']) && $manager->deleteLiffApps($record['client_access_token'], $record['liff_webview'])) {
                $record->unsetMeta('client_access_token', 'liff_webview');
            }

            $record->fill(['status' => null]);

            $record->save();

            return;
        }

        if ($record->platform === ChannelPlatformEnum::Facebook) {
            $response = Http::delete('https://graph.facebook.com/' . $record->page_id . '/subscribed_apps', [
                'access_token' => $record->page_access_token,
            ]);

            if (!$response->ok()) throw new \Exception($response->collect('error')->get('message'));

            $record->whereMeta('page_id', $record->page_id)->update(['status' => null]);

            return;
        }

        if ($record->platform === ChannelPlatformEnum::Instagram) {
            $response = Http::delete('https://graph.facebook.com/' . $record->page_id . '/subscribed_apps', [
                'access_token' => $record->page_access_token,
            ]);

            if (!$response->ok()) throw new \Exception($response->collect('error')->get('message'));

            $record->whereMeta('page_id', $record->page_id)->update(['status' => null]);

            return;
        }

        throw new \Exception('不支援的平台');
    }

    public function getFollowerIds(string|int $id)
    {
        $record = $this->botChannelRepository->findOrFail($id);

        if ($record->platform !== ChannelPlatformEnum::Line官方帳號) {
            throw new \Exception('不支援的平台');
        }

        $manager = LineBotManager::config($record->channel_secret, $record->channel_access_token);

        $response = $manager->getAllFollowerIds();

        return $response->json();
    }
}
