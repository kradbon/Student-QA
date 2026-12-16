<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_podium_only_shows_motion_controls_and_a_single_crest_when_students_are_ranked(): void
    {
        $this->get('/leaderboard')->assertOk()
            ->assertDontSee('data-podium-motion', false)
            ->assertDontSee('champion-crest', false);

        foreach (range(1, 4) as $count) {
            User::factory()->create(['name' => 'Student '.$count]);
            $response = $this->get('/leaderboard')->assertOk()
                ->assertSee('data-podium-motion', false)
                ->assertViewHas('podium', fn ($students) => $students->count() === min(3, $count));
            $this->assertSame(1, substr_count($response->getContent(), 'class="champion-crest"'));
            $this->assertSame(min(3, $count), substr_count($response->getContent(), 'class="podium-card__rank"'));
        }
    }

    public function test_empty_search_keeps_the_podium_and_clearing_it_preserves_the_period(): void
    {
        $student = User::factory()->create(['name' => 'Ranked Student']);
        $this->actingAs($student)->get('/leaderboard?period=month&q=Missing')
            ->assertOk()
            ->assertSee('Ranked Student')
            ->assertSee(__('apex.no_matching_students'))
            ->assertSee('period=month#ranking-title', false)
            ->assertDontSee('class="leaderboard-table-wrap"', false);
    }

    public function test_leaderboard_ranks_active_students_by_reputation_and_breaks_ties_by_name(): void
    {
        User::factory()->create(['name' => 'A Leader', 'reputation' => 1500]);
        User::factory()->create(['name' => 'B Student', 'reputation' => 800]);
        $student = User::factory()->create(['name' => 'C Student', 'reputation' => 800]);
        User::factory()->create(['name' => 'Suspended User', 'status' => 'suspended', 'reputation' => 9000]);
        User::factory()->create(['name' => 'Moderator Account', 'role' => 'moderator', 'reputation' => 8000]);

        $this->actingAs($student)->get(route('community.leaderboard'))
            ->assertOk()
            ->assertSeeInOrder(['A Leader', 'B Student', 'C Student'])
            ->assertSee(__('apex.you'))
            ->assertSee('#3')
            ->assertDontSee('Suspended User')
            ->assertDontSee('Moderator Account');

        $this->get(route('community.leaderboard', ['q' => 'C Student']))
            ->assertOk()
            ->assertSee('id="student-row-'.$student->id.'"', false)
            ->assertSee('>3</span>', false);
    }

    public function test_personal_rank_and_shortcut_remain_available_beyond_first_page(): void
    {
        for ($rank = 1; $rank <= 21; $rank++) {
            User::factory()->create(['name' => 'Ranked Student '.$rank, 'reputation' => 1000 - $rank]);
        }

        $student = User::factory()->create(['name' => 'Student Outside First Page', 'reputation' => 0]);

        $this->actingAs($student)->get(route('community.leaderboard'))
            ->assertOk()
            ->assertSee('#22')
            ->assertSee('page=2#ranking-title', false);
    }
}
