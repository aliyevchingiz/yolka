<?php

namespace App\Console\Commands;

use App\Models\Photo;
use Illuminate\Console\Command;

class ClearPhotos extends Command
{
    protected $signature = 'yolka:clear';

    protected $description = 'Tədbirdən sonra qonaqların bütün şəkillərini (fayl və qeydlər) silir';

    public function handle(): int
    {
        $count = 0;

        Photo::query()->each(function (Photo $photo) use (&$count): void {
            $photo->purge();
            $count++;
        });

        $this->info("Silinən şəkil: {$count}");

        return self::SUCCESS;
    }
}
