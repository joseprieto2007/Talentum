<?php

use App\Models\CloudAccount;
use App\Models\Document;
use App\Models\User;
use Tests\Fixtures\IntegrityData;

function centralAccount(): CloudAccount
{
    $account = new CloudAccount(['provider' => 'demo', 'institutional_email' => 'central@example.test',
        'tenant_id' => 'tenant-demo', 'drive_id' => 'drive-demo', 'root_item_id' => 'root-demo']);
    $account->linkedByUser()->associate(User::factory()->create());
    $account->connection_status = 'LINKED';
    $account->credential_reference = 'referencia-ficticia';
    $account->linked_at = '2026-01-01';
    $account->save();

    return $account;
}

test('NUB01 la cuenta central usa el identificador uno y oculta la referencia interna', function () {
    $account = centralAccount()->fresh();
    $author = $account->linkedByUser;
    $author->delete();
    expect($account->id)->toBe(1);
    expect($account->credential_reference)->toBe('referencia-ficticia');
    expect($account->toArray())->not->toHaveKey('credential_reference');
    expect($account->fresh()->linkedByUser->is($author))->toBeTrue();
});

test('NUB02 el identificador dos no permite otra cuenta', function () {
    $copy = centralAccount()->replicate();
    $copy->id = 2;
    assertMysqlRejection(3819, 'chk_cloud_accounts_singleton', fn () => $copy->save());
});

test('NUB03 la clave primaria impide otra cuenta con identificador uno', function () {
    $copy = centralAccount()->replicate();
    $copy->id = 1;
    assertMysqlRejection(1062, 'PRIMARY', fn () => $copy->save());
});

test('NUB04 pueden coexistir documentos pendientes sin identificador remoto', function () {
    IntegrityData::document();
    IntegrityData::document();
    expect(Document::where('sync_status', 'PENDING')->whereNull('drive_item_id')->count())->toBe(2);
});

test('NUB05 el identificador remoto no puede repetirse', function () {
    $document = IntegrityData::document();
    $document->drive_item_id = 'remoto-demo';
    $document->save();
    assertMysqlRejection(1062, 'documents_drive_item_id_unique', fn () => $document->replicate()->save());
});

test('NUB06 el documento conserva al autor sin serializar la ruta ni el error interno', function () {
    $document = IntegrityData::document();
    $document->private_storage_key = 'privado/ejemplo.pdf';
    $document->last_sync_error = 'Error ficticio';
    $document->save();
    $author = $document->uploadedByUser;
    $author->delete();
    $stored = $document->fresh();
    expect($stored->uploadedByUser->is($author))->toBeTrue();
    expect($stored->toArray())->not->toHaveKey('private_storage_key');
    expect($stored->toArray())->not->toHaveKey('last_sync_error');
});
