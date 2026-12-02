<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

$finder = (new Finder())
    ->in([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->append([__FILE__, __DIR__ . '/rector.php'])
;

return (new Config())
                ->setFinder($finder)
                ->setRiskyAllowed(true)
                ->setParallelConfig(ParallelConfigFactory::detect())
                ->setCacheFile(__DIR__ . '/.php-cs-fixer.cache')
                ->setRules([
                    '@Symfony' => true,
                    '@Symfony:risky' => true,
                    // target = versione minima supportata (composer.json: php >=8.3)
                    '@PHP8x3Migration' => true,
                    '@PHP8x3Migration:risky' => true,
                    '@PHPUnit10x0Migration:risky' => true,
                    'array_syntax' => ['syntax' => 'short'],
                    'list_syntax' => ['syntax' => 'short'],
                    'modernize_types_casting' => true,
                    'is_null' => true,
                    'no_alias_functions' => true,
                    // Strict typing
                    'declare_strict_types' => true,
                    'strict_param' => true,
                    'strict_comparison' => true,
                    // Design
                    'final_class' => true,
                    'final_internal_class' => true,
                    'self_static_accessor' => true,
                    'static_lambda' => true,
                    'use_arrow_functions' => true,
                    'void_return' => true,
                    'date_time_immutable' => true,
                    // Disattivata: le lunghezze del protocollo sono in byte, mb_* le trasformerebbe in caratteri.
                    'mb_str_functions' => false,
                    // Pulizia
                    'no_unused_imports' => true,
                    'no_empty_comment' => true,
                    'no_empty_phpdoc' => true,
                    'no_useless_return' => true,
                    'no_useless_else' => true,
                    'no_empty_statement' => true,
                    'no_extra_blank_lines' => ['tokens' => ['extra', 'use', 'return']],
                    'no_superfluous_phpdoc_tags' => ['allow_mixed' => true, 'remove_inheritdoc' => true],
                    // Modernizzazione safe
                    'standardize_not_equals' => true,
                    'single_quote' => true,
                    'short_scalar_cast' => true,
                    'magic_constant_casing' => true,
                    'native_function_casing' => true,
                    'native_function_invocation' => ['include' => ['@compiler_optimized'], 'scope' => 'namespaced', 'strict' => true],
                    'native_constant_invocation' => ['scope' => 'namespaced', 'strict' => true],
                    // import_functions/import_constants disattivati: entrerebbero in conflitto con native_*_invocation
                    'global_namespace_import' => ['import_classes' => true, 'import_constants' => false, 'import_functions' => false],
                    'ordered_imports' => ['imports_order' => ['class', 'function', 'const'], 'sort_algorithm' => 'alpha'],
                    'ordered_class_elements' => true,
                    'phpdoc_order' => true,
                    'phpdoc_line_span' => ['const' => 'single', 'property' => 'single', 'method' => 'multi'],
                    'concat_space' => ['spacing' => 'one'],
                    'cast_spaces' => ['space' => 'single'],
                    'object_operator_without_whitespace' => true,
                    'ternary_operator_spaces' => true,
                    'trailing_comma_in_multiline' => ['elements' => ['arguments', 'arrays', 'match', 'parameters']],
                    // PHPUnit
                    'php_unit_strict' => true,
                    'php_unit_test_case_static_method_calls' => ['call_type' => 'self'],
                ])
;
