<?php

if (!function_exists('setting')) {
    /**
     * Get setting value by key with optional default
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function setting(string $key, $default = null)
    {
        static $settings = null;
        
        // Load all settings once
        if ($settings === null) {
            $settings = \App\Models\Setting::all()
                ->mapWithKeys(fn($item) => [$item->key => $item->readableValue()])
                ->all();
        }
        
        return $settings[$key] ?? $default;
    }
}
