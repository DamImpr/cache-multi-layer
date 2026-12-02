<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Attribute\ExplicitAttributeNamedArgsRector;
use Rector\CodingStyle\Rector\ClassLike\NewlineBetweenClassLikeStmtsRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessParamTagRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessReturnTagRector;
use Rector\DeadCode\Rector\Foreach_\RemoveUnusedForeachKeyRector;
use Rector\PHPUnit\CodeQuality\Rector\Class_\PreferPHPUnitThisCallRector;
use Rector\PHPUnit\CodeQuality\Rector\ClassMethod\NoSetupWithParentCallOverrideRector;

return RectorConfig::configure()
                ->withPaths([
                    __DIR__ . '/src',
                    __DIR__ . '/tests',
                ])
                ->withRootFiles()
                ->withParallel()
                ->withSkip([
                    RemoveUnusedForeachKeyRector::class,
                    // i tag @param/@return restano come documentazione delle API pubbliche
                    RemoveUselessParamTagRector::class,
                    RemoveUselessReturnTagRector::class,
                    NewlineBetweenClassLikeStmtsRector::class,
                    // gli assert di PHPUnit sono statici: php-cs-fixer impone self::assert*() (php_unit_test_case_static_method_calls)
                    PreferPHPUnitThisCallRector::class,
                    // rimuoverebbe #[\Override] da setUp(): PHPStan (checkMissingOverrideMethodAttribute) lo richiede
                    NoSetupWithParentCallOverrideRector::class,
                    // gli attributi di PHPUnit sono @no-named-arguments: PHPStan rifiuta gli argomenti nominati
                    ExplicitAttributeNamedArgsRector::class => [__DIR__ . '/tests'],
                ])
                ->withCache(__DIR__ . '/.rector.cache')
                // nessun argomento: il target è la versione minima dichiarata in composer.json (8.3)
                ->withPhpSets()
                ->withPreparedSets(
                    deadCode: true,
                    codeQuality: true,
                    codingStyle: true,
                    typeDeclarations: true,
                    typeDeclarationDocblocks: true,
                    privatization: true,
                    // naming disattivato: in una libreria rinominare i parametri pubblici rompe i named arguments
                    namedArgs: true,
                    rectorPreset: true,
                    phpunitCodeQuality: true,
                    phpunitNarrowAsserts: true,
                    phpunitMockToStub: true,
                )
                ->withImportNames(importShortClasses: false, removeUnusedImports: true)
                ->withAttributesSets(phpunit: true)
                ->withComposerBased(phpunit: true)
                ->withPHPStanConfigs([__DIR__ . '/phpstan.neon'])
;
