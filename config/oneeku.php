<?php

return [
    'user_agent' => 'anime-catalog/1.0',

    // Password for accounts made by db:seed; a random one is printed when empty.
    'seed_password' => env('SEED_PASSWORD'),

    'anilist_url' => 'https://graphql.anilist.co',
    'id_mapping_url' => 'https://arm.haglund.dev/api/v2/ids',
    'imdb_ratings_url' => 'https://datasets.imdbws.com/title.ratings.tsv.gz',

    'youtube' => [
        // Optional: without a key only the first 15 videos of a playlist are readable (RSS).
        'key' => env('YOUTUBE_API_KEY'),

        // Licensed distributors that episodes may be imported from automatically.
        'channels' => [
            'UCGbshtvS9t-8CW11W7TooQg', // Muse Asia
            'UCxxnxya_32jcKj4yN1_kD7A', // Muse Indonesia
            'UC0wNSTMWIL3qaorLx0jie6A', // Ani-One Asia
        ],
    ],
];
