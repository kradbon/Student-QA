<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class QuestionSearch
{
    public function query(string $text, bool $rank = true): Builder
    {
        $query = Question::publiclyVisible()->select('questions.*');
        if ($text === '') {
            return $query;
        }
        $sqlite = DB::getDriverName() === 'sqlite';
        if ($sqlite) {
            DB::connection()->getPdo()->sqliteCreateFunction('fold_text', fn ($value) => mb_strtolower($value ?? ''), 1);
        }
        $fold = fn ($column) => ($sqlite ? 'fold_text' : 'lower').'('.$column.')';
        $text = mb_strtolower($text);
        $exact = $fold('questions.title').' = ?';
        $matches = fn ($column) => $fold($column)." LIKE ? ESCAPE '!'";
        $like = '%'.strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $title = $matches('questions.title');
        $body = $matches('questions.body');
        $category = 'EXISTS (SELECT 1 FROM categories WHERE (categories.id = questions.category_id OR (categories.is_active = 1 AND EXISTS (SELECT 1 FROM question_topics WHERE question_topics.question_id = questions.id AND question_topics.category_id = categories.id))) AND '.$matches('categories.name').')';
        $mysql = DB::getDriverName() === 'mysql';
        $query->where(function ($q) use ($title, $body, $category, $like, $mysql, $text): void {
            $q->whereRaw($title, [$like])->orWhereRaw($body, [$like])->orWhereRaw($category, [$like]);
            if ($mysql) {
                $q->orWhereFullText(['title', 'body'], $text);
            }
        });
        if ($rank) {
            $query->orderByRaw("CASE WHEN $exact THEN 0 WHEN $title THEN 1 WHEN $category THEN 2 ELSE 3 END", [$text, $like, $like]);
            if ($mysql) {
                $query->orderByRaw('MATCH(title, body) AGAINST (? IN NATURAL LANGUAGE MODE) DESC', [$text]);
            }
        }

        return $query;
    }
}
