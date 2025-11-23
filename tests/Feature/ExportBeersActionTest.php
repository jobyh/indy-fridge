<?php

namespace Tests\Feature;

use App\Actions\ExportBeersAction;
use App\Models\Beer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExportBeersActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_writes_csv_file_to_storage(): void
    {
        Storage::fake('local');

        $action = new ExportBeersAction;

        $filePath = $action->execute();

        Storage::disk('local')->assertExists($filePath);
    }

    public function test_it_exports_beers_to_csv_with_correct_headers(): void
    {
        Storage::fake('local');

        $action = new ExportBeersAction;

        $filePath = $action->execute();

        $csvContent = Storage::disk('local')->get($filePath);
        $lines = explode("\n", trim($csvContent));
        $headers = str_getcsv($lines[0]);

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
        Storage::fake('local');

        $action = new ExportBeersAction;

        $filePath = $action->execute();

        $csvContent = Storage::disk('local')->get($filePath);
        $lines = explode("\n", trim($csvContent));

        $this->assertCount(1, $lines);
    }

    public function test_it_exports_single_beer_to_csv(): void
    {
        Storage::fake('local');

        $beer = Beer::factory()->create([
            'name' => 'Test IPA',
            'brewery' => 'Test Brewery',
            'style' => 'IPA',
            'abv' => 6.5,
            'price' => 650,
            'stock' => 5,
            'size' => '440ml',
        ]);

        $action = new ExportBeersAction;

        $filePath = $action->execute();

        $csvContent = Storage::disk('local')->get($filePath);
        $lines = explode("\n", trim($csvContent));

        $this->assertCount(2, $lines);
        $this->assertStringContainsString('Test IPA', $csvContent);
        $this->assertStringContainsString('Test Brewery', $csvContent);
        $this->assertStringContainsString('IPA', $csvContent);
    }

    public function test_it_exports_multiple_beers_to_csv(): void
    {
        Storage::fake('local');

        Beer::factory()->count(3)->create();

        $action = new ExportBeersAction;

        $filePath = $action->execute();

        $csvContent = Storage::disk('local')->get($filePath);
        $lines = explode("\n", trim($csvContent));

        $this->assertCount(4, $lines);
    }

    public function test_it_properly_formats_json_fields_in_csv(): void
    {
        Storage::fake('local');

        $beer = Beer::factory()->create([
            'hops' => ['Citra', 'Mosaic', 'Simcoe'],
            'tags' => ['hoppy', 'citrus', 'bitter'],
        ]);

        $action = new ExportBeersAction;

        $filePath = $action->execute();

        $csvContent = Storage::disk('local')->get($filePath);

        $this->assertStringContainsString('Citra', $csvContent);
        $this->assertStringContainsString('Mosaic', $csvContent);
        $this->assertStringContainsString('Simcoe', $csvContent);
        $this->assertStringContainsString('hoppy', $csvContent);
        $this->assertStringContainsString('citrus', $csvContent);
    }

    public function test_it_includes_all_beer_attributes(): void
    {
        Storage::fake('local');

        $beer = Beer::factory()->create([
            'url' => 'https://example.com/test-beer/',
            'name' => 'Unique Beer Name',
            'brewery' => 'Unique Brewery',
            'style' => 'Stout',
            'description' => 'A unique description',
            'abv' => 7.2,
            'price' => 720,
            'stock' => 12,
            'size' => '500ml',
        ]);

        $action = new ExportBeersAction;

        $filePath = $action->execute();

        $csvContent = Storage::disk('local')->get($filePath);

        $this->assertStringContainsString($beer->id, $csvContent);
        $this->assertStringContainsString('https://example.com/test-beer/', $csvContent);
        $this->assertStringContainsString('Unique Beer Name', $csvContent);
        $this->assertStringContainsString('Unique Brewery', $csvContent);
        $this->assertStringContainsString('Stout', $csvContent);
        $this->assertStringContainsString('A unique description', $csvContent);
        $this->assertStringContainsString('7.2', $csvContent);
        $this->assertStringContainsString('720', $csvContent);
        $this->assertStringContainsString('12', $csvContent);
        $this->assertStringContainsString('500ml', $csvContent);
    }

    public function test_it_returns_file_path(): void
    {
        Storage::fake('local');

        $action = new ExportBeersAction;

        $filePath = $action->execute();

        $this->assertStringStartsWith('exports/beers-', $filePath);
        $this->assertStringEndsWith('.csv', $filePath);
    }
}
