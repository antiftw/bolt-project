<?php

declare(strict_types=1);

use PhpCsFixer\Fixer\Import\NoUnusedImportsFixer;
use PhpCsFixer\FixerFactory;
use PhpCsFixer\RuleSet\RuleSet;
use Symplify\EasyCodingStandard\Config\ECSConfig;
use Symplify\EasyCodingStandard\ValueObject\Set\SetList;


return function (ECSConfig $ecsConfig): void {
    $ecsConfig->paths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ]);

    // Configure Symfony and Symfony Risky SetList from PHP-CS-Fixer, since they are not shipped anymore with Easy Coding Standard.
    $fixerFactory = new FixerFactory();
    $fixerFactory->registerBuiltInFixers();
    $fixerFactory->useRuleSet($ruleSet = new RuleSet([
        '@Symfony' => true,
        // You can also enable the risky ruleset if you want.
        //'@Symfony:risky' => true,
    ]));

    foreach ($fixerFactory->getFixers() as $fixer) {
        if (null !== $fixerConfiguration = $ruleSet->getRuleConfiguration($fixer->getName())) {
            $ecsConfig->ruleWithConfiguration($fixer::class, $fixerConfiguration);
        } else {
            $ecsConfig->rule($fixer::class);
        }
    }
};
