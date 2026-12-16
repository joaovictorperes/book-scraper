<?php

namespace App\Enums;

enum ScrapeStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    /** Terminou, mas algum livro não pôde ser baixado (books_failed > 0). */
    case CompletedWithErrors = 'completed_with_errors';
    case Failed = 'failed';

    public function isFinished(): bool
    {
        return in_array($this, [self::Completed, self::CompletedWithErrors, self::Failed], true);
    }
}
