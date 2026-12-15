<?php

declare(strict_types=1);

// The SIMgroep style of simgroep/coding-standards 2.1, unchanged, so a project that moves over gets no new diffs.
$config = new PhpCsFixer\Config();

return $config
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR2'                  => true,
        'array_syntax'           => ['syntax' => 'short'],
        'binary_operator_spaces' => [
            'operators' => [
                '=>' => 'align_single_space_minimal',
                '='  => 'align_single_space_minimal',
            ],
        ],
        'blank_line_after_opening_tag'      => true,
        'blank_line_before_statement'       => ['statements' => ['return']],
        'blank_lines_before_namespace'      => true,
        'class_attributes_separation'       => ['elements' => ['method' => 'one']],
        'concat_space'                      => ['spacing' => 'one'],
        'declare_strict_types'              => true,
        'new_with_parentheses'              => true,
        'no_extra_blank_lines'              => ['tokens' => ['extra', 'use']],
        'no_trailing_comma_in_singleline'   => true,
        'no_unused_imports'                 => true,
        'no_whitespace_in_blank_line'       => true,
        'not_operator_with_successor_space' => true,
        'ordered_imports'                   => true,
        'phpdoc_align'                      => true,
        'phpdoc_order'                      => true,
        'phpdoc_separation'                 => true,
        'single_quote'                      => true,
        'standardize_not_equals'            => true,
        'trailing_comma_in_multiline'       => ['elements' => ['arrays']],
    ]);
