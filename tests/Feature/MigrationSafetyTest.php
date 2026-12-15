<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MigrationSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_additive_migrations_round_trip_legacy_content_and_balances_in_memory(): void
    {
        $this->assertSame('sqlite', DB::getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $files = glob(database_path('migrations/2026_12_15_*.php'));
        foreach (array_reverse($files) as $file) {
            (require $file)->down();
        }
        $q = Question::factory()->create();
        $a = Answer::factory()->create(['question_id' => $q->id]);
        $q->update(['accepted_answer_id' => $a->id]);
        $a->author->forceFill(['reputation' => 44])->save();
        foreach ($files as $file) {
            (require $file)->up();
        }
        $this->assertSame($a->body, $q->fresh()->acceptedAnswer->body);
        $this->assertSame(44, $a->author->fresh()->reputation);
        $this->assertFalse((bool) $q->fresh()->uses_markdown);
        $this->assertNull($q->fresh()->content_language);
    }
}
