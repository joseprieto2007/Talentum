<?php

use Tests\Fixtures\IntegrityData;

test('BIT01 la primera bitácora queda asociada a la etapa', function () {
    $book = IntegrityData::logbook();
    expect($book->productiveStage->logbooks()->sole()->number)->toBe(1);
});

test('BIT02 el número de bitácora no puede ser cero', function () {
    $book = IntegrityData::logbook();
    assertMysqlRejection(3819, 'chk_logbooks_number', fn () => $book->update(['number' => 0]));
});

test('BIT03 el número de bitácora es único por etapa', function () {
    $book = IntegrityData::logbook();
    assertMysqlRejection(1062, 'uq_logbooks_stage_number', fn () => $book->replicate()->save());
});

test('BIT04 el periodo no puede terminar antes de comenzar', function () {
    $book = IntegrityData::logbook();
    assertMysqlRejection(3819, 'chk_logbooks_dates', fn () => $book->update(['period_ends_on' => '2026-01-31']));
});

test('BIT05 una segunda versión tiene su propio documento y conserva al autor', function () {
    $first = IntegrityData::submission();
    $next = $first->replicate();
    $document = IntegrityData::document();
    $next->document()->associate($document);
    $next->version_number = 2;
    $next->save();
    $author = $first->submittedByUser;
    $author->delete();
    expect($next->fresh()->submittedByUser->is($author))->toBeTrue();
    expect($document->submission->is($next))->toBeTrue();
    expect($first->logbook->logbookSubmissions()->orderBy('version_number')->pluck('version_number')->all())->toBe([1, 2]);
});

test('BIT06 la versión no puede ser cero', function () {
    $submission = IntegrityData::submission();
    $submission->version_number = 0;
    assertMysqlRejection(3819, 'chk_logbook_submissions_version', fn () => $submission->save());
});

test('BIT07 no se repite la versión aunque cambie el documento', function () {
    $copy = IntegrityData::submission()->replicate();
    $copy->document()->associate(IntegrityData::document());
    assertMysqlRejection(1062, 'uq_logbook_submissions_logbook_version', fn () => $copy->save());
});

test('BIT08 un documento no respalda dos versiones', function () {
    $copy = IntegrityData::submission()->replicate();
    $copy->version_number = 2;
    assertMysqlRejection(1062, 'logbook_submissions_document_id_unique', fn () => $copy->save());
});

test('BIT09 la revisión admite aprobación y solicitud de corrección y conserva al revisor', function () {
    $review = IntegrityData::review();
    expect($review->submission->review->decision)->toBe('APPROVED');
    $review->update(['decision' => 'CORRECTION_REQUIRED']);
    $author = $review->reviewedByUser;
    $author->delete();
    expect($review->fresh()->decision)->toBe('CORRECTION_REQUIRED');
    expect($review->fresh()->reviewedByUser->is($author))->toBeTrue();
});

test('BIT10 una entrega no admite una segunda revisión', function () {
    $review = IntegrityData::review();
    assertMysqlRejection(1062, 'logbook_reviews_submission_id_unique', fn () => $review->replicate()->save());
});

test('BIT11 una decisión fuera del catálogo se rechaza', function () {
    $review = IntegrityData::review();
    assertMysqlRejection(3819, 'chk_logbook_reviews_decision', fn () => $review->update(['decision' => 'OTHER']));
});
