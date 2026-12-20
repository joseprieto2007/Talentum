<?php

use App\Models\InstructorAssignment;
use App\Models\User;
use Tests\Fixtures\IntegrityData;

test('FOR01 programa y ficha quedan asociados en ambos sentidos', function () {
    $group = IntegrityData::group();
    $program = $group->fresh()->trainingProgram;
    expect($program->code)->toBe('FIC-01');
    expect($program->trainingGroups()->sole()->is($group))->toBeTrue();
});

test('FOR02 no se repite el código de programa', function () {
    $program = IntegrityData::group()->trainingProgram;
    assertMysqlRejection(1062, 'training_programs_code_unique', fn () => $program->replicate()->save());
});

test('FOR03 no se repite el número de ficha', function () {
    $group = IntegrityData::group();
    assertMysqlRejection(1062, 'training_groups_group_number_unique', fn () => $group->replicate()->save());
});

test('FOR04 la ficha requiere un programa existente', function () {
    $group = IntegrityData::group();
    $missingId = $group->trainingProgram()->max('id') + 1;
    assertMysqlRejection(1452, 'training_groups_training_program_id_foreign', fn () => $group->update(['training_program_id' => $missingId]));
});

test('FOR05 la ficha no termina antes del inicio', function () {
    $group = IntegrityData::group();
    assertMysqlRejection(3819, 'ck_t3_1', fn () => $group->update(['end_date' => '2025-12-31']));
});

test('FOR06 la asignación vincula instructor y ficha y conserva al autor', function () {
    $group = IntegrityData::group();
    $instructor = User::factory()->create();
    $author = User::factory()->create();
    $assignment = new InstructorAssignment(['training_group_id' => $group->id, 'instructor_id' => $instructor->id, 'starts_at' => '2026-01-01']);
    $assignment->assignedByUser()->associate($author);
    $assignment->save();
    $author->delete();
    $stored = $group->instructorAssignments()->sole();
    expect($stored->instructor->is($instructor))->toBeTrue();
    expect($stored->assignedByUser->is($author))->toBeTrue();
});

test('FOR07 la asignación no admite fechas invertidas', function () {
    $group = IntegrityData::group();
    $assignment = new InstructorAssignment(['training_group_id' => $group->id, 'instructor_id' => User::factory()->create()->id,
        'starts_at' => '2026-01-01', 'ends_at' => '2025-12-31']);
    $assignment->assignedByUser()->associate(User::factory()->create());
    assertMysqlRejection(3819, 'chk_instructor_assignments_dates', fn () => $assignment->save());
});

test('FOR08 la matrícula conserva ficha y aprendiz', function () {
    $enrollment = IntegrityData::enrollment();
    expect($enrollment->trainingGroup->enrollments()->sole()->is($enrollment))->toBeTrue();
    expect($enrollment->apprentice->enrollments()->sole()->is($enrollment))->toBeTrue();
});

test('FOR09 el aprendiz no puede matricularse dos veces en la misma ficha', function () {
    $enrollment = IntegrityData::enrollment();
    assertMysqlRejection(1062, 'uq_enrollments_group_apprentice', fn () => $enrollment->replicate()->save());
});

test('FOR10 la matrícula no termina antes de la inscripción', function () {
    $enrollment = IntegrityData::enrollment();
    assertMysqlRejection(3819, 'chk_enrollments_dates', fn () => $enrollment->update(['ended_at' => '2025-12-31']));
});
