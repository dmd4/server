<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Theming\Tests\Service;

use OCA\Theming\Service\ThemeInjectionService;
use OCA\Theming\Service\ThemesService;
use OCA\Theming\Service\ThemeStylesheetService;
use OCP\IURLGenerator;
use OCP\IUserSession;
use PHPUnit\Framework\Attributes\DataProvider;
use Test\TestCase;

class ThemeInjectionServiceTest extends TestCase {
	private bool $incognitoMode = false;
	private array $headers = [];

	#[\Override]
	protected function setUp(): void {
		parent::setUp();
		$this->headers = \OC_Util::$headers;
	}

	#[\Override]
	protected function tearDown(): void {
		\OC_Util::$headers = $this->headers;
		parent::tearDown();
	}

	public static function dataIncognitoMode(): array {
		return [
			'regular page' => [false],
			'page in incognito mode' => [true],
		];
	}

	#[DataProvider('dataIncognitoMode')]
	public function testStylesheetVersionIsTheOneOfTheSession(bool $incognitoMode): void {
		$this->incognitoMode = $incognitoMode;

		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('isIncognitoMode')->willReturnCallback(fn (): bool => $this->incognitoMode);
		$userSession->method('setIncognitoMode')->willReturnCallback(function (bool $mode): void {
			$this->incognitoMode = $mode;
		});

		$themeStylesheetService = $this->createMock(ThemeStylesheetService::class);
		$themeStylesheetService->method('getCombinedCssHash')
			->willReturnCallback(fn (): string => $this->incognitoMode ? 'guest' : 'session');

		$themesService = $this->createMock(ThemesService::class);
		$themesService->method('getThemes')->willReturn([]);

		$urlGenerator = $this->createMock(IURLGenerator::class);
		$urlGenerator->expects($this->once())
			->method('linkToRoute')
			->with('theming.Theming.getCombinedStylesheet', ['v' => 'session'])
			->willReturn('/apps/theming/themes.css?v=session');

		$service = new ThemeInjectionService($urlGenerator, $themesService, $themeStylesheetService, $userSession);
		$service->injectHeaders();

		$this->assertSame($incognitoMode, $this->incognitoMode);
	}
}
