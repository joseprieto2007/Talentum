<?php

use App\Models\FollowUpVisit;
use Tests\Fixtures\IntegrityData;

function initialVisit(): FollowUpVisit
{
    $document = IntegrityData::document();
    $visit = new FollowUpVisit(['productive_stage_id' => IntegrityData::stage()->id, 'visit_type' => 'INITIAL',
        'due_on' => '2026-03-01', 'document_id' => $document->id]);
    $visit->recordedByUser()->associate($document->uploadedByUser);
    $visit->save();

    return $visit;
}

test('VIS01 una etapa admite los tres tipos de visita y conserva su documento y autor', function () {
    $visit = initialVisit();
    $stage = $visit->productiveStage;
    foreach (['PARTIAL', 'FINAL'] as $type) {
        $stage->followUpVisits()->create(['visit_type' => $type, 'due_on' => '2026-04-01']);
    }
    $author = $visit->recordedByUser;
    $author->delete();
    expect($stage->followUpVisits()->pluck('visit_type')->all())->toEqualCanonicalizing(['INITIAL', 'PARTIAL', 'FINAL']);
    expect($visit->document->visit->is($visit))->toBeTrue();
    expect($visit->fresh()->recordedByUser->is($author))->toBeTrue();
});

test('VIS02 una visita rechaza un tipo ajeno al catálogo', function () {
    $visit = initialVisit();
    assertMysqlRejection(3819, 'chk_follow_up_visits_type', fn () => $visit->update(['visit_type' => 'EXTRA']));
});

test('VIS03 la etapa no admite dos visitas del mismo tipo', function () {
    $copy = initialVisit()->replicate();
    $copy->document()->dissociate();
    assertMysqlRejection(1062, 'uq_follow_up_visits_stage_type', fn () => $copy->save());
});

test('VIS04 dos visitas no comparten documento', function () {
    $copy = initialVisit()->replicate();
    $copy->visit_type = 'FINAL';
    assertMysqlRejection(1062, 'follow_up_visits_document_id_unique', fn () => $copy->save());
});
