<?php

use App\Models\User;

test('USR01 la factory persiste un usuario activo con identidad válida', function () {
    $user = User::factory()->create()->fresh();
    expect($user->administrative_status)->toBe('ACTIVO');
    expect($user->document_type)->toBe('CC');
    expect($user->document_number)->toMatch('/^\d{10}$/');
});

test('USR02 el correo identifica un único usuario', function () {
    $user = User::factory()->create();
    assertMysqlRejection(1062, 'users_email_unique', fn () => User::factory()->create(['email' => $user->email]));
});

test('USR03 el documento es único dentro de su tipo', function () {
    $user = User::factory()->create();
    assertMysqlRejection(1062, 'uq_users_document_type_number', fn () => User::factory()->create([
        'document_type' => $user->document_type, 'document_number' => $user->document_number,
    ]));
});

test('USR04 dos tipos admiten el mismo número de documento', function () {
    $user = User::factory()->create();
    $second = User::factory()->create(['document_type' => 'TI', 'document_number' => $user->document_number]);
    $this->assertModelExists($second);
});

test('USR05 el borrado lógico conserva la autoría y permite restaurar al usuario', function () {
    $author = User::factory()->create();
    $user = User::factory()->create(['disabled_by' => $author->id]);
    $author->delete();

    $this->assertSoftDeleted($author);
    expect(User::find($author->id))->toBeNull();
    expect($user->fresh()->disabledByUser->is($author))->toBeTrue();
    $author->restore();
    expect(User::findOrFail($author->id)->trashed())->toBeFalse();
});
