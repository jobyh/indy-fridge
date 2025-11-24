<?php

namespace Tests\Feature;

use App\Actions\ExportBeersAction;
use App\Models\Beer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use League\Csv\Reader;
use Tests\TestCase;

class ExportBeersActionTest extends TestCase
{
    use RefreshDatabase;

    protected ExportBeersAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->action = new ExportBeersAction;
    }

    protected function csv(string $path): Reader
    {
        $csv = Reader::from($path);
        $csv->setHeaderOffset(0);

        return $csv;
    }

    public function test_it_creates_csv_file_in_exports_directory(): void
    {
        $path = $this->action->execute();

        $this->assertFileExists($path);
        $this->assertStringContainsString('/exports/beers-', $path);
    }

    public function test_it_exports_csv_with_correct_headers(): void
    {
        $path = $this->action->execute();

        $csv = $this->csv($path);
        $headers = $csv->getHeader();

        $this->assertSame([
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
        ], $headers);
    }

    public function test_it_exports_empty_csv_when_no_beers_exist(): void
    {
        $path = $this->action->execute();

        $csv = $this->csv($path);
        $records = iterator_to_array($csv->getRecords());

        $this->assertCount(0, $records);
    }

    public function test_it_exports_single_beer_with_all_attributes(): void
    {
        $beer = Beer::factory()->create([
            'url' => 'https://example.com/test-beer/',
            'name' => 'Test IPA',
            'brewery' => 'Test Brewery',
            'style' => 'IPA',
            'description' => 'A hoppy beer',
            'hops' => ['Citra', 'Mosaic'],
            'tags' => ['hoppy', 'citrus'],
            'abv' => 6.5,
            'price' => 650,
            'stock' => 5,
            'size' => '440ml',
        ]);

        $csv = $this->csv($this->action->execute());
        $records = Collection::make($csv->getRecords());

        $this->assertCount(1, $records);

        $record = $records->first();
        $this->assertSame([
            'id' => (string)$beer->id,
            'url' => 'https://example.com/test-beer/',
            'name' => 'Test IPA',
            'brewery' => 'Test Brewery',
            'style' => 'IPA',
            'description' => 'A hoppy beer',
            'hops' => '["Citra","Mosaic"]',
            'tags' => '["hoppy","citrus"]',
            'abv' => '6.5',
            'price' => '650',
            'stock' => '5',
            'size' => '440ml',
            'published_at' => $beer->published_at->toDateTimeString(),
            'modified_at' => $beer->modified_at->toDateTimeString(),
            'created_at' => $beer->created_at->toDateTimeString(),
            'updated_at' => $beer->updated_at->toDateTimeString(),
        ], $record);
    }

    public function test_it_exports_multiple_beers_to_csv(): void
    {
        Beer::factory()->count(3)->create();

        $path = $this->action->execute();

        $csv = $this->csv($path);
        $records = iterator_to_array($csv->getRecords());

        $this->assertCount(3, $records);
    }

    public function test_it_properly_encodes_json_arrays_in_csv(): void
    {
        Beer::factory()->create([
            'hops' => ['Citra', 'Mosaic', 'Nelson Sauvin'],
            'tags' => ['hoppy', 'citrus', 'bitter'],
        ]);

        $csv = $this->csv($this->action->execute());
        $record = Collection::make($csv->getRecords())->first();

        $this->assertSame(
            ['Citra', 'Mosaic', 'Nelson Sauvin'],
            json_decode($record['hops'], associative: true),
        );
        $this->assertSame(
            ['hoppy', 'citrus', 'bitter'],
            json_decode($record['tags'], associative: true)
        );
    }

    public function test_it_handles_null_optional_fields(): void
    {
        Beer::factory()->create([
            'modified_at' => null,
        ]);

        $csv = $this->csv($this->action->execute());
        $record = Collection::make($csv->getRecords())->first();

        $this->assertEquals('', $record['modified_at']);
    }

    public function test_it_handles_empty_json_arrays(): void
    {
        Beer::factory()->create([
            'hops' => [],
            'tags' => [],
        ]);

        $csv = $this->csv($this->action->execute());
        $record = Collection::make($csv->getRecords())->first();

        $this->assertEquals('[]', $record['hops']);
        $this->assertEquals('[]', $record['tags']);
    }

    public function test_it_handles_special_characters_in_fields(): void
    {
        Beer::factory()->create([
            'name' => 'Beer "Special", Edition',
            'description' => "A beer with\nnewlines and \"quotes\"",
            'brewery' => 'Brewery, & Co.',
        ]);

        $csv = $this->csv($this->action->execute());
        $record = Collection::make($csv->getRecords())->first();

        $this->assertEquals('Beer "Special", Edition', $record['name']);
        $this->assertEquals("A beer with\nnewlines and \"quotes\"", $record['description']);
        $this->assertEquals('Brewery, & Co.', $record['brewery']);
    }

    public function test_it_uses_filename_override(): void
    {
        $this->action->execute('custom-export.csv');
        $this->assertTrue(Storage::disk('local')->exists('exports/custom-export.csv'));
    }
}
