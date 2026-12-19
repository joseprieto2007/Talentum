<?php

use App\Models\Import;
use App\Models\ImportRow;
use App\Models\User;
use Tests\Fixtures\IntegrityData;

function sampleImport(): Import
{
    $import = new Import(['original_filename' => 'ejemplo.xlsx', 'file_checksum' => str_repeat('b', 64), 'template_version' => '1']);
    $import->uploadedByUser()->associate(User::factory()->create());
    $import->status = 'PENDING';
    $import->save();

    return $import;
}

function sampleImportRow(): ImportRow
{
    return sampleImport()->importRows()->create(['sheet_name' => 'Aprendices', 'row_number' => 1, 'status' => 'INVALID',
        'validation_errors' => ['email' => ['Formato inválido']]]);
}

test('IMP01 la ficha es opcional y se conserva al usuario que cargó el archivo', function () {
    $import = sampleImport();
    $author = $import->uploadedByUser;
    $author->delete();
    expect($import->fresh()->trainingGroup)->toBeNull();
    expect($import->fresh()->uploadedByUser->is($author))->toBeTrue();
});

test('IMP02 dos importaciones de una ficha pueden compartir huella', function () {
    $group = IntegrityData::group();
    $first = sampleImport();
    $first->trainingGroup()->associate($group);
    $first->save();
    $second = $first->replicate();
    $second->save();
    expect($second->fresh()->trainingGroup->is($group))->toBeTrue();
    expect($group->imports()->where('file_checksum', $first->file_checksum)->count())->toBe(2);
});

test('IMP03 la fila recupera errores JSON y pertenece a la importación', function () {
    $row = sampleImportRow()->fresh();
    expect($row->validation_errors)->toBe(['email' => ['Formato inválido']]);
    expect($row->import->importRows()->sole()->is($row))->toBeTrue();
});

test('IMP04 la numeración de filas comienza en uno', function () {
    $row = sampleImportRow();
    assertMysqlRejection(3819, 'chk_import_rows_number', fn () => $row->update(['row_number' => 0]));
});

test('IMP05 la misma fila se admite en otra hoja o importación pero no en la misma combinación', function () {
    $row = sampleImportRow();
    $otherSheet = $row->replicate();
    $otherSheet->sheet_name = 'Otra';
    $otherSheet->save();
    $otherImport = $row->replicate();
    $otherImport->import()->associate(sampleImport());
    $otherImport->save();
    expect(ImportRow::count())->toBe(3);
    assertMysqlRejection(1062, 'uq_import_rows_import_sheet_row', fn () => $row->replicate()->save());
});
