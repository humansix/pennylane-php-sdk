<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = (new Finder())
    ->in([__DIR__.'/src', __DIR__.'/tests/Unit'])
    ->append([__FILE__]);

return (new Config())
    ->setRules([
        '@Symfony' => true,
        // An inline @var tells PHPStan the shape of a decoded answer.
        'phpdoc_to_comment' => ['ignored_tags' => ['var']],
    ])
    ->setFinder($finder)
;
