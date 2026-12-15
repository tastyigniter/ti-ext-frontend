<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnNeverTypeRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictNewArrayRector;
use RectorLaravel\Rector\ClassMethod\MigrateToSimplifiedAttributeRector;

return RectorConfig::configure()
    ->withPhpSets(php83: true)
    ->withPaths([
        __DIR__.'/database',
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withImportNames()
    ->withComposerBased(laravel: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
    )
    ->withSkip([
        MigrateToSimplifiedAttributeRector::class,
        ReturnTypeFromStrictNewArrayRector::class,
        ReturnNeverTypeRector::class,
    ]);
