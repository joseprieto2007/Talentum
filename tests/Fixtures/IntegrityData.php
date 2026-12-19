<?php

namespace Tests\Fixtures;

use App\Models\Company;
use App\Models\Document;
use App\Models\Enrollment;
use App\Models\Logbook;
use App\Models\LogbookReview;
use App\Models\LogbookSubmission;
use App\Models\ProductiveStage;
use App\Models\ProductiveStageOption;
use App\Models\TrainingGroup;
use App\Models\TrainingProgram;
use App\Models\User;

class IntegrityData
{
    public static function group(): TrainingGroup
    {
        $program = TrainingProgram::create([
            'code' => 'FIC-01', 'name' => 'Software ficticio', 'training_level' => 'Tecnología',
        ]);

        return $program->trainingGroups()->create(['group_number' => 'F-101', 'start_date' => '2026-01-01']);
    }

    public static function enrollment(): Enrollment
    {
        return self::group()->enrollments()->create([
            'apprentice_id' => User::factory()->create()->id, 'enrolled_at' => '2026-01-01',
        ]);
    }

    public static function option(): ProductiveStageOption
    {
        return ProductiveStageOption::create([
            'code' => 'PRA', 'name' => 'Práctica ficticia', 'requires_company' => true, 'is_active' => true,
        ]);
    }

    public static function company(User $author): Company
    {
        $company = new Company(['nit' => 'FIC-123', 'legal_name' => 'Empresa ficticia', 'address' => 'Calle 1', 'city' => 'Cali']);
        $company->createdByUser()->associate($author);
        $company->save();

        return $company;
    }

    public static function stage(): ProductiveStage
    {
        return ProductiveStage::create([
            'enrollment_id' => self::enrollment()->id, 'option_id' => self::option()->id, 'starts_on' => '2026-02-01',
        ]);
    }

    public static function logbook(): Logbook
    {
        return self::stage()->logbooks()->create([
            'number' => 1, 'period_starts_on' => '2026-02-01', 'period_ends_on' => '2026-02-15', 'due_at' => '2026-02-16',
        ]);
    }

    public static function document(): Document
    {
        $document = new Document([
            'original_name' => 'ejemplo.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 12, 'checksum' => str_repeat('a', 64),
        ]);
        $document->uploadedByUser()->associate(User::factory()->create());
        $document->sync_status = 'PENDING';
        $document->save();

        return $document;
    }

    public static function submission(): LogbookSubmission
    {
        $document = self::document();
        $submission = new LogbookSubmission(['logbook_id' => self::logbook()->id, 'document_id' => $document->id]);
        $submission->submittedByUser()->associate($document->uploadedByUser);
        $submission->version_number = 1;
        $submission->submitted_at = '2026-02-16';
        $submission->save();

        return $submission;
    }

    public static function review(): LogbookReview
    {
        $review = new LogbookReview(['submission_id' => self::submission()->id, 'decision' => 'APPROVED']);
        $review->reviewedByUser()->associate(User::factory()->create());
        $review->reviewed_at = '2026-02-17';
        $review->save();

        return $review;
    }
}
