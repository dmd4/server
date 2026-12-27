<?php

/**
 * SPDX-FileCopyrightText: 2022 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Theming\Service;

use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Util;

class ThemeInjectionService {

	public function __construct(
		private IURLGenerator $urlGenerator,
		private ThemesService $themesService,
		private ThemeStylesheetService $themeStylesheetService,
		private IUserSession $userSession,
	) {
	}

	/**
	 * Inject the theme stylesheet and the theme meta headers into the rendered page
	 */
	public function injectHeaders(): void {
		Util::addHeader('link', [
			'rel' => 'stylesheet',
			'href' => $this->urlGenerator->linkToRoute('theming.Theming.getCombinedStylesheet', [
				'v' => $this->getStylesheetVersion(),
			]),
			'class' => 'theme',
		]);

		$this->addThemeMetaHeaders();
	}

	/**
	 * Get the hash of the stylesheet that the browser will receive for its session
	 *
	 * The stylesheet is requested with the session of the browser, also by pages
	 * that are rendered in incognito mode, like public shares.
	 */
	private function getStylesheetVersion(): string {
		$incognitoMode = $this->userSession->isIncognitoMode();
		$this->userSession->setIncognitoMode(false);
		try {
			return $this->themeStylesheetService->getCombinedCssHash();
		} finally {
			$this->userSession->setIncognitoMode($incognitoMode);
		}
	}

	/**
	 * Inject meta headers into rendered page
	 */
	private function addThemeMetaHeaders(): void {
		$metaHeaders = [];

		// Meta headers
		foreach ($this->themesService->getThemes() as $theme) {
			if (!empty($theme->getMeta())) {
				foreach ($theme->getMeta() as $meta) {
					if (!isset($meta['name']) || !isset($meta['content'])) {
						continue;
					}

					if (!isset($metaHeaders[$meta['name']])) {
						$metaHeaders[$meta['name']] = [];
					}
					$metaHeaders[$meta['name']][] = $meta['content'];
				}
			}
		}

		foreach ($metaHeaders as $name => $content) {
			Util::addHeader('meta', [
				'name' => $name,
				'content' => join(' ', array_unique($content)),
			]);
		}
	}
}
