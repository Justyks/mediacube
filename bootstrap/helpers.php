<?php

if (!function_exists('api_response')) {
    function api_response($content = '', $status = 200, array $headers = [])
    {
        if (in_array($status, [200, 201]))
            return api_success($content, $status, $headers);

        return api_error($content->error ?? $content, $status, $headers);
    }
}

if (!function_exists('api_success')) {
    function api_success($content = '', $status = 200, array $headers = [])
    {
        return response()->json([
            'success' => 1,
            'error' => null,
            'data' => $content,
        ], $status, $headers);
    }
}

if (!function_exists('api_error')) {
    function api_error($content = '', $status = 400, array $headers = [])
    {
        return response()->json([
            'success' => 0,
            'error' => $content,
            'data' => null,
        ], $status, $headers);
    }
}
