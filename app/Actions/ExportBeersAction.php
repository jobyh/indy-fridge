<?php

namespace App\Actions;

use App\Models\Beer;
use Illuminate\Support\Facades\Storage;
use League\Csv\Writer;

class ExportBeersAction
{
    public function execute(): string
    {
        $disk = Storage::disk('local');

        if (! $disk->exists('exports')) {
            $disk->makeDirectory('exports');
        }

        $path = $disk->path('exports/beers-'.now()->format('Y-m-d-His').'.csv');
        $csv = Writer::from($path, 'w+');

        $csv->insertOne([
            'id',
            'url',
            'name',
            'brewery',
            'style',
            'description',
            'hops',
            'tags',
            'abv',
            'price',
            'stock',
            'size',
            'published_at',
            'modified_at',
            'created_at',
            'updated_at',
        ]);

        Beer::cursor()->each(function (Beer $beer) use ($csv) {
            $csv->insertOne([
                $beer->id,
                $beer->url,
                $beer->name,
                $beer->brewery,
                $beer->style,
                $beer->description,
                json_encode($beer->hops),
                json_encode($beer->tags),
                $beer->abv,
                $beer->price,
                $beer->stock,
                $beer->size,
                $beer->published_at?->toDateTimeString(),
                $beer->modified_at?->toDateTimeString(),
                $beer->created_at?->toDateTimeString(),
                $beer->updated_at?->toDateTimeString(),
            ]);
        });

        return $path;
    }
}
