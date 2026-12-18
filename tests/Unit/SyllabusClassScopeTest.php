<?php

namespace Tests\Unit;

use App\Models\Syllabus;
use Tests\TestCase;

class SyllabusClassScopeTest extends TestCase
{
    public function test_class_scope_qualifies_syllabus_and_subject_class_columns(): void
    {
        $sql = Syllabus::query()->forClass(1)->toSql();

        $this->assertStringContainsString('`syllabi`.`my_class_id`', $sql);
        $this->assertStringContainsString('`subjects`.`my_class_id`', $sql);
    }
}
