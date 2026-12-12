<?php

return [
    'slug' => 'rota',
    'name' => 'Rota',
    'kind' => 'module',
    'version' => '0.1.0',
    'description' => 'Rotas, shifts, availability and shift swap requests.',
    'default_enabled' => true,
    'depends_on' => ['operations'],
    'cloudron_addons' => ['mysql'],
    'settings' => [],
];
