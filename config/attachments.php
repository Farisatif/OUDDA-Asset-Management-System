<?php

return [
    /*
    | The SRS leaves the attachment storage provider open.
    | Set ASSET_ATTACHMENTS_DISK to a configured private filesystem disk.
    | Do not use a publicly readable disk for documents containing asset data.
    */
    'disk' => env('ASSET_ATTACHMENTS_DISK'),

    'max_kilobytes' => (int) env('ASSET_ATTACHMENTS_MAX_KB', 10240),

    'allowed_mimes' => [
        'pdf',
        'jpg',
        'jpeg',
        'png',
        'webp',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'txt',
    ],
];
