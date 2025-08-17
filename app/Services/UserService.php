<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;
use App\Models\User;
use App\Helpers\Error;
use App\Helpers\CacheManager;

class UserService implements ResourceService
{


    private static function cacheKey(Request $request): string
    {
        return 'users:' . md5(serialize([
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
        return "user:{$id}";
    }

    public static function getAll($sorter = null, $search = null, $page = null, $perPage = null)
    {
        return User::fetch(
            sorter: $sorter,
            search: $search,
            page: $page,
            perPage: $perPage,
            searchColumns: ['username', 'name']
        );
    }

    public static function getAllByRequest(Request $request)
    {
        $key = static::cacheKey($request);

        // Check if cache exists before fetching
        $cacheExists = Cache::has($key);

        if ($cacheExists) {
            Log::info('[CACHE HIT] Users list retrieved from cache', [
                'cache_key' => $key,
                'request_params' => $request->only(['search', 'sorter', 'filters', 'page', 'pageSize', 'date_range'])
            ]);
        } else {
            Log::info('[CACHE MISS] Users list will be fetched from database', [
                'cache_key' => $key,
                'request_params' => $request->only(['search', 'sorter', 'filters', 'page', 'pageSize', 'date_range'])
            ]);
        }

        return Cache::remember($key, 15 * 60, function () use ($request, $key) {
            Log::info('[DATABASE QUERY] Executing Users query and caching result', ['cache_key' => $key]);
            return User::fetchByRequest($request, ['username', 'name'], extras: fn($query) => $query->with(['posts', 'bookmarks.post']));
        });
    }

    public static function get(string $id): User|Error
    {
        try {
            $key = static::detailKey($id);

            // Check if cache exists before fetching
            $cacheExists = Cache::has($key);

            if ($cacheExists) {
                Log::info('[CACHE HIT] User detail retrieved from cache', [
                    'cache_key' => $key,
                    'user_id' => $id
                ]);
            } else {
                Log::info('[CACHE MISS] User detail will be fetched from database', [
                    'cache_key' => $key,
                    'user_id' => $id
                ]);
            }

            return Cache::remember($key, 15 * 60, function () use ($id, $key) {
                Log::info('[DATABASE QUERY] Executing User detail query and caching result', [
                    'cache_key' => $key,
                    'user_id' => $id
                ]);
                return User::findOrFail($id);
            });
        } catch (ModelNotFoundException $e) {
            Log::error($e);
            return new Error('User not found', 404);
        } catch (Exception $e) {
            Log::error($e);
            return new Error('An error occurred', 500);
        }
    }

    public static function store(array $data): User|Error
    {
        try {
            DB::beginTransaction();

            $model = User::create(Arr::except($data, ['role']));
            $model->syncRoles($data['role']);

            DB::commit();
            static::invalidateCache($model->id);

            return $model;
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            Log::error($e);
            return new Error('User already exists', 400);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error($e);
            return new Error('An error occurred', 500);
        }
    }

    public static function update(string $id, array $data): User|Error
    {
        try {
            $user = User::findOrFail($id);

            if (isset($data['password'])) {
                $data['password'] = bcrypt($data['password']);
            }

            DB::beginTransaction();

            $user->update(Arr::except($data, ['role']));

            if (isset($data['role'])) {
                $user->syncRoles($data['role']);
            }

            DB::commit();
            static::invalidateCache($user->id);

            return $user;
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            Log::error($e);
            return new Error('User not found', 404);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error($e);
            return new Error('An error occurred', 500);
        }
    }

    public static function delete(string $id): null|Error
    {
        try {
            DB::beginTransaction();

            $user = User::findOrFail($id);
            $user->delete();

            DB::commit();
            static::invalidateCache($id);

            return null;
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            Log::error($e);
            return new Error('User not found', 404);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error($e);
            return new Error('An error occurred', 500);
        }
    }

    private static function invalidateCache(?string $userId = null): void
    {
        try {
            Log::info('[CACHE INVALIDATION] Clearing user-related cache patterns', [
                'user_id' => $userId
            ]);

            // Clear only specific cache patterns
            $patterns = ['users:', 'posts:', 'bookmarks:']; // User changes affect posts and bookmarks
            if ($userId) {
                $patterns[] = "user:{$userId}";
            }

            CacheManager::clearByPatterns($patterns);
        } catch (Exception $e) {
            Log::error('[CACHE INVALIDATION] Cache invalidation failed', [
                'error' => $e->getMessage(),
                'user_id' => $userId
            ]);
        }
    }
}
