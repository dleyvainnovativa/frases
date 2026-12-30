<?php

return [
    // Daily copies kept on the server. Older ones are deleted after a new one succeeds.
    'keep' => (int) env('BACKUP_KEEP', 7),
];
