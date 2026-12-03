<?php

return [

    'tesseract' => [
        'path' => env(
            'TESSERACT_PATH',
            'tesseract'
        ),

        'language' => env(
            'TESSERACT_LANGUAGE',
            'eng'
        ),
    ],

];