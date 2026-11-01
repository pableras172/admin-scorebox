<?php

declare(strict_types=1);

namespace Tests\Feature\ScoreDocuments;

use App\Models\ScoreDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ScoreDocumentCatalogApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.scorebox.api_key' => 'secret-test-key']);
        Storage::fake('local');
    }

    public function test_it_rejects_unauthorized_catalog_request(): void
    {
        $response = $this->postJson('/api/v1/scores', [
            'title' => 'Canon in D',
        ]);

        $response->assertStatus(401);
    }

    public function test_it_creates_a_single_score_piece_with_auto_author_genre_band_type(): void
    {
        $payload = [
            'title' => 'Amparito Roca',
            'sku' => 'score_amparito_roca',
            'author' => 'Jaime Texidor',
            'genre' => 'Pasodoble',
            'band_type' => 'Banda de Música',
            'instrument' => 'Guion y Particellas',
            'difficulty' => 'medium',
            'price' => 2.50,
            'is_premium_only' => false,
            'description' => 'Pasodoble tradicional español para banda de música.',
        ];

        $response = $this->postJson('/api/v1/scores', $payload, [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'action' => 'created',
            'data' => [
                'title' => 'Amparito Roca',
                'sku' => 'score_amparito_roca',
                'composer' => 'Jaime Texidor',
                'genre' => 'Pasodoble',
                'difficulty' => 'medium',
                'is_active' => true,
            ],
        ]);

        $this->assertDatabaseHas('authors', ['name' => 'Jaime Texidor', 'slug' => 'jaime-texidor']);
        $this->assertDatabaseHas('music_genres', ['name' => 'Pasodoble', 'slug' => 'pasodoble']);
        $this->assertDatabaseHas('band_types', ['name' => 'Banda de Música', 'slug' => 'banda-de-musica']);
        $this->assertDatabaseHas('score_documents', [
            'title' => 'Amparito Roca',
            'sku' => 'score_amparito_roca',
        ]);
    }

    public function test_it_updates_existing_piece_when_sku_matches(): void
    {
        $existing = ScoreDocument::factory()->create([
            'title' => 'Old Title',
            'sku' => 'score_pachelbel_canon',
            'difficulty' => 'easy',
        ]);

        $payload = [
            'title' => 'Canon en Re Mayor (Revisado)',
            'sku' => 'score_pachelbel_canon',
            'composer' => 'Johann Pachelbel',
            'difficulty' => 'medium',
            'price' => 0.00,
        ];

        $response = $this->postJson('/api/v1/scores', $payload, [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'action' => 'updated',
            'data' => [
                'id' => $existing->id,
                'title' => 'Canon en Re Mayor (Revisado)',
                'sku' => 'score_pachelbel_canon',
                'difficulty' => 'medium',
            ],
        ]);

        $this->assertDatabaseHas('score_documents', [
            'id' => $existing->id,
            'title' => 'Canon en Re Mayor (Revisado)',
            'sku' => 'score_pachelbel_canon',
            'difficulty' => 'medium',
        ]);
    }

    public function test_it_creates_piece_with_real_file_upload(): void
    {
        $file = UploadedFile::fake()->create('partitura_suspiros_de_espana.pdf', 1024, 'application/pdf');

        $response = $this->post('/api/v1/scores', [
            'title' => 'Suspiros de España',
            'sku' => 'score_suspiros_espana',
            'composer' => 'Antonio Álvarez Alonso',
            'file' => $file,
        ], [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
            'Accept' => 'application/json',
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'data' => [
                'title' => 'Suspiros de España',
                'file_name' => 'partitura_suspiros_de_espana.pdf',
                'mime_type' => 'application/pdf',
            ],
        ]);
    }

    public function test_it_processes_batch_pieces_via_scores_endpoint(): void
    {
        $payload = [
            'pieces' => [
                [
                    'title' => 'La Gracia de Dios',
                    'sku' => 'score_gracia_dios',
                    'composer' => 'Ramón Roig',
                    'genre' => 'Pasodoble',
                ],
                [
                    'title' => 'El Barberillo de Lavapiés',
                    'sku' => 'score_barberillo',
                    'composer' => 'Francisco Asenjo Barbieri',
                    'genre' => 'Zarzuela',
                ],
            ],
        ];

        $response = $this->postJson('/api/v1/scores', $payload, [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'summary' => [
                'total_received' => 2,
                'processed' => 2,
                'created' => 2,
                'updated' => 0,
                'failed' => 0,
            ],
        ]);

        $this->assertDatabaseHas('score_documents', ['sku' => 'score_gracia_dios']);
        $this->assertDatabaseHas('score_documents', ['sku' => 'score_barberillo']);
    }

    public function test_it_processes_batch_via_dedicated_batch_route_with_raw_array(): void
    {
        $payload = [
            [
                'title' => 'Churumbelerías',
                'sku' => 'score_churumbelerias',
                'composer' => 'Emilio Cebrián',
            ],
            [
                'title' => 'Nuestro Padre Jesús',
                'sku' => 'score_nuestro_padre_jesus',
                'composer' => 'Emilio Cebrián',
            ],
        ];

        $response = $this->postJson('/api/v1/scores/batch', $payload, [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'summary' => [
                'total_received' => 2,
                'processed' => 2,
                'created' => 2,
                'updated' => 0,
            ],
        ]);

        $this->assertDatabaseHas('score_documents', ['sku' => 'score_churumbelerias']);
        $this->assertDatabaseHas('score_documents', ['sku' => 'score_nuestro_padre_jesus']);
    }
}
