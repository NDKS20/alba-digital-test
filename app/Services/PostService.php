<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;
use App\Models\Post;
use App\Helpers\FileUpload;
use App\Helpers\Error;
use App\Helpers\CacheManager;
use App\Events\PostCreated;

class PostService implements ResourceService
{


    private static function cacheKey(Request $request): string
    {
        return 'posts:' . md5(serialize([
            'search' => $request->get('search'),
            'sorter' => $request->get('sorter'),
            'filters' => $request->get('filters'),
            'page' => $request->get('page', 1),
            'pageSize' => $request->get('pageSize', 15),
            'date_range' => $request->get('date_range'),
        ]));
    }

    private static function detailKey(string $id): string
    {
        return "post:{$id}";
    }

    public static function getAll($sorter = null, $search = null, $page = null, $perPage = null)
    {
        return Post::fetch(
            sorter: $sorter,
            search: $search,
            page: $page,
            perPage: $perPage,
            searchColumns: ['title'],
        );
    }

    public static function getAllByRequest(Request $request)
    {
        $key = static::cacheKey($request);

        // Check if cache exists before fetching
        $cacheExists = Cache::has($key);

        if ($cacheExists) {
            Log::info('[CACHE HIT] Posts list retrieved from cache', [
                'cache_key' => $key,
                'request_params' => $request->only(['search', 'sorter', 'filters', 'page', 'pageSize', 'date_range'])
            ]);
        } else {
            Log::info('[CACHE MISS] Posts list will be fetched from database', [
                'cache_key' => $key,
                'request_params' => $request->only(['search', 'sorter', 'filters', 'page', 'pageSize', 'date_range'])
            ]);
        }

        return Cache::remember($key, 15 * 60, function () use ($request, $key) {
            Log::info('[DATABASE QUERY] Executing Posts query and caching result', ['cache_key' => $key]);
            return Post::fetchByRequest($request, ['category.name', 'title'], extras: fn($query) => $query->with(['category', 'user']));
        });
    }

    public static function get(string $id): Post|Error
    {
        try {
            $key = static::detailKey($id);

            // Check if cache exists before fetching
            $cacheExists = Cache::has($key);

            if ($cacheExists) {
                Log::info('[CACHE HIT] Post detail retrieved from cache', [
                    'cache_key' => $key,
                    'post_id' => $id
                ]);
            } else {
                Log::info('[CACHE MISS] Post detail will be fetched from database', [
                    'cache_key' => $key,
                    'post_id' => $id
                ]);
            }

            return Cache::remember($key, 15 * 60, function () use ($id, $key) {
                Log::info('[DATABASE QUERY] Executing Post detail query and caching result', [
                    'cache_key' => $key,
                    'post_id' => $id
                ]);
                return Post::findOrFail($id);
            });
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            return new Error('Data postingan tidak ditemukan', 404);
        } catch (Exception $e) {
            Log::error($e);
            return new Error('Terjadi kesalahan', 400);
        }
    }

    public static function store(array $data): Post|Error
    {
        try {
            DB::beginTransaction();

            if (isset($data['cover_image'])) {
                $outputImage = FileUpload::upload($data['cover_image'], 'post', false);
                $data['cover_image_url'] = $outputImage->url;
            }

            $model = Post::create($data);
            if (!$model) {
                throw new Exception('Gagal menambahkan data postingan');
            }

            DB::commit();
            static::invalidateCache($model->id);

            event(new PostCreated($model));

            return $model;
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            DB::rollBack();
            return new Error('Data postingan sudah ada', 422);
        } catch (Exception $e) {
            Log::error($e);
            DB::rollBack();
            return new Error($e->getMessage(), 400);
        }
    }

    public static function update(string $id, array $data): Post|Error
    {
        try {
            DB::beginTransaction();

            $model = Post::findOrFail($id);

            if (isset($data['cover_image'])) {
                if (!FileUpload::delete($model->cover_image_url)) {
                    throw new Exception('Gagal menghapus cover image');
                }
                $outputImage = FileUpload::upload($data['cover_image'], 'post', false);
                $data['cover_image_url'] = $outputImage->url;
            }

            if (!$model->update($data)) {
                throw new Exception('Gagal mengubah data postingan');
            }

            DB::commit();
            static::invalidateCache($model->id);

            return $model;
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            DB::rollBack();
            return new Error('Data postingan tidak ditemukan', 404);
        } catch (Exception $e) {
            Log::error($e);
            DB::rollBack();
            return new Error($e->getMessage(), 400);
        }
    }

    public static function delete(string $id): null|Error
    {
        try {
            DB::beginTransaction();

            $model = Post::findOrFail($id);

            if (!$model->delete()) {
                throw new Exception('Gagal menghapus data postingan');
            }

            DB::commit();
            static::invalidateCache($id);

            return null;
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            DB::rollBack();
            return new Error('Data postingan tidak ditemukan', 404);
        } catch (Exception $e) {
            Log::error($e);
            DB::rollBack();
            return new Error($e->getMessage(), 400);
        }
    }

    private static function invalidateCache(?string $postId = null): void
    {
        try {
            Log::info('[CACHE INVALIDATION] Clearing post-related cache patterns', [
                'post_id' => $postId
            ]);

            // Clear only specific cache patterns
            $patterns = ['posts:', 'categories:', 'users:'];
            if ($postId) {
                $patterns[] = "post:{$postId}";
            }

            CacheManager::clearByPatterns($patterns);
        } catch (Exception $e) {
            Log::error('[CACHE INVALIDATION] Cache invalidation failed', [
                'error' => $e->getMessage(),
                'post_id' => $postId
            ]);
        }
    }
}
