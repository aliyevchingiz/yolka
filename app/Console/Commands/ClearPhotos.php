<?php

namespace App\Console\Commands;

use App\Models\Photo;
use Illuminate\Console\Command;

class ClearPhotos extends Command
{
    protected $signature = 'yolka:clear';

    protected $description = 'Удаляет все фото гостей (файлы и записи) после мероприятия';

    public function handle(): int
    {
        $count = 0;

        Photo::query()->each(function (Photo $photo) use (&$count): void {
            $photo->purge();
            $count++;
        });

        $this->info("Удалено фото: {$count}");

        return self::SUCCESS;
    }
}
