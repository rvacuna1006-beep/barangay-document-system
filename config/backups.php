<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Backup Directory
    |--------------------------------------------------------------------------
    |
    | Where encrypted nightly archives are written. Keep this on the server's
    | disk and copy it off-site; it is deliberately outside the public folder.
    |
    */

    'path' => env('BACKUP_PATH', storage_path('app/backups')),

    /*
    |--------------------------------------------------------------------------
    | Encryption Passphrase
    |--------------------------------------------------------------------------
    |
    | Archives are encrypted with AES-256-GCM using this passphrase. It must be
    | at least 16 characters and stored outside the server (password manager or
    | sealed envelope). Without it, a backup cannot be restored. This is a
    | separate secret from APP_KEY.
    |
    */

    'passphrase' => env('BACKUP_PASSPHRASE'),

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | How many nightly archives to keep locally before the oldest are pruned.
    | Off-site copies are retained separately by your storage provider.
    |
    */

    'keep' => (int) env('BACKUP_KEEP', 30),

];
