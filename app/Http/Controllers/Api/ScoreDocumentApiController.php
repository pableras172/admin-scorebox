<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\BandType;
use App\Models\MusicGenre;
use App\Models\ScoreDocument;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ScoreDocumentApiController extends Controller
{
    /**
     * List all published score documents with optional search and filters.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ScoreDocument::query()->published()->with(['author', 'musicGenre', 'bandType']);

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function (Builder $q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('composer', 'like', "%{$search}%")
                    ->orWhere('instrument', 'like', "%{$search}%")
                    ->orWhere('genre', 'like', "%{$search}%")
                    ->orWhereHas('author', fn (Builder $a): Builder => $a->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('musicGenre', fn (Builder $g): Builder => $g->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('bandType', fn (Builder $b): Builder => $b->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('sku')) {
            $query->where('sku', trim((string) $request->query('sku')));
        }

        if ($request->filled('author_id')) {
            $query->where('author_id', (int) $request->query('author_id'));
        } elseif ($request->filled('author')) {
            $author = trim((string) $request->query('author'));
            $query->where(function (Builder $q) use ($author): void {
                $q->where('composer', 'like', "%{$author}%")
                    ->orWhereHas('author', fn (Builder $a): Builder => $a->where('slug', $author)->orWhere('name', 'like', "%{$author}%"));
            });
        }

        if ($request->filled('music_genre_id')) {
            $query->where('music_genre_id', (int) $request->query('music_genre_id'));
        } elseif ($request->filled('genre')) {
            $genre = trim((string) $request->query('genre'));
            $query->where(function (Builder $q) use ($genre): void {
                $q->where('genre', 'like', "%{$genre}%")
                    ->orWhereHas('musicGenre', fn (Builder $g): Builder => $g->where('slug', $genre)->orWhere('name', 'like', "%{$genre}%"));
            });
        }

        if ($request->filled('band_type_id')) {
            $query->where('band_type_id', (int) $request->query('band_type_id'));
        } elseif ($request->filled('band_type')) {
            $bandType = trim((string) $request->query('band_type'));
            $query->whereHas('bandType', fn (Builder $b): Builder => $b->where('slug', $bandType)->orWhere('name', 'like', "%{$bandType}%"));
        }

        if ($request->filled('instrument')) {
            $instrument = trim((string) $request->query('instrument'));
            $query->where('instrument', 'like', "%{$instrument}%");
        }

        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->query('difficulty'));
        }

        if ($request->has('is_premium_only')) {
            $isPremium = filter_var($request->query('is_premium_only'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isPremium !== null) {
                $query->where('is_premium_only', $isPremium);
            }
        }

        $sortField = match ($request->query('sort_by')) {
            'title' => 'title',
            'composer' => 'composer',
            'downloads_count' => 'downloads_count',
            'file_size' => 'file_size',
            'price' => 'price',
            'published_at' => 'published_at',
            default => 'id',
        };

        $sortOrder = strtolower((string) $request->query('order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortField, $sortOrder);

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(fn (ScoreDocument $score): array => $this->transformScoreDocument($score));

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Create or update score documents in the catalog (supports single piece or batch).
     */
    public function store(Request $request): JsonResponse
    {
        $batch = null;
        if ($request->has('pieces') && is_array($request->input('pieces'))) {
            $batch = $request->input('pieces');
        } elseif ($request->has('scores') && is_array($request->input('scores'))) {
            $batch = $request->input('scores');
        } elseif ($request->has('items') && is_array($request->input('items'))) {
            $batch = $request->input('items');
        } elseif (is_array($request->all()) && array_is_list($request->all()) && ! empty($request->all())) {
            $batch = $request->all();
        }

        if ($batch !== null) {
            return $this->processBatchScores($batch);
        }

        return $this->processSingleScore($request);
    }

    /**
     * Batch store/update multiple score pieces in the catalog.
     */
    public function storeBatch(Request $request): JsonResponse
    {
        $items = $request->input('pieces')
            ?? $request->input('scores')
            ?? $request->input('items')
            ?? (array_is_list($request->all()) ? $request->all() : null);

        if (! is_array($items) || empty($items)) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontraron piezas o partituras en el cuerpo de la petición. Envía una lista en "pieces", "scores", "items" o un arreglo JSON raíz.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->processBatchScores($items);
    }

    /**
     * Get details of a single score document.
     */
    public function show(int $id): JsonResponse
    {
        $score = ScoreDocument::query()->published()->with(['author', 'musicGenre', 'bandType'])->find($id);

        if (! $score) {
            return response()->json([
                'success' => false,
                'message' => 'Documento o partitura no encontrado.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformScoreDocument($score),
        ]);
    }

    /**
     * Download the score document binary file.
     */
    public function download(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $score = ScoreDocument::query()->published()->find($id);

        if (! $score) {
            return response()->json([
                'success' => false,
                'message' => 'Documento o partitura no encontrado o no disponible.',
            ], Response::HTTP_NOT_FOUND);
        }

        // If the document is restricted to PRO users, inspect header or query flag if provided
        if ($score->is_premium_only) {
            $isUserPremium = $request->header('X-User-Is-Premium')
                ?? $request->query('user_is_premium');

            if ($isUserPremium !== null && ! filter_var($isUserPremium, FILTER_VALIDATE_BOOLEAN)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Este documento es exclusivo para usuarios con suscripción PRO.',
                ], Response::HTTP_FORBIDDEN);
            }
        }

        if (! Storage::disk('local')->exists($score->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'El archivo no se encuentra disponible en el almacenamiento del servidor.',
            ], Response::HTTP_NOT_FOUND);
        }

        $score->incrementDownloads();

        return Storage::disk('local')->download(
            $score->file_path,
            $score->file_name,
            [
                'Content-Type' => $score->mime_type ?: 'application/pdf',
                'Cache-Control' => 'no-cache, must-revalidate',
            ]
        );
    }

    /**
     * List all active music genres for filtering in client apps.
     */
    public function genres(): JsonResponse
    {
        $genres = MusicGenre::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description']);

        return response()->json([
            'success' => true,
            'data' => $genres,
        ]);
    }

    /**
     * List all active band types / formations for filtering in client apps.
     */
    public function bandTypes(): JsonResponse
    {
        $types = BandType::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description']);

        return response()->json([
            'success' => true,
            'data' => $types,
        ]);
    }

    /**
     * List all active authors/composers for client apps.
     */
    public function authors(Request $request): JsonResponse
    {
        $query = Author::query()->active()->withCount([
            'scoreDocuments' => fn ($q) => $q->published(),
        ]);

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('country', 'like', "%{$search}%");
            });
        }

        if ($request->filled('country')) {
            $query->where('country', trim((string) $request->query('country')));
        }

        if ($request->has('featured')) {
            $isFeatured = filter_var($request->query('featured'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isFeatured !== null) {
                $query->where('is_featured', $isFeatured);
            }
        }

        $query->orderBy('name');

        $perPage = min(max((int) $request->query('per_page', 30), 1), 100);
        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(fn (Author $author): array => $this->transformAuthor($author));

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Get details of a single author/composer and their published scores.
     */
    public function authorDetail(int $id): JsonResponse
    {
        $author = Author::query()->active()->with([
            'scoreDocuments' => fn ($q) => $q->published()->with(['musicGenre', 'bandType']),
        ])->find($id);

        if (! $author) {
            return response()->json([
                'success' => false,
                'message' => 'Autor o compositor no encontrado o no disponible.',
            ], Response::HTTP_NOT_FOUND);
        }

        $data = $this->transformAuthor($author);
        $data['scores'] = $author->scoreDocuments->map(fn (ScoreDocument $score): array => $this->transformScoreDocument($score));

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Process a single score piece request.
     */
    private function processSingleScore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100'],
            'author_id' => ['nullable', 'integer', 'exists:authors,id'],
            'author' => ['nullable', 'string', 'max:255'],
            'composer' => ['nullable', 'string', 'max:255'],
            'music_genre_id' => ['nullable', 'integer', 'exists:music_genres,id'],
            'genre' => ['nullable', 'string', 'max:255'],
            'band_type_id' => ['nullable', 'integer', 'exists:band_types,id'],
            'band_type' => ['nullable', 'string', 'max:255'],
            'instrument' => ['nullable', 'string', 'max:255'],
            'difficulty' => ['nullable', 'string', 'in:easy,medium,hard'],
            'description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_premium_only' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'publication_end_at' => ['nullable', 'date'],
            'file' => ['nullable', 'file', 'max:51200'],
            'file_path' => ['nullable', 'string', 'max:255'],
            'file_name' => ['nullable', 'string', 'max:255'],
            'file_size' => ['nullable', 'integer', 'min:0'],
            'mime_type' => ['nullable', 'string', 'max:100'],
        ]);

        $uploadedFile = $request->file('file');
        $result = $this->saveOrUpdateScore($validated, $uploadedFile);

        $statusCode = $result['action'] === 'created' ? Response::HTTP_CREATED : Response::HTTP_OK;
        $message = $result['action'] === 'created'
            ? 'Pieza musical creada y registrada correctamente en el catálogo.'
            : 'Pieza musical actualizada correctamente en el catálogo.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'action' => $result['action'],
            'data' => $this->transformScoreDocument($result['score']),
        ], $statusCode);
    }

    /**
     * Process multiple score pieces in a batch.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function processBatchScores(array $items): JsonResponse
    {
        $processed = [];
        $createdCount = 0;
        $updatedCount = 0;
        $errors = [];

        foreach ($items as $index => $itemData) {
            if (! is_array($itemData) || empty($itemData['title'])) {
                $errors[] = [
                    'index' => $index,
                    'message' => 'El campo "title" es obligatorio para cada pieza musical.',
                ];

                continue;
            }

            try {
                $result = $this->saveOrUpdateScore($itemData);
                if ($result['action'] === 'created') {
                    $createdCount++;
                } else {
                    $updatedCount++;
                }
                $processed[] = $this->transformScoreDocument($result['score']);
            } catch (Throwable $e) {
                $errors[] = [
                    'index' => $index,
                    'title' => $itemData['title'] ?? "Elemento {$index}",
                    'message' => $e->getMessage(),
                ];
            }
        }

        $totalProcessed = $createdCount + $updatedCount;
        $success = $totalProcessed > 0;

        return response()->json([
            'success' => $success,
            'message' => "Se han procesado {$totalProcessed} piezas en el catálogo ({$createdCount} creadas, {$updatedCount} actualizadas).",
            'summary' => [
                'total_received' => count($items),
                'processed' => $totalProcessed,
                'created' => $createdCount,
                'updated' => $updatedCount,
                'failed' => count($errors),
            ],
            'errors' => $errors,
            'data' => $processed,
        ], $success ? Response::HTTP_CREATED : Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * Save or update an individual score record.
     *
     * @param  array<string, mixed>  $data
     * @return array{score: ScoreDocument, action: string}
     */
    private function saveOrUpdateScore(array $data, ?UploadedFile $uploadedFile = null): array
    {
        $sku = isset($data['sku']) && filled($data['sku']) ? trim((string) $data['sku']) : null;

        $score = null;
        if ($sku !== null) {
            $score = ScoreDocument::where('sku', $sku)->first();
        }

        $action = 'created';
        if ($score instanceof ScoreDocument) {
            $action = 'updated';
        } else {
            $score = new ScoreDocument;
            $score->sku = $sku;
        }

        $title = trim((string) $data['title']);
        $score->title = $title;

        // Resolve Author / Composer
        $authorId = isset($data['author_id']) && filled($data['author_id']) ? (int) $data['author_id'] : null;
        if ($authorId === null && isset($data['author']) && filled($data['author'])) {
            $authorName = trim((string) $data['author']);
            $authorSlug = Str::slug($authorName);
            $author = Author::firstOrCreate(
                ['slug' => $authorSlug],
                ['name' => $authorName, 'is_active' => true]
            );
            $authorId = $author->id;
        }
        $score->author_id = $authorId;

        if (isset($data['composer']) && filled($data['composer'])) {
            $score->composer = trim((string) $data['composer']);
        } elseif (isset($data['author']) && filled($data['author'])) {
            $score->composer = trim((string) $data['author']);
        }

        // Resolve Music Genre
        $genreId = isset($data['music_genre_id']) && filled($data['music_genre_id']) ? (int) $data['music_genre_id'] : null;
        if ($genreId === null && isset($data['genre']) && filled($data['genre'])) {
            $genreName = trim((string) $data['genre']);
            $genreSlug = Str::slug($genreName);
            $genre = MusicGenre::firstOrCreate(
                ['slug' => $genreSlug],
                ['name' => $genreName, 'is_active' => true]
            );
            $genreId = $genre->id;
        }
        $score->music_genre_id = $genreId;
        if (isset($data['genre']) && filled($data['genre'])) {
            $score->genre = trim((string) $data['genre']);
        }

        // Resolve Band Type
        $bandTypeId = isset($data['band_type_id']) && filled($data['band_type_id']) ? (int) $data['band_type_id'] : null;
        if ($bandTypeId === null && isset($data['band_type']) && filled($data['band_type'])) {
            $bandTypeName = trim((string) $data['band_type']);
            $bandTypeSlug = Str::slug($bandTypeName);
            $bandType = BandType::firstOrCreate(
                ['slug' => $bandTypeSlug],
                ['name' => $bandTypeName, 'is_active' => true]
            );
            $bandTypeId = $bandType->id;
        }
        $score->band_type_id = $bandTypeId;

        // Additional musical metadata
        if (array_key_exists('instrument', $data)) {
            $score->instrument = filled($data['instrument']) ? trim((string) $data['instrument']) : null;
        }
        if (array_key_exists('difficulty', $data)) {
            $score->difficulty = filled($data['difficulty']) ? (string) $data['difficulty'] : null;
        }
        if (array_key_exists('description', $data)) {
            $score->description = filled($data['description']) ? trim((string) $data['description']) : null;
        }
        if (array_key_exists('price', $data)) {
            $score->price = filled($data['price']) ? (string) $data['price'] : null;
        }
        if (array_key_exists('is_active', $data)) {
            $score->is_active = (bool) $data['is_active'];
        }
        if (array_key_exists('is_premium_only', $data)) {
            $score->is_premium_only = (bool) $data['is_premium_only'];
        }
        if (array_key_exists('published_at', $data)) {
            $score->published_at = filled($data['published_at']) ? Carbon::parse($data['published_at']) : null;
        } elseif ($action === 'created' && $score->is_active && $score->published_at === null) {
            $score->published_at = now();
        }
        if (array_key_exists('publication_end_at', $data)) {
            $score->publication_end_at = filled($data['publication_end_at']) ? Carbon::parse($data['publication_end_at']) : null;
        }

        // File handling
        if ($uploadedFile instanceof UploadedFile) {
            $filePath = $uploadedFile->store('score_documents', 'local');
            $score->file_path = $filePath;
            $score->file_name = $uploadedFile->getClientOriginalName();
            $score->file_size = $uploadedFile->getSize();
            $score->mime_type = $uploadedFile->getMimeType() ?: 'application/pdf';
        } elseif (isset($data['file_path']) && filled($data['file_path'])) {
            $filePath = trim((string) $data['file_path']);
            $score->file_path = $filePath;
            $score->file_name = isset($data['file_name']) && filled($data['file_name']) ? trim((string) $data['file_name']) : basename($filePath);

            if (Storage::disk('local')->exists($filePath)) {
                $score->file_size = Storage::disk('local')->size($filePath);
                $score->mime_type = Storage::disk('local')->mimeType($filePath) ?: 'application/pdf';
            } else {
                $score->file_size = (int) ($data['file_size'] ?? 0);
                $score->mime_type = (string) ($data['mime_type'] ?? 'application/pdf');
            }
        } elseif ($action === 'created' && empty($score->file_path)) {
            $slug = Str::slug($sku ?: $title, '_');
            $score->file_path = "score_documents/{$slug}.pdf";
            $score->file_name = "{$slug}.pdf";
            $score->file_size = (int) ($data['file_size'] ?? 0);
            $score->mime_type = 'application/pdf';
        }

        $score->save();

        $score->load(['author', 'musicGenre', 'bandType']);

        return [
            'score' => $score,
            'action' => $action,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformAuthor(Author $author): array
    {
        return [
            'id' => $author->id,
            'name' => $author->name,
            'slug' => $author->slug,
            'country' => $author->country,
            'photo_url' => $author->photo_url,
            'birth_year' => $author->birth_year,
            'death_year' => $author->death_year,
            'website_url' => $author->website_url,
            'spotify_url' => $author->spotify_url,
            'youtube_url' => $author->youtube_url,
            'instagram_url' => $author->instagram_url,
            'social_links' => $author->social_links,
            'bio' => $author->bio,
            'is_featured' => $author->is_featured,
            'scores_count' => $author->score_documents_count ?? $author->scoreDocuments()->published()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformScoreDocument(ScoreDocument $score): array
    {
        return [
            'id' => $score->id,
            'title' => $score->title,
            'sku' => $score->sku,
            'author_id' => $score->author_id,
            'composer' => $score->author?->name ?? $score->composer,
            'author' => $score->author ? [
                'id' => $score->author->id,
                'name' => $score->author->name,
                'slug' => $score->author->slug,
                'country' => $score->author->country,
                'photo_url' => $score->author->photo_url,
                'birth_year' => $score->author->birth_year,
                'death_year' => $score->author->death_year,
                'website_url' => $score->author->website_url,
                'spotify_url' => $score->author->spotify_url,
                'youtube_url' => $score->author->youtube_url,
                'instagram_url' => $score->author->instagram_url,
                'is_featured' => $score->author->is_featured,
            ] : null,
            'instrument' => $score->instrument,
            'genre' => $score->musicGenre?->name ?? $score->genre,
            'music_genre' => $score->musicGenre ? [
                'id' => $score->musicGenre->id,
                'name' => $score->musicGenre->name,
                'slug' => $score->musicGenre->slug,
            ] : null,
            'band_type' => $score->bandType ? [
                'id' => $score->bandType->id,
                'name' => $score->bandType->name,
                'slug' => $score->bandType->slug,
            ] : null,
            'difficulty' => $score->difficulty,
            'description' => $score->description,
            'price' => $score->price,
            'file_name' => $score->file_name,
            'file_size' => $score->file_size,
            'formatted_file_size' => $score->formatted_file_size,
            'mime_type' => $score->mime_type,
            'is_active' => $score->is_active,
            'is_premium_only' => $score->is_premium_only,
            'published_at' => $score->published_at?->toIso8601String(),
            'publication_end_at' => $score->publication_end_at?->toIso8601String(),
            'downloads_count' => $score->downloads_count,
            'download_url' => route('api.scores.download', ['id' => $score->id]),
            'created_at' => $score->created_at?->toIso8601String(),
            'updated_at' => $score->updated_at?->toIso8601String(),
        ];
    }
}
