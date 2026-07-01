<?php

declare(strict_types=1);

return [
    'expiration' => (int) env('SANCTUM_TOKEN_EXPIRATION', 480),
];
