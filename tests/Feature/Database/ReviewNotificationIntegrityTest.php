<?php

use App\Models\ReviewNotification;
use App\Models\User;
use Tests\Fixtures\IntegrityData;

function sampleReviewNotification(): ReviewNotification
{
    return IntegrityData::review()->reviewNotifications()->create([
        'recipient_id' => User::factory()->create()->id, 'channel' => 'MAIL', 'status' => 'PENDING', 'last_error' => 'Error ficticio',
    ]);
}

test('NOT01 la notificación vincula revisión y destinatario y oculta el error interno', function () {
    $notice = sampleReviewNotification()->fresh();
    expect($notice->review->reviewNotifications()->sole()->is($notice))->toBeTrue();
    expect($notice->recipient->reviewNotifications()->sole()->is($notice))->toBeTrue();
    expect($notice->last_error)->toBe('Error ficticio');
    expect($notice->toArray())->not->toHaveKey('last_error');
});

test('NOT02 no se repite el canal para una revisión y un destinatario', function () {
    $notice = sampleReviewNotification();
    assertMysqlRejection(1062, 'uq_review_notifications_review_recipient_channel', fn () => $notice->replicate()->save());
});

test('NOT03 el mismo destinatario puede recibir avisos por canales distintos', function () {
    $notice = sampleReviewNotification();
    $other = $notice->replicate();
    $other->channel = 'APP';
    $other->save();
    expect($notice->review->reviewNotifications()->where('recipient_id', $notice->recipient_id)->orderBy('channel')->pluck('channel')->all())->toBe(['APP', 'MAIL']);
});
