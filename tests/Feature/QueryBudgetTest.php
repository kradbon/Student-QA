<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QueryBudgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_read_queries_stay_bounded(): void
    {
        $student = User::factory()->create();
        $question = Question::factory()->create(['status' => 'published']);
        Answer::factory()->count(12)->create(['question_id' => $question->id, 'status' => 'published']);
        Question::factory()->count(11)->create(['status' => 'published']);
        DB::enableQueryLog();
        foreach (['/' => 13, '/questions' => 9, '/questions/'.$question->id => 14] as $path => $budget) {
            if ($path !== '/') {
                $this->actingAs($student);
            }
            DB::flushQueryLog();
            $this->get($path)->assertOk();
            $count = count(DB::getQueryLog());
            if (getenv('SHOW_QUERIES')) {
                fwrite(STDERR, "$path $count\n");
            }
            $this->assertLessThanOrEqual($budget, $count, $path);
        }
    }
}
