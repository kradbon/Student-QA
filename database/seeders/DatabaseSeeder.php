<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Category;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \LogicException('Demo data is restricted to local and testing environments.');
        }

        $categories = collect([
            'Барномасозӣ' => 'programming',
            'Математика' => 'mathematics',
            'Физика' => 'physics',
            'Забонҳо' => 'languages',
            'Дигар' => 'other',
        ])->mapWithKeys(fn (string $slug, string $name) => [
            $slug => Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]),
        ]);

        $accounts = [
            ['name' => 'Demo Student', 'email' => 'student@example.com', 'role' => 'student'],
            ['name' => 'Demo Peer', 'email' => 'peer@example.com', 'role' => 'student'],
            ['name' => 'Demo Moderator', 'email' => 'moderator@example.com', 'role' => 'moderator'],
            ['name' => 'Demo Admin', 'email' => 'admin@example.com', 'role' => 'admin'],
        ];

        foreach ($accounts as $account) {
            User::firstOrCreate(
                ['email' => $account['email']],
                [...$account, 'status' => 'active', 'locale' => 'ru', 'password' => Hash::make('password')],
            );
        }

        app(ApexAccounts::class)->addThirdStudent();
        $student = User::where('email', 'student@example.com')->firstOrFail();
        $question = Question::firstOrCreate(
            ['title' => 'Чӣ тавр дар PHP массивро аз рӯи арзиш ҷудо кунам?'],
            [
                'user_id' => $student->id,
                'category_id' => $categories['programming']->id,
                'body' => 'Ман мехоҳам массиви ассотсиативиро бо нигоҳ доштани калидҳо аз рӯи арзишҳо ҷудо кунам. Кадом функсияро истифода барам?',
                'status' => 'published',
            ],
        );

        Answer::firstOrCreate(
            ['question_id' => $question->id, 'user_id' => User::where('email', 'peer@example.com')->value('id')],
            ['body' => 'Функсияи asort() массивро аз рӯи арзиш ҷудо мекунад ва калидҳои аслиро нигоҳ медорад.'],
        );
    }
}
