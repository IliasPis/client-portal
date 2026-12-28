<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Languages
    |--------------------------------------------------------------------------
    |
    | Every language needs a folder in lang/ for the texts of the server and
    | a file in resources/js/lang/ for the texts of the interface.
    |
    */

    'locales' => ['en', 'el'],

    /*
    |--------------------------------------------------------------------------
    | Renewal notices
    |--------------------------------------------------------------------------
    |
    | How many days before a service expires the team is reminded of it. The
    | command renewals:check sends each notice once, also after a missed run.
    |
    */

    'renewal_notice_days' => [30, 14, 7, 1],

    /*
    |--------------------------------------------------------------------------
    | Uploads
    |--------------------------------------------------------------------------
    |
    | Limits for the attachments of a message and for documents and invoices.
    | Sizes are in kilobytes. Raise upload_max_filesize and post_max_size of
    | PHP together with them.
    |
    */

    'uploads' => [
        'attachments_per_message' => 5,
        'attachment_size' => 10240,
        'attachment_types' => [
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'heif', 'pdf', 'doc', 'docx', 'xls', 'xlsx',
            'csv', 'txt', 'zip', 'mp4', 'mov',
        ],
        'document_size' => 20480,
        'document_types' => [
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip',
        ],
    ],

];
