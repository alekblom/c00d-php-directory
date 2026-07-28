<?php
// SPDX-License-Identifier: MIT
// Let admins choose which fields appear on the public submission form.

declare(strict_types=1);

return function (string $driver): array {
    return [
        'ALTER TABLE fields ADD COLUMN public_submit INTEGER NOT NULL DEFAULT 0',
    ];
};
