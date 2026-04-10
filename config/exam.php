<?php

return [
    'warning_limit' => env('EXAM_WARNING_LIMIT', 3),
    'hidden_threshold_ms' => env('EXAM_HIDDEN_THRESHOLD_MS', 3000),
    'violation_cooldown_ms' => env('EXAM_VIOLATION_COOLDOWN_MS', 5000),
];
