<?php

/**
 * Theme Initializer Test Class.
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

use VuFind\Cookie\CookieManager;
use VuFindTest\Container\MockContainer;
use VuFindTheme\Initializer;
use VuFindTheme\Mobile;
use VuFindTheme\ThemeInfo;

/**
 * Theme Initializer Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Stefan Weil <sw@weilnetz.de>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class InitializerTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Reset the static flag which prevents repeated initialization.
     *
     * @return void
     */
    protected function resetInitializer(): void
    {
        (new \ReflectionProperty(Initializer::class, 'themeInitialized'))->setValue(null, false);
    }

    /**
     * Standard setup method.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->resetInitializer();
    }

    /**
     * Standard teardown method.
     *
     * @return void
     */
    protected function tearDown(): void
    {
        $this->resetInitializer();
    }

    /**
     * Get an initializer which only records the setup steps.
     *
     * @param ThemeInfo $themeInfo Theme tools object
     *
     * @return Initializer
     */
    protected function getInitializer(ThemeInfo $themeInfo): Initializer
    {
        $container = new MockContainer($this);
        $container->set(CookieManager::class, $this->createStub(CookieManager::class));
        $container->set(ThemeInfo::class, $themeInfo);
        $container->set(Mobile::class, $this->createStub(Mobile::class));
        return new class (['theme' => 'foo'], $container) extends Initializer {
            /**
             * Recorded setup steps.
             *
             * @var array
             */
            public array $steps = [];

            /**
             * Record theme setup.
             *
             * @param array $themes Theme configuration information.
             *
             * @return void
             */
            protected function setUpThemes($themes)
            {
                $this->steps[] = 'themes';
            }

            /**
             * Record color scheme setup.
             *
             * @param string $currentTheme Theme name
             *
             * @return void
             */
            protected function setUpColorSchemes(string $currentTheme): void
            {
                $this->steps[] = "color scheme for $currentTheme";
            }
        };
    }

    /**
     * Test that the color scheme is set up for the configured theme.
     *
     * @return void
     */
    public function testColorSchemeSetup(): void
    {
        $themeInfo = $this->createStub(ThemeInfo::class);
        $themeInfo->method('getThemeInfo')->willReturn([]);
        $themeInfo->method('getTheme')->willReturn('foo');
        $initializer = $this->getInitializer($themeInfo);
        $initializer->init();
        $this->assertSame(['themes', 'color scheme for foo'], $initializer->steps);
    }

    /**
     * Test that an illegal theme causes an exception, but only after the color scheme
     * has been set up for the safe theme, since the error page needs it.
     *
     * @return void
     */
    public function testColorSchemeSetupWithIllegalTheme(): void
    {
        $themeInfo = $this->createStub(ThemeInfo::class);
        $themeInfo->method('setTheme')->willThrowException(new \Exception('Cannot load theme: foo'));
        $themeInfo->method('getThemeInfo')->willReturn([]);
        $themeInfo->method('getTheme')->willReturn('safe');
        $initializer = $this->getInitializer($themeInfo);
        $message = null;
        try {
            $initializer->init();
        } catch (\Exception $e) {
            $message = $e->getMessage();
        }
        $this->assertSame('Cannot load theme: foo', $message);
        $this->assertSame(['themes', 'color scheme for safe'], $initializer->steps);
    }
}
