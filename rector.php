<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use RectorLaravel\Rector\Class_\LivewireComponentComputedMethodToComputedAttributeRector;

try {
    return RectorConfig::configure()
        ->withPaths([
            __DIR__ . '/app',
            __DIR__ . '/database',
            __DIR__ . '/lang',
            __DIR__ . '/resources',
            __DIR__ . '/routes',
            __DIR__ . '/tests',
        ])
        // uncomment to reach your current PHP version
        ->withPhpSets(php85: true)
        ->withSets([
            //RectorConfig::configure()->withComposerBased(laravel: true),
            \RectorLaravel\Set\LaravelSetList::LARAVEL_CODE_QUALITY,
            \RectorLaravel\Set\LaravelSetList::LARAVEL_ARRAYACCESS_TO_METHOD_CALL,
            \RectorLaravel\Set\LaravelSetList::LARAVEL_FACTORIES,
            \RectorLaravel\Set\LaravelSetList::LARAVEL_FACADE_ALIASES_TO_FULL_NAMES,
            \RectorLaravel\Set\LaravelSetList::LARAVEL_LEGACY_FACTORIES_TO_CLASSES,
            \RectorLaravel\Set\LaravelSetList::LARAVEL_TYPE_DECLARATIONS,
            \RectorLaravel\Set\LaravelSetList::LARAVEL_TESTING,
            \RectorLaravel\Set\LaravelSetList::LARAVEL_ELOQUENT_MAGIC_METHOD_TO_QUERY_BUILDER,
        ])
        ->withRules([
            LivewireComponentComputedMethodToComputedAttributeRector::class,
        ]);
} catch (\Rector\Exception\Configuration\InvalidConfigurationException $e) {
    //
}
