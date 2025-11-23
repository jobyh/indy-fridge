<?php

namespace App\Actions;

use App\Models\Beer;
use League\Csv\Writer;

class ExportBeersAction
{
    public function execute(): string
    {
        $csv = Writer::createFromString();

        $beers = Beer::query()->get();

        if ($beers->isEmpty()) {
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

            return $csv->toString();
        }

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

        foreach ($beers as $beer) {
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
        }

        return $csv->toString();
    }
}
