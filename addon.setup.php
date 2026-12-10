<?php

declare(strict_types=1);

require_once __DIR__ . '/src/php/Bootstrap/Autoload.php';
return [
    'author' => 'Kladero GmbH',
    'author_url' => 'https://kladero.com',
    'name' => 'vera[tag]',
    'description' => 'Language-aware AI content disclosures, synchronized with the vera[tag] platform.',
    'version' => '1.0.0',
    'namespace' => 'VeraTag\\ExpressionEngine',
    'settings_exist' => true,
    'commands' => ['veratag:tick' => \VeraTag\ExpressionEngine\Commands\Tick::class],
    'requirements' => ['php' => '8.3', 'ee' => '7.5.28'],
];
