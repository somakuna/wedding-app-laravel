<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/** Pretraga imena koja ne razlikuje č/ć/c, š/s, ž/z i đ/d, neovisno o redoslijedu riječi. */
class NameSearch
{
    public static function apply(Builder $query, string $term, string $firstColumn, string $lastColumn): Builder
    {
        $grammar = $query->getQuery()->getGrammar();
        $name = "REPLACE(LOWER(CONCAT({$grammar->wrap($firstColumn)}, ' ', {$grammar->wrap($lastColumn)})), 'đ', 'd') COLLATE utf8mb4_general_ci";

        foreach (preg_split('/\s+/u', trim($term), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $word = str_replace('đ', 'd', mb_strtolower($word));
            $query->whereRaw("{$name} LIKE ?", ['%'.addcslashes($word, '%_\\').'%']);
        }

        return $query;
    }
}
