<?php

/**
 * Layout Template Color Scheme Test Class.
 *
 * PHP version 8
 *
 * Copyright (C) Stefan Weil 2026.
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License version 2,
 * as published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see
 * <https://www.gnu.org/licenses/>.
 *
 * @category VuFind
 * @package  Tests
 * @author   Stefan Weil <sw@weilnetz.de>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

namespace VuFindTest;

use function ob_get_contents;

/**
 * Layout Template Color Scheme Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Stefan Weil <sw@weilnetz.de>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class LayoutColorSchemeTest extends \PHPUnit\Framework\TestCase
{
    use \VuFindTest\Feature\ViewTrait;

    /**
     * Data provider for testColorMode.
     *
     * @return \Iterator
     */
    public static function colorModeProvider(): \Iterator
    {
        yield 'normal follows the system' => [['selectedColorScheme' => 'normal'], 'auto', null];
        yield 'dark' => [['selectedColorScheme' => 'dark'], 'dark', 'dark'];
        yield 'light' => [['selectedColorScheme' => 'light'], 'light', 'light'];
        yield 'no color scheme set up' => [[], 'light', 'light'];
    }

    /**
     * Test the color mode attribute and meta tag of the layout template.
     *
     * @param array   $globals      Global view data
     * @param string  $expectedMode Expected value of the data-bs-theme attribute
     * @param ?string $expectedMeta Expected content of the color-scheme meta tag (null
     * if there must be no such tag)
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('colorModeProvider')]
    public function testColorMode(array $globals, string $expectedMode, ?string $expectedMeta): void
    {
        $globals += ['searchbox' => false, 'userLang' => 'en', 'rtl' => false];
        $output = '';
        // Only the start of the page matters here, so stop at the first helper after it
        // instead of providing everything that the rest of the template needs.
        $stop = new \Exception('stop');
        $renderer = $this->getPhpRenderer(
            [
                'doctype' => fn () => '<!DOCTYPE html>',
                'globals' => fn () => $globals,
                'headMeta' => function () use (&$output, $stop): void {
                    $output = (string)ob_get_contents();
                    throw $stop;
                },
                'layout' => fn () => new \Laminas\View\Model\ViewModel(),
                'setupThemeResources' => fn () => null,
            ]
        );
        try {
            $renderer->render('layout/layout.phtml');
            $this->fail('Rendering did not reach the headMeta helper.');
        } catch (\Exception $e) {
            $this->assertSame($stop, $e, $e->getMessage());
        }
        $this->assertMatchesRegularExpression('/<html\s+data-bs-theme="' . $expectedMode . '"/', $output);
        if (null === $expectedMeta) {
            $this->assertStringNotContainsString('name="color-scheme"', $output);
        } else {
            $this->assertStringContainsString(
                '<meta name="color-scheme" content="' . $expectedMeta . '">',
                $output
            );
        }
    }
}
