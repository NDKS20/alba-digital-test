<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class CacheManager
{
    /**
     * Clear cache by key patterns - simple and clean
     * 
     * @param array $patterns Array of cache key patterns to clear (e.g., ['users:', 'posts:', 'categories:'])
     */
    public static function clearByPatterns(array $patterns): void
    {
        try {
            // Get all cache keys from database
            $allKeys = DB::table('cache')->pluck('key')->toArray();
            $keysToDelete = [];

            // Find keys that match any of the patterns
            foreach ($allKeys as $key) {
                foreach ($patterns as $pattern) {
                    if (str_starts_with($key, $pattern)) {
                        $keysToDelete[] = $key;
                        break;
                    }
                }
            }

            if (empty($keysToDelete)) {
                Log::info('[CACHE] No keys found matching patterns', ['patterns' => $patterns]);
                return;
            }

            // Delete matching cache keys
            foreach ($keysToDelete as $key) {
                Cache::forget($key);
            }

            Log::info('[CACHE] Cleared cache by patterns', [
                'patterns' => $patterns,
                'keys_cleared' => $keysToDelete,
                'count' => count($keysToDelete)
            ]);
        } catch (\Exception $e) {
            Log::error('[CACHE] Failed to clear cache by patterns', [
                'patterns' => $patterns,
                'error' => $e->getMessage()
            ]);
        }
    }
}
