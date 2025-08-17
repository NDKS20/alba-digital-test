<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;

class HelperService
{
    // Helper function to compare detail (single)
    public static function areDetailEqual($modelDetail, $inputDetail)
    {
        // Convert modelDetail to array if needed
        if ($modelDetail instanceof Model) {
            $modelDetail = $modelDetail->toArray();
        } elseif ($modelDetail instanceof Collection) {
            $modelDetail = $modelDetail->toArray();
        }

        // Convert inputDetail to array if needed
        if ($inputDetail instanceof Model) {
            $inputDetail = $inputDetail->toArray();
        } elseif ($inputDetail instanceof Collection) {
            $inputDetail = $inputDetail->toArray();
        }

        // Remove all ended with _at
        $modelDetail = array_filter($modelDetail, function ($key) {
            return !str_ends_with($key, '_at');
        }, ARRAY_FILTER_USE_KEY);

        $inputDetail = array_filter($inputDetail, function ($key) {
            return !str_ends_with($key, '_at');
        }, ARRAY_FILTER_USE_KEY);

        // Enhanced ID mapping - handle various identification fields in input
        $identificationFields = ['detail_id', 'product_id', 'account_code'];

        foreach ($identificationFields as $field) {
            if (isset($inputDetail[$field]) && !isset($inputDetail['id']) && isset($modelDetail['id'])) {
                $inputDetail['id'] = $inputDetail[$field];
                break; // Only map the first matching identification field
            }
        }

        // Check for taxi_passenger_id specifically (missing from original identification fields)
        if (isset($inputDetail['taxi_passenger_id']) && !isset($inputDetail['id']) && isset($modelDetail['id'])) {
            $inputDetail['id'] = $inputDetail['taxi_passenger_id'];
        }

        // Get the keys from input detail to know which fields to compare
        $inputKeys = array_keys($inputDetail);

        // Compare only fields that exist in the input
        foreach ($inputKeys as $key) {
            // Skip identification fields that were mapped to id
            if (in_array($key, $identificationFields) && isset($inputDetail['id']) && $inputDetail[$key] == $inputDetail['id']) {
                continue;
            }

            // Skip taxi_passenger_id if it was mapped to id
            if ($key === 'taxi_passenger_id' && isset($inputDetail['id']) && $inputDetail[$key] == $inputDetail['id']) {
                continue;
            }

            // Skip if the key doesn't exist in model
            if (!isset($modelDetail[$key])) {
                continue;
            }

            // Special handling for passengers array
            if ($key === 'passengers') {
                // If model has passengers relation loaded
                if (isset($modelDetail['passengers']) && is_array($modelDetail['passengers'])) {
                    // Compare passengers arrays with fallback matching
                    $fallbackStrategies = [
                        ['customer_id'],
                        ['phone_number_1', 'name']
                    ];
                    if (!self::areDetailsEqual($modelDetail['passengers'], $inputDetail['passengers'], $fallbackStrategies)) {
                        return false;
                    }
                }
                continue; // Skip further comparison for passengers
            }

            // Special handling for time fields (e.g., "08:00:00" vs "08:00")
            if (preg_match('/time$/', $key) && is_string($modelDetail[$key]) && is_string($inputDetail[$key])) {
                $modelTime = substr($modelDetail[$key], 0, 5); // Get first 5 chars (HH:MM)
                $inputTime = substr($inputDetail[$key], 0, 5); // Get first 5 chars (HH:MM)

                if ($modelTime === $inputTime) {
                    continue; // Times match when comparing only HH:MM part
                }
            }

            // Log detailed comparison for each field
            $modelValue = $modelDetail[$key];
            $inputValue = $inputDetail[$key];

            // Only convert to numeric if both values are already numeric types (int/float)
            // Don't convert strings that happen to be numeric (like phone numbers, codes, etc.)
            $modelIsNumericType = is_int($modelDetail[$key]) || is_float($modelDetail[$key]);
            $inputIsNumericType = is_int($inputDetail[$key]) || is_float($inputDetail[$key]);

            // Special handling for numeric fields (handle int vs float)
            // Only if both are already numeric types, not just numeric strings
            if ($modelIsNumericType && $inputIsNumericType) {
                $inputValue = (float) $inputValue;
                $modelValue = (float) $modelValue;
            }

            // If values don't match for this key (using converted values)
            if ($inputValue != $modelValue) {
                return false;
            }
        }

        return true;
    }

