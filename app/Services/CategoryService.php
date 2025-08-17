<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;
use App\Models\Category;
use App\Helpers\Error;
use App\Helpers\CacheManager;

class CategoryService implements ResourceService
{


    private static function cacheKey(Request $request): string
    {
        return 'categories:' . md5(serialize([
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
        return "category:{$id}";
    }

    public static function getAll($sorter = null, $search = null, $page = null, $perPage = null)
    {
        return Category::fetch(
            sorter: $sorter,
            search: $search,
            page: $page,
            perPage: $perPage,
            searchColumns: ['name'],
        );
    }

    public static function getAllByRequest(Request $request)
    {
        $key = static::cacheKey($request);

        // Check if cache exists before fetching
        $cacheExists = Cache::has($key);

        if ($cacheExists) {
            Log::info('[CACHE HIT] Categories list retrieved from cache', [
                'cache_key' => $key,
                'request_params' => $request->only(['search', 'sorter', 'filters', 'page', 'pageSize', 'date_range'])
            ]);
        } else {
            Log::info('[CACHE MISS] Categories list will be fetched from database', [
                'cache_key' => $key,
                'request_params' => $request->only(['search', 'sorter', 'filters', 'page', 'pageSize', 'date_range'])
            ]);
        }

        return Cache::remember($key, 15 * 60, function () use ($request, $key) {
            Log::info('[DATABASE QUERY] Executing Categories query and caching result', ['cache_key' => $key]);
            return Category::fetchByRequest($request, ['name']);
        });
    }

    public static function get(string $id): Category|Error
    {
        try {
            $key = static::detailKey($id);

            // Check if cache exists before fetching
            $cacheExists = Cache::has($key);

            if ($cacheExists) {
                Log::info('[CACHE HIT] Category detail retrieved from cache', [
                    'cache_key' => $key,
                    'category_id' => $id
                ]);
            } else {
                Log::info('[CACHE MISS] Category detail will be fetched from database', [
                    'cache_key' => $key,
                    'category_id' => $id
                ]);
            }

            return Cache::remember($key, 15 * 60, function () use ($id, $key) {
                Log::info('[DATABASE QUERY] Executing Category detail query and caching result', [
                    'cache_key' => $key,
                    'category_id' => $id
                ]);
                return Category::findOrFail($id);
            });
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            return new Error('Data kategori tidak ditemukan', 404);
        } catch (Exception $e) {
            Log::error($e);
            return new Error('Terjadi kesalahan', 400);
        }
    }

    public static function store(array $data): Category|Error
    {
        try {
            DB::beginTransaction();

            $model = Category::create($data);
            if (!$model) {
                throw new Exception('Gagal menambahkan data kategori');
            }

            DB::commit();
            static::invalidateCache($model->id);

            return $model;
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            DB::rollBack();
            return new Error('Data kategori sudah ada', 422);
        } catch (Exception $e) {
            Log::error($e);
            DB::rollBack();
            return new Error($e->getMessage(), 400);
        }
    }

    public static function update(string $id, array $data): Category|Error
    {
        try {
            DB::beginTransaction();

            $model = Category::findOrFail($id);
            if (!$model->update($data)) {
                throw new Exception('Gagal mengubah data kategori');
            }

            DB::commit();
            static::invalidateCache($model->id);

            return $model;
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            DB::rollBack();
            return new Error('Data kategori tidak ditemukan', 404);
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

            $model = Category::findOrFail($id);
            if (!$model->delete()) {
                throw new Exception('Gagal menghapus data kategori');
            }

            DB::commit();
            static::invalidateCache($id);

            return null;
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            DB::rollBack();
            return new Error('Data kategori tidak ditemukan', 404);
        } catch (Exception $e) {
            Log::error($e);
            DB::rollBack();
            return new Error($e->getMessage(), 400);
        }
    }

    private static function invalidateCache(?string $categoryId = null): void
    {
        try {
            Log::info('[CACHE INVALIDATION] Clearing category-related cache patterns', [
                'category_id' => $categoryId
            ]);

            // Clear only specific cache patterns
            $patterns = ['categories:', 'posts:']; // Category changes might affect post listings
            if ($categoryId) {
                $patterns[] = "category:{$categoryId}";
            }

            CacheManager::clearByPatterns($patterns);
        } catch (Exception $e) {
            Log::error('[CACHE INVALIDATION] Cache invalidation failed', [
                'error' => $e->getMessage(),
                'category_id' => $categoryId
            ]);
        }
    }
}
