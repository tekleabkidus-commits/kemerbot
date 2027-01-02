<?php

declare(strict_types=1);

use App\Enums\MediaKind;
use App\Models\MediaFile;
use App\Models\User;
use App\Services\Bot\BotMessageService;
use App\Services\Rewards\RewardService;
use App\Services\SettingsService;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $settings = app(SettingsService::class);
    $settings->set('features', ['referrals' => true, 'polls' => true, 'mini_app' => true]);
    $settings->set('rewards.extra_menu_enabled', false);
    $settings->set('rewards.require_channel', false);
    $settings->set('channel.id', null);
});

function keyboardLabels(int $chatId): array
{
    $keyboard = fakeTelegram()->sentTo($chatId)[0]['params']['reply_markup']['keyboard'];

    return array_column(array_merge(...$keyboard), 'text');
}

it('shows Referral without the wallet buttons while friends are not paid for', function () {
    postWebhook(telegramMessageUpdate(9501, '/start'));

    expect(keyboardLabels(9501))->toBe(['⚽ Sport', '🎰 Casino', '🎁 Referral', '💬 Support', '🏠 Start'])
        ->and(fakeTelegram()->callsTo('getChatMember'))->toBeEmpty();

    postWebhook(telegramMessageUpdate(9501, '🎁 Referral'));
    $user = User::query()->where('tg_chat_id', 9501)->firstOrFail();
    expect(fakeTelegram()->lastSentTo(9501)['params']['text'])
        ->toContain("start=ref_{$user->id}")->not->toContain('ETB');
});

it('sends the invite reminder after the welcome while friends are not paid for', function () {
    app(BotMessageService::class)->set('referral_promo', ['text' => 'Invite: {referral_link}', 'enabled' => true]);
    postWebhook(telegramMessageUpdate(9502, '/start'));

    expect(fakeTelegram()->sentTo(9502))->toHaveCount(2)
        ->and(fakeTelegram()->lastSentTo(9502)['params']['text'])->toStartWith('Invite: https://t.me/');
});

it('hides Referral when invites are switched off', function () {
    app(SettingsService::class)->set('features', ['referrals' => false]);
    postWebhook(telegramMessageUpdate(9503, '/start'));

    expect(keyboardLabels(9503))->not->toContain('🎁 Referral');
});

it('counts an invited friend while rewards are off, and pays nothing', function () {
    $inviter = User::factory()->create();
    postWebhook(telegramMessageUpdate(9504, "/start ref_{$inviter->id}"));

    expect(User::query()->where('tg_chat_id', 9504)->firstOrFail()->referred_by_user_id)->toBe($inviter->id)
        ->and(DB::table('referral_rewards')->count())->toBe(0);
});

it('pays for an invited friend once when the channel gate is off', function () {
    app(SettingsService::class)->set('rewards.enabled', true);
    app(SettingsService::class)->set('rewards.eligible_since', now()->subMinute()->toIso8601String());
    $inviter = User::factory()->create();

    postWebhook(telegramMessageUpdate(9505, "/start ref_{$inviter->id}"));
    postWebhook(telegramMessageUpdate(9505, "/start ref_{$inviter->id}"));

    expect(app(RewardService::class)->stats($inviter))->toMatchArray(['qualified' => 1, 'balance_cents' => 200]);
});

it('still pays nothing for an unchecked friend when the channel gate is on', function () {
    app(SettingsService::class)->set('rewards.enabled', true);
    app(SettingsService::class)->set('rewards.require_channel', true);
    app(SettingsService::class)->set('rewards.eligible_since', now()->subMinute()->toIso8601String());
    $inviter = User::factory()->create();

    postWebhook(telegramMessageUpdate(9506, "/start ref_{$inviter->id}"));

    expect(app(RewardService::class)->stats($inviter)['qualified'])->toBe(0);
});

it('ships the launch pictures with the code and sends them', function (string $name) {
    $path = "media/bot-messages/{$name}.jpg";
    expect(getimagesize(storage_path("app/private/{$path}")))->toMatchArray([0 => 2560, 1 => 1280, 'mime' => 'image/jpeg']);

    $media = MediaFile::query()->create(['path' => $path, 'kind' => MediaKind::Photo, 'mime' => 'image/jpeg', 'size' => 1]);
    app(BotMessageService::class)->set('welcome', ['text' => 'Hi {first_name}', 'media_file_id' => $media->id]);
    postWebhook(telegramMessageUpdate(9507, '/start'));

    expect(fakeTelegram()->callsTo('sendPhoto'))->toHaveCount(1)
        ->and(fakeTelegram()->callsTo('sendText'))->toBeEmpty();
})->with(['kemerbet-welcome', 'kemerbet-invite']);