    // Helper function to compare details (many) with optional fallback matching strategies
    public static function areDetailsEqual($modelDetails, $inputDetails, $fallbackStrategies = [])
    {
        // Helper function to check if an array is a single associative array (single object)
        // vs an array of associative arrays (multiple objects)
        $isSingleAssociativeArray = function ($data) {
            if (!is_array($data)) return false;
            if (empty($data)) return false;

            // If it's a sequential array starting from 0, it might be multiple objects
            if (array_keys($data) === range(0, count($data) - 1)) {
                return false;
            }

            // If all keys are strings/non-sequential, it's likely a single object
            return true;
        };

        // Convert single model to array if needed
        if ($modelDetails instanceof Model) {
            $modelDetailsArray = [$modelDetails->toArray()];
        } elseif ($modelDetails instanceof Collection) {
            $modelDetailsArray = $modelDetails->toArray();
        } elseif (is_array($modelDetails)) {
            // Check if it's a single object or array of objects
            if ($isSingleAssociativeArray($modelDetails)) {
                $modelDetailsArray = [$modelDetails]; // Wrap single object
            } else {
                $modelDetailsArray = $modelDetails; // Already array of objects
            }
        } else {
            $modelDetailsArray = [$modelDetails]; // Wrap single item
        }

        // Convert single input to array if needed
        if (is_array($inputDetails)) {
            // Check if it's a single object or array of objects
            if ($isSingleAssociativeArray($inputDetails)) {
                $inputDetailsArray = [$inputDetails]; // Wrap single object
            } else {
                $inputDetailsArray = $inputDetails; // Already array of objects
            }
        } else {
            $inputDetailsArray = [$inputDetails]; // Wrap single item
        }

        // Create associative arrays with ID as key for easier comparison
        // Handle cases where model details don't have 'id' but have other identification fields
        $modelDetailsById = [];
        foreach ($modelDetailsArray as $modelDetail) {
            $identificationFields = ['id', 'detail_id', 'product_id', 'account_code', 'taxi_passenger_id'];
            $id = null;

            // Try to find an identification field that exists in the model detail
            foreach ($identificationFields as $field) {
                if (isset($modelDetail[$field])) {
                    $id = $modelDetail[$field];
                    break;
                }
            }

            if ($id !== null) {
                // Ensure the model detail has an 'id' field for consistency
                if (!isset($modelDetail['id'])) {
                    $modelDetail['id'] = $id;
                }
                $modelDetailsById[$id] = $modelDetail;
            }
        }

        // Map input details to use same key structure as model
        $mappedInputDetails = [];
        foreach ($inputDetailsArray as $input) {
            // Enhanced identification field mapping
            $identificationFields = ['detail_id', 'product_id', 'account_code', 'taxi_passenger_id', 'id'];
            $id = null;

            // Try to find an identification field that exists in the input
            foreach ($identificationFields as $field) {
                if (isset($input[$field])) {
                    $id = $input[$field];
                    break;
                }
            }

            if ($id !== null) {
                $mappedInput = $input;

                // Set the id field to ensure consistency
                if (!isset($mappedInput['id'])) {
                    $mappedInput['id'] = $id;
                }

                // Handle time fields in each detail
                foreach ($mappedInput as $key => $value) {
                    if (preg_match('/time$/', $key) && is_string($value) && strlen($value) <= 5) {
                        // If time format is HH:MM, pad it to match HH:MM:00
                        $mappedInput[$key] = $value . (strlen($value) === 5 ? ':00' : '');
                    }
                }

                $mappedInputDetails[$id] = $mappedInput;
            }
        }

        // Check if model IDs exist in input details (not the other way around)
        // We only care that every model detail has a corresponding input detail
        $modelIds = array_keys($modelDetailsById);
        $inputIds = array_keys($mappedInputDetails);

        // Check if all model IDs exist in input IDs
        $missingInputIds = array_diff($modelIds, $inputIds);
        if (!empty($missingInputIds)) {
            // If we have fallback strategies, try to match unmatched items
            if (!empty($fallbackStrategies)) {
                return self::tryFallbackMatching($modelDetailsArray, $inputDetailsArray, $mappedInputDetails, $fallbackStrategies);
            }

            return false;
        }

        // Compare each model detail with its corresponding input detail
        foreach ($modelDetailsById as $id => $modelDetail) {
            $inputDetail = $mappedInputDetails[$id];

            if (!self::areDetailEqual($modelDetail, $inputDetail)) {
                return false;
            }
        }

        return true;
    }

    // Generic fallback matching for any type of details
    private static function tryFallbackMatching($modelDetails, $inputDetails, $mappedInputDetails, $fallbackStrategies)
    {
        $modelDetailsById = collect($modelDetails)->keyBy('id')->toArray();
        $matchedInputs = array_keys($mappedInputDetails);

        // Filter out already matched inputs
        $unmatchedInputs = array_filter($inputDetails, function ($input) use ($matchedInputs) {
            $identificationFields = ['detail_id', 'product_id', 'account_code', 'id', 'taxi_passenger_id'];

            foreach ($identificationFields as $field) {
                if (isset($input[$field]) && in_array($input[$field], $matchedInputs)) {
                    return false;
                }
            }
            return true;
        });

        // Try each fallback strategy
        foreach ($fallbackStrategies as $strategy) {
            foreach ($unmatchedInputs as $inputDetail) {
                $found = false;

                // Check if all strategy fields exist in input
                $strategyValues = [];
                $hasAllFields = true;

                foreach ($strategy as $field) {
                    if (!isset($inputDetail[$field]) || empty($inputDetail[$field])) {
                        $hasAllFields = false;
                        break;
                    }
                    $strategyValues[$field] = $inputDetail[$field];
                }

                if (!$hasAllFields) {
                    continue;
                }

                // Try to find matching model detail using this strategy
                foreach ($modelDetails as $modelDetail) {
                    $matches = true;

                    foreach ($strategy as $field) {
                        if (!isset($modelDetail[$field]) || $modelDetail[$field] != $strategyValues[$field]) {
                            $matches = false;
                            break;
                        }
                    }

                    if ($matches) {
                        // Found a match, now compare all fields using areDetailEqual
                        $tempInput = $inputDetail;
                        if (!isset($tempInput['id'])) {
                            $tempInput['id'] = $modelDetail['id'];
                        }

                        if (self::areDetailEqual($modelDetail, $tempInput)) {
                            $found = true;
                            break;
                        }
                    }
                }

                if (!$found) {
                    return false;
                }
            }
        }

        return true;
    }
}
