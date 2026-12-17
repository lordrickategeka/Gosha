<?php

return [
    // Slow-request logging is intentionally lightweight and can be disabled
    // with PERFORMANCE_MONITORING=false if a deployment needs zero overhead.
    'enabled' => env('PERFORMANCE_MONITORING', true),
    'slow_request_ms' => (int) env('SLOW_REQUEST_MS', 800),
];
