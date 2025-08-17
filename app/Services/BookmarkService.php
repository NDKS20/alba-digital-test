<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;
use App\Models\Bookmark;
use App\Helpers\Error;
use App\Helpers\CacheManager;

class BookmarkService implements ResourceService
{


    private static function cacheKey(Request $request): string
    {
        return 'bookmarks:' . md5(serialize([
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
        return "bookmark:{$id}";
    }

    public static function getAll($sorter = null, $search = null, $page = null, $perPage = null)
    {
        return Bookmark::fetch(
            sorter: $sorter,
            search: $search,
            page: $page,
            perPage: $perPage,
            searchColumns: ['post.title'],
        );
    }

    public static function getAllByRequest(Request $request)
    {
        $key = static::cacheKey($request);

        // Check if cache exists before fetching
        $cacheExists = Cache::has($key);

        if ($cacheExists) {
            Log::info('[CACHE HIT] Bookmarks list retrieved from cache', [
                'cache_key' => $key,
                'request_params' => $request->only(['search', 'sorter', 'filters', 'page', 'pageSize', 'date_range'])
            ]);
        } else {
            Log::info('[CACHE MISS] Bookmarks list will be fetched from database', [
                'cache_key' => $key,
                'request_params' => $request->only(['search', 'sorter', 'filters', 'page', 'pageSize', 'date_range'])
            ]);
        }

        return Cache::remember($key, 15 * 60, function () use ($request, $key) {
            Log::info('[DATABASE QUERY] Executing Bookmarks query and caching result', ['cache_key' => $key]);
            return Bookmark::fetchByRequest($request, ['post.title'], extras: fn($query) => $query->with(['post.category', 'user']));
        });
    }

    public static function get(string $id): Bookmark|Error
    {
        try {
            $key = static::detailKey($id);

            // Check if cache exists before fetching
            $cacheExists = Cache::has($key);

            if ($cacheExists) {
                Log::info('[CACHE HIT] Bookmark detail retrieved from cache', [
                    'cache_key' => $key,
                    'bookmark_id' => $id
                ]);
            } else {
                Log::info('[CACHE MISS] Bookmark detail will be fetched from database', [
                    'cache_key' => $key,
                    'bookmark_id' => $id
                ]);
            }

            return Cache::remember($key, 15 * 60, function () use ($id, $key) {
                Log::info('[DATABASE QUERY] Executing Bookmark detail query and caching result', [
                    'cache_key' => $key,
                    'bookmark_id' => $id
                ]);
                return Bookmark::findOrFail($id);
            });
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            return new Error('Data bookmark tidak ditemukan', 404);
        } catch (Exception $e) {
            Log::error($e);
            return new Error('Terjadi kesalahan', 400);
        }
    }

    public static function store(array $data): Bookmark|Error
    {
        try {
            DB::beginTransaction();

            $model = Bookmark::create($data);
            if (!$model) {
                throw new Exception('Gagal menambahkan data bookmark');
            }

            DB::commit();
            static::invalidateCache($model->id);

            return $model;
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            DB::rollBack();
            return new Error('Data bookmark sudah ada', 422);
        } catch (Exception $e) {
            Log::error($e);
            DB::rollBack();
            return new Error($e->getMessage(), 400);
        }
    }

    public static function update(string $id, array $data): Bookmark|Error
    {
        try {
            DB::beginTransaction();

            $model = Bookmark::findOrFail($id);
            if (!$model->update($data)) {
                throw new Exception('Gagal mengubah data bookmark');
            }

            DB::commit();
            static::invalidateCache($model->id);

            return $model;
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            DB::rollBack();
            return new Error('Data bookmark tidak ditemukan', 404);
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

            $model = Bookmark::findOrFail($id);
            if (!$model->delete()) {
                throw new Exception('Gagal menghapus data bookmark');
            }

            DB::commit();
            static::invalidateCache($id);

            return null;
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            DB::rollBack();
            return new Error('Data bookmark tidak ditemukan', 404);
        } catch (Exception $e) {
            Log::error($e);
            DB::rollBack();
            return new Error($e->getMessage(), 400);
        }
    }

    private static function invalidateCache(?string $bookmarkId = null): void
    {
        try {
            Log::info('[CACHE INVALIDATION] Clearing bookmark-related cache patterns', [
                'bookmark_id' => $bookmarkId
            ]);

            // Clear only specific cache patterns
            $patterns = ['bookmarks:', 'users:', 'posts:']; // Bookmarks affect user and post counts
            if ($bookmarkId) {
                $patterns[] = "bookmark:{$bookmarkId}";
            }

            CacheManager::clearByPatterns($patterns);
        } catch (Exception $e) {
            Log::error('[CACHE INVALIDATION] Cache invalidation failed', [
                'error' => $e->getMessage(),
                'bookmark_id' => $bookmarkId
            ]);
        }
    }
}
