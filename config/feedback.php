<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Email de fallback si aucun admin en base
    |--------------------------------------------------------------------------
    |
    | Si aucun utilisateur avec rôle admin n'existe, le mail est envoyé à cette
    | adresse (ex. config('mail.from.address')).
    |
    */
    'fallback_email' => env('FEEDBACK_FALLBACK_EMAIL', null),

    /*
    |--------------------------------------------------------------------------
    | Throttle (requêtes par minute)
    |--------------------------------------------------------------------------
    |
    | Limite le nombre de retours par IP pour éviter le spam.
    |
    */
    'throttle_per_minute' => (int) env('FEEDBACK_THROTTLE_PER_MINUTE', 6),

    /*
    |--------------------------------------------------------------------------
    | Pièces jointes
    |--------------------------------------------------------------------------
    |
    | Taille max en kilo-octets. PHP local peut encore plafonner plus bas
    | (upload_max_filesize). Les exécutables sont acceptés avec alerte ;
    | les scripts web / Python / PHP / JS sont refusés.
    |
    */
    'attachment_max_kb' => (int) env('FEEDBACK_ATTACHMENT_MAX_KB', 10240),

    'attachment_disk' => 'local',

    'attachment_legacy_disk' => 'public',

    'attachment_preview_extensions' => [
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'mp4', 'webm', 'ogv',
        'pdf',
    ],

    /*
    | Aperçu inline seulement si le MIME sniffé (finfo) correspond au kind
    | déduit de l’extension. Un HTML nommé .pdf ou un SVG nommé .png
    | se télécharge en octet-stream, jamais dans un iframe.
    */
    'attachment_inline_mimes' => [
        'image' => ['image/jpeg', 'image/pjpeg', 'image/png', 'image/gif', 'image/webp'],
        'video' => ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime'],
        'pdf' => ['application/pdf'],
    ],

    'attachment_allowed_extensions' => [
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'mp4', 'webm', 'ogv', 'mov',
        'pdf',
        'txt', 'md', 'csv', 'log',
        'odt', 'ods', 'odp', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'zip', '7z',
        'exe', 'msi', 'bat', 'cmd', 'com', 'scr', 'ps1', 'vbs',
        'sh', 'bash', 'zsh', 'command', 'app', 'dmg', 'pkg', 'run', 'bin',
    ],

    'attachment_archive_extensions' => [
        'zip', '7z',
    ],

    'attachment_executable_extensions' => [
        'exe', 'msi', 'bat', 'cmd', 'com', 'scr', 'ps1', 'vbs',
        'sh', 'bash', 'zsh', 'command', 'app', 'dmg', 'pkg', 'run', 'bin',
    ],

    'attachment_blocked_extensions' => [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht',
        'js', 'mjs', 'cjs', 'jsx', 'ts', 'tsx', 'vue',
        'py', 'pyc', 'pyo', 'pyw', 'pyi',
        'html', 'htm', 'xhtml', 'shtml', 'css', 'scss', 'sass', 'less',
        'asp', 'aspx', 'jsp', 'cgi', 'pl', 'rb', 'rhtml',
        'wasm', 'jar', 'war', 'ear',
        'sql', 'htaccess', 'svg', 'xml', 'shtml',
        'swf', 'hta', 'wsf', 'wsh',
    ],
];
