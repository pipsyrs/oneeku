<?php

// Only what differs from the package defaults.
return [
    'component_locations' => [resource_path('views/livewire')],
    'component_layout' => 'components.dash',
    'make_command' => ['type' => 'class', 'emoji' => false],

    // Lets the site keep a Content-Security-Policy without 'unsafe-eval'.
    'csp_safe' => true,
];
