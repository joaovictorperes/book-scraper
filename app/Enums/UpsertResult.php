<?php

namespace App\Enums;

enum UpsertResult: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Unchanged = 'unchanged';

    /** Coluna de contador correspondente em scrape_runs. */
    public function counterColumn(): string
    {
        return 'books_'.$this->value;
    }
}
