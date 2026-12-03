<?php

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

// CS_FIXER_ROOT lets CI format a checkout living in another directory (e.g. a fork PR)
$root = getenv('CS_FIXER_ROOT') ?: __DIR__;
$finder = (new Finder())
        ->in($root . "/src")
        ->in($root . "/tests")
        ->exclude('var')
        ->exclude('vendor')
;
return (new Config())
                ->setRules([
                    '@Symfony' => true,
                    'array_syntax' => ['syntax' => 'short'],
                ])
                ->setRiskyAllowed(false)
                ->setFinder($finder)
;
