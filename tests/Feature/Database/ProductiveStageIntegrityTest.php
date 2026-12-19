<?php

use App\Models\User;
use Tests\Fixtures\IntegrityData;

test('ETP01 el código identifica una sola alternativa', function () {
    $option = IntegrityData::option();
    expect($option->fresh()->requires_company)->toBeTrue();
    assertMysqlRejection(1062, 'productive_stage_options_code_unique', fn () => $option->replicate()->save());
});

test('ETP02 la obligación de empresa es booleana', function () {
    $option = IntegrityData::option();
    assertMysqlRejection(3819, 'chk_productive_stage_options_requires_company', fn () => $option->newQuery()->whereKey($option)->update(['requires_company' => 2]));
});

test('ETP03 el estado de la alternativa es booleano', function () {
    $option = IntegrityData::option();
    assertMysqlRejection(3819, 'chk_productive_stage_options_is_active', fn () => $option->newQuery()->whereKey($option)->update(['is_active' => 2]));
});

test('ETP04 el NIT identifica una sola empresa', function () {
    $company = IntegrityData::company(User::factory()->create());
    assertMysqlRejection(1062, 'companies_nit_unique', fn () => $company->replicate()->save());
});

test('ETP05 la etapa conserva sus asociaciones y autores históricos', function () {
    $author = User::factory()->create();
    $company = IntegrityData::company($author);
    $stage = IntegrityData::stage();
    $stage->company()->associate($company);
    $stage->activatedByUser()->associate($author);
    $stage->save();
    $author->delete();
    $stored = $stage->fresh();
    expect($stored->enrollment->productiveStages()->sole()->is($stage))->toBeTrue();
    expect($stored->option->productiveStages()->sole()->is($stage))->toBeTrue();
    expect($stored->company->is($company))->toBeTrue();
    expect($stored->company->createdByUser->is($author))->toBeTrue();
    expect($stored->activatedByUser->is($author))->toBeTrue();
});

test('ETP06 el fin de etapa no precede al inicio', function () {
    $stage = IntegrityData::stage();
    assertMysqlRejection(3819, 'chk_productive_stages_dates', fn () => $stage->update(['ends_on' => '2026-01-31']));
});
