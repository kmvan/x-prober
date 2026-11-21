<?php

declare(strict_types=1);

/**
 * PHP 5.4 老项目专用 php-cs-fixer 配置（优化版）
 *
 * 设计原则
 * 1. 只以 @PSR2 为基底：@PSR2 只含排版类规则，不会改写语法，PHP 5.4 安全；
 * 2. @Symfony / @PhpCsFixer 必须关：里面塞满 ??、void、类型声明、str_contains 等 7.0+/8.0+ 改造；
 * 3. 其余规则逐条白名单，且**显式写全**空格类规则 —— 不同 fixer 版本的 @PSR2 内容有差异
 *    （例如 spaces_inside_parentheses 在 3.9x 才成为 @PSR2 的正式成员），
 *    显式声明可以保证「换 fixer 版本后空格风格不漂移」。
 */

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__ . '/src')
    ->name('*.php')          // 只处理 PHP 文件
    ->ignoreDotFiles(true)   // 跳过 . 开头目录（.git / .idea / .tmp）
    ->ignoreVCS(true)        // 跳过 .git / .svn
    ->exclude('vendor')
    ->exclude('compiler')
    ->exclude('dist')
    ->exclude('.tmp')
    ->exclude('dev')
    ->exclude('node_modules');

return (new PhpCsFixer\Config())
    ->setUnsupportedPhpVersionAllowed(true)
    ->setParallelConfig(PhpCsFixer\Runner\Parallel\ParallelConfigFactory::detect())
    ->setIndent('    ')
    ->setRiskyAllowed(true)
    ->setLineEnding("\n")
    ->setUsingCache(true)     // 开缓存：老项目文件多，重复跑能快一个数量级
    ->setRules([
        // ==================== 规则集基底 ====================
        '@PSR2' => true,        // 排版底线，不改语法，PHP 5.4 安全
        // ⚠️ 不要用 '@Symfony' => false / '@PhpCsFixer' => false 来表达"不启用这两个集合"。
        // php-cs-fixer 解析规则集时，set 值为 false 会把**该集合里的每一条规则**置为 false，
        // 而 @Symfony → @PER-CS3x0 → @PER-CS2x0 → @PER-CS1x0 → @PSR12 → @PSR2 是继承链，
        // 于是 @PSR2 的 10 条规则被一起关掉：
        //   braces_position / control_structure_braces / control_structure_continuation_position
        //   / modifier_keywords / no_break_comment / no_multiple_statements_per_line
        //   / no_space_around_double_colon / single_class_element_per_statement
        //   / spaces_inside_parentheses / statement_indentation
        // 其中就包括 spaces_inside_parentheses —— 也就是"if ( $a )"里的括号内空格不会被清理。
        // 正确做法：**直接不写这两行**（不写＝不启用）；真要禁用某条规则就单独写 'rule_name' => false。

        // ==================== 空格与操作符（本次重点）====================
        'spaces_inside_parentheses' => true,           // if ($a) / foo($a)：括号内不留空格
        'single_space_around_construct' => true,       // if(  → if (
        'no_spaces_after_function_name' => true,       // foo () → foo()
        'unary_operator_spaces' => true,               // ! $a → !$a
        'binary_operator_spaces' => true,              // $a+$b → $a + $b（@PSR2 不含，必须显式开）
        'space_after_semicolon' => true,               // for ($i = 0; $i < 10; ++$i)
        'cast_spaces' => true,                         // (int)$a → (int) $a
        'trim_array_spaces' => true,                   // [ 1, 2 ] → [1, 2]
        'whitespace_after_comma_in_array' => true,     // [1,2] → [1, 2]
        'no_whitespace_before_comma_in_array' => true, // [1 ,2] → [1,2]
        'no_singleline_whitespace_before_semicolons' => true,
        'object_operator_without_whitespace' => true,  // $o-> p → $o->p
        'concat_space' => ['spacing' => 'one'],        // 'a' . 'b' → 'a'.'b'
        'ternary_operator_spaces' => false,             // $a?$b:$c → $a ? $b : $c
        // 想用 "! $a" 风格（! 后留空格）时，把上面 unary_operator_spaces 改成
        // ['only_dec_inc' => true] 并额外开 'not_operator_with_successor_space' => true；
        // 两条同时开时后者优先级 -10，最终形态是 "! $a"。
        // @PSR2 自带的 no_space_around_double_colon 已保证 Foo :: bar → Foo::bar，无需重复声明。

        // ==================== 基础语法与结构（适配 PHP 5.4）====================
        'array_indentation' => true,
        'array_syntax' => ['syntax' => 'short'],       // [] 需要 PHP 5.4+
        'list_syntax' => ['syntax' => 'long'],          // [] 解构是 7.1+，5.4 必须用 list()
        'blank_line_after_namespace' => true,
        'blank_line_after_opening_tag' => true,
        'class_attributes_separation' => [
            'elements' => ['const' => 'one', 'method' => 'one', 'property' => 'one'],
        ],
        'class_definition' => [
            'multi_line_extends_each_single_line' => true, // 多个 parent 各占一行
            'single_item_single_line' => true,             // 只继承一个类时 extends 同行
        ],
        'elseif' => true,
        'encoding' => true,
        'full_opening_tag' => true,
        'function_declaration' => true,
        'indentation_type' => true,
        'line_ending' => true,
        'lowercase_keywords' => true,
        'method_argument_space' => ['on_multiline' => 'ensure_fully_multiline'],
        'no_closing_tag' => true,
        'no_trailing_whitespace' => true,
        'no_trailing_whitespace_in_comment' => true,
        'single_blank_line_at_eof' => true,
        'single_import_per_statement' => true,
        'single_line_after_imports' => true,
        'switch_case_semicolon_to_colon' => true,
        'switch_case_space' => true,
        // @PSR2 自带 modifier_keywords => ['elements' => ['method', 'property']]（不含 const，本身 5.4 安全）。
        // 这里关掉 = 不强制补 public；想统一补全可见性可改成
        // 'modifier_keywords' => ['elements' => ['method', 'property']]（仍不会引入 7.1 的 const 可见性）。
        'modifier_keywords' => false,

        // ==================== 字符串与类型 ====================
        'declare_equal_normalize' => true,
        'lowercase_cast' => true,
        'native_function_casing' => true,
        'new_with_parentheses' => true,          // new Foo → new Foo()，5.4 合法
        'standardize_not_equals' => true,
        'magic_constant_casing' => true,
        'magic_method_casing' => true,
        'constant_case' => ['case' => 'lower'],
        'single_quote' => true,

        // ==================== 清理与无用代码 ====================
        'no_empty_comment' => true,
        'no_empty_statement' => true,
        'no_extra_blank_lines' => true,
        'no_leading_import_slash' => true,
        'no_leading_namespace_whitespace' => true,
        'no_unused_imports' => true,
        'no_useless_else' => true,
        'no_useless_return' => true,
        'no_whitespace_in_blank_line' => true,

        // ==================== 显式禁用会破坏 PHP 5.4 的现代规则 ====================
        'declare_strict_types' => false,                        // PHP 7.0+
        'void_return' => false,                                 // PHP 7.1+
        'ternary_to_null_coalescing' => false,                  // 禁止转换为 ?? (PHP 7.0+)
        'nullable_type_declaration_for_default_null_value' => false, // 可空类型 (PHP 7.1+)
        // 注：原注释「可能会引入 5.4 不支持的函数调用」不准确 —— modernize_types_casting 是把
        // intval()/floatval()/strval()/boolval() 换成 (int)/(float)/(string)/(bool) 强转，
        // 这些强转 5.4 全都支持（内部函数也无法被覆盖）。想开可以改成 true。
        'modernize_types_casting' => false,

        // ==================== 可选增强（均 PHP 5.4 安全，按需开启）====================
        // 'trailing_comma_in_multiline' => true,   // 多行数组补尾逗号；默认只处理 arrays，list() 会被跳过
        // 'no_alias_language_construct_call' => true, // sizeof() → count()
        // 'phpdoc_to_comment' => true,             // 无意义的 docblock 降级为普通注释
        // 'phpdoc_indent' => true,                 // docblock 缩进对齐
        // 'phpdoc_scalar' => true,                 // @param mixed → @param int|string
        // 'ordered_class_elements' => true,        // 类成员按固定顺序排列
    ])
    ->setFinder($finder);
