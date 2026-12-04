<?php

/* -------------- API Routes --------------*/
return [
	'routes' => [
		// Setup wizard: check status
		[
			'pattern' => 'projectwizard/setup/status',
			'method'  => 'GET',
			'action'  => function () {
				return [
					'needed'    => SetupWizard::isNeeded(),
					'defaults'  => SetupWizard::detect(),
					// the default languages to choose from: code => name
					'languages' => array_map(fn ($l) => $l[0], SetupWizard::LANGUAGES),
				];
			}
		],
		// Setup wizard: run all steps
		[
			'pattern' => 'projectwizard/setup/run',
			'method'  => 'POST',
			'action'  => function () {
				// never on a server: clears the project folder and runs npm
				if (!SetupWizard::isDevelopment()) {
					return ['success' => false, 'failedStep' => 'clean', 'error' => 'The setup only runs in local development.', 'results' => []];
				}
				set_time_limit(300);
				$defaults = SetupWizard::detect();
				$projectName = $defaults['projectName'];
				$valetHost = $defaults['valetHost'];
				// the default language chosen in the setup dialog
				$language = (string) kirby()->request()->get('language', 'de');
				$results = [];

				$steps = [
					'clean'          => fn() => SetupWizard::cleanSlate(),
					'directories'    => fn() => SetupWizard::createDirectories(),
					'files'          => fn() => SetupWizard::generateFiles($projectName, $valetHost),
					'language'       => fn() => SetupWizard::createLanguage($language),
					'projectbuilder' => fn() => SetupWizard::triggerProjectbuilder(),
					'npmBuild'       => fn() => SetupWizard::npmBuild(),
					'finalize'       => fn() => SetupWizard::finalize(),
				];

				foreach ($steps as $key => $fn) {
					try {
						$result = $fn();
						if (isset($result['success']) && $result['success'] === false) {
							return ['success' => false, 'failedStep' => $key, 'error' => $result['output'] ?? 'Unknown error', 'results' => $results];
						}
						$results[$key] = $result;
					} catch (Exception $e) {
						return ['success' => false, 'failedStep' => $key, 'error' => $e->getMessage(), 'results' => $results];
					}
				}

				return ['success' => true, 'results' => $results];
			}
		],
		// How often each block type is used: top-level blocks of all block (and
		// layout) fields of the site and every page incl. drafts, default language
		// only so translations do not count twice
		[
			'pattern' => 'projectwizard/blocks/usage',
			'action'  => function () {
				$kirby  = kirby();
				$lang   = $kirby->multilang() ? $kirby->defaultLanguage()->code() : null;
				$counts = array_fill_keys(array_keys(ProjectConfig::detectBlocks()), 0);

				$countBlocks = function (array $blocks) use (&$counts): void {
					foreach ($blocks as $block) {
						$type = is_array($block) ? ($block['type'] ?? null) : null;
						if ($type !== null && isset($counts[$type])) $counts[$type]++;
					}
				};

				foreach ([$kirby->site(), ...$kirby->site()->index(true)] as $model) {
					foreach ($model->content($lang)->toArray() as $value) {
						if (!is_string($value) || !str_contains($value, '"type"')) continue;
						$data = json_decode($value, true);
						if (!is_array($data)) continue;
						foreach ($data as $entry) {
							// layout field: rows → columns → blocks
							if (is_array($entry) && isset($entry['columns'])) {
								foreach ($entry['columns'] as $column) $countBlocks($column['blocks'] ?? []);
							}
						}
						$countBlocks($data);
					}
				}

				return $counts;
			}
		],
		// The start page's figures: how many pages the site has
		[
			'pattern' => 'projectwizard/stats',
			'action'  => function () {
				return ['pages' => kirby()->site()->index(true)->count()];
			}
		],
		// The pages that use a block: path of titles, how often, panel link
		[
			'pattern' => 'projectwizard/blocks/usage/(:any)',
			'action'  => function (string $blockType) {
				$kirby = kirby();
				$lang  = $kirby->multilang() ? $kirby->defaultLanguage()->code() : null;
				$pages = [];

				$countIn = function (array $blocks) use ($blockType): int {
					$n = 0;
					foreach ($blocks as $block) {
						if (is_array($block) && ($block['type'] ?? null) === $blockType) $n++;
					}
					return $n;
				};

				// the panel tab holding a field (e.g. "content"), none if not found
				$tabOf = function ($model, string $field): ?string {
					foreach ($model->blueprint()->tabs() as $tab) {
						// (Kirby 6: a tab object with its field names)
						if (is_object($tab)) {
							foreach ($tab->fieldNames() as $key) {
								if (strtolower($key) === $field) return $tab->name();
							}
							continue;
						}
						foreach ($tab['columns'] ?? [] as $column) {
							foreach ($column['sections'] ?? [] as $section) {
								foreach (array_keys($section['fields'] ?? []) as $key) {
									if (strtolower($key) === $field) return $tab['name'] ?? null;
								}
							}
						}
					}
					return null;
				};

				foreach ([$kirby->site(), ...$kirby->site()->index(true)] as $model) {
					$count = 0;
					$field = null;
					foreach ($model->content($lang)->toArray() as $key => $value) {
						if (!is_string($value) || !str_contains($value, '"type"')) continue;
						$data = json_decode($value, true);
						if (!is_array($data)) continue;
						$before = $count;
						foreach ($data as $entry) {
							// layout field: rows → columns → blocks
							if (is_array($entry) && isset($entry['columns'])) {
								foreach ($entry['columns'] as $column) $count += $countIn($column['blocks'] ?? []);
							}
						}
						$count += $countIn($data);
						// (the first field with the block: its tab is opened)
						if ($field === null && $count > $before) $field = strtolower($key);
					}
					if ($count === 0) continue;
					$tab = $field !== null ? $tabOf($model, $field) : null;

					// the page's path of titles (parents first), the site its title
					$titles = [];
					if ($model instanceof \Kirby\Cms\Page) {
						foreach ($model->parents()->flip() as $parent) $titles[] = $parent->title()->value();
					}
					$titles[] = $model->title()->value();
					$pages[] = [
						'title'  => implode(' › ', $titles),
						'count'  => $count,
						'link'   => $model->panel()->url(true) . ($tab ? '?tab=' . $tab : ''),
						// (draft, unlisted, listed; the site: none)
						'status' => $model instanceof \Kirby\Cms\Page ? $model->status() : null,
						// (for its blocks, loaded when its row opens)
						'id'     => $model instanceof \Kirby\Cms\Page ? $model->id() : 'site',
					];
				}

				return $pages;
			}
		],
		// The blocks of one type on one page (the usage tab, a row opened): as
		// the panel has them (files as objects), for their panel preview
		[
			'pattern' => 'projectwizard/blocks/usage/(:any)/page/(:all)',
			'action'  => function (string $blockType, string $id) {
				$kirby = kirby();
				$lang  = $kirby->multilang() ? $kirby->defaultLanguage()->code() : null;
				$model = $id === 'site' ? $kirby->site() : ($kirby->page($id) ?? $kirby->site()->index(true)->findBy('id', $id));
				if ($model === null) return [];

				$found = [];
				$collect = function (array $blocks) use (&$found, $blockType): void {
					foreach ($blocks as $block) {
						if (is_array($block) && ($block['type'] ?? null) === $blockType) {
							$found[] = [
								'id'       => $block['id'] ?? null,
								'content'  => $block['content'] ?? [],
								'isHidden' => !empty($block['isHidden']),
							];
						}
					}
				};

				$form = \Kirby\Form\Form::for($model, language: $lang);
				foreach ($form->fields() as $field) {
					if (!in_array($field->type(), ['blocks', 'layout', 'pwblocks'], true)) continue;
					$value = $field->toFormValue();
					if (!is_array($value)) continue;
					foreach ($value as $entry) {
						// layout field: rows → columns → blocks
						if (is_array($entry) && isset($entry['columns'])) {
							foreach ($entry['columns'] as $column) $collect($column['blocks'] ?? []);
						}
					}
					$collect($value);
				}

				return $found;
			}
		],
		// List all detected blocks with their defaults and current overrides
		[
			'pattern' => 'projectwizard/blocks',
			'action'  => function () {
				$detected  = ProjectConfig::detectBlocks();
				$activeBlocks = ProjectConfig::activeBlocks();

				$blocks = [];
				foreach ($detected as $blockType => $info) {
					$blockOverrides = ProjectConfig::loadBlockOverrides($blockType);
					$blocks[] = [
						'blockType'  => $blockType,
						'plugin'     => $info['plugin'],
						'name'       => $info['name'] ?? null,
						'icon'       => $info['icon'] ?? null,
						'active'     => in_array($blockType, $activeBlocks),
						'customized' => !empty($blockOverrides),
						'settings'   => $info['settings'],
						'editor'     => $info['editor'],
					];
				}

				return [
					'blocks'       => $blocks,
					'activeBlocks' => $activeBlocks,
					'activeVariants' => ProjectConfig::activeVariants(),
				];
			}
		],
		// Get merged config for a single block
		[
			'pattern' => 'projectwizard/block/(:any)',
			'method'  => 'GET',
			'action'  => function (string $blockType) {
				return ProjectConfig::blockConfig($blockType);
			}
		],
		// Save overrides for a single block
		[
			'pattern' => 'projectwizard/block/(:any)',
			'method'  => 'POST',
			'action'  => function (string $blockType) {
				$data = kirby()->request()->body()->toArray();
				ProjectConfig::saveBlockConfig($blockType, $data);
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::blockConfig($blockType);
			}
		],
		// Reset a block to plugin defaults
		[
			'pattern' => 'projectwizard/block/(:any)/reset',
			'method'  => 'POST',
			'action'  => function (string $blockType) {
				ProjectConfig::resetBlockConfig($blockType);
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::blockConfig($blockType);
			}
		],
		// Get/set active blocks list
		[
			'pattern' => 'projectwizard/blocks/active',
			'method'  => 'GET',
			'action'  => function () {
				return ['blocks' => ProjectConfig::activeBlocks(), 'variants' => ProjectConfig::activeVariants()];
			}
		],
		[
			'pattern' => 'projectwizard/blocks/active',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				$blocks = $data['blocks'] ?? [];
				$result = ProjectConfig::activeBlocks($blocks);
				$variants = isset($data['variants']) ? ProjectConfig::activeVariants($data['variants']) : ProjectConfig::activeVariants();
				SetupWizard::triggerProjectbuilder();
				return ['blocks' => $result, 'variants' => $variants];
			}
		],
		// Get full stored config
		[
			'pattern' => 'projectwizard/config',
			'method'  => 'GET',
			'action'  => function () {
				return ProjectConfig::mergedConfig();
			}
		],
		// the panel's block previews: all project values at once
		[
			'pattern' => 'projectwizard/preview',
			'method'  => 'GET',
			'action'  => function () {
				return ProjectConfig::previewData();
			}
		],
		// Settings › Configuration: what currently applies per block (tree)
		[
			'pattern' => 'projectwizard/patches/tree',
			'method'  => 'GET',
			'action'  => function () {
				return ProjectConfig::effectiveTree();
			}
		],
		// Exceptions (Project › Exceptions): the raw JSON and unknown blocks
		[
			'pattern' => 'projectwizard/patches',
			'method'  => 'GET',
			'action'  => function () {
				return ProjectConfig::loadPatches();
			}
		],
		[
			'pattern' => 'projectwizard/patches',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				$result = ProjectConfig::savePatches((string) ($data['text'] ?? ''));
				SetupWizard::triggerProjectbuilder();
				return $result;
			}
		],
		// Get color defaults + overrides
		[
			'pattern' => 'projectwizard/global',
			'method'  => 'GET',
			'action'  => function () {
				return ProjectConfig::loadGlobal();
			}
		],
		// Save global overrides
		[
			'pattern' => 'projectwizard/global',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				ProjectConfig::saveGlobal($data);
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::loadGlobal();
			}
		],
		// Get per-block CSS-variable defaults + overrides
		[
			'pattern' => 'projectwizard/values/(:any)',
			'method'  => 'GET',
			'action'  => function (string $blockType) {
				return ProjectConfig::loadBlockValues($blockType);
			}
		],
		// Save per-block CSS-variable overrides
		[
			'pattern' => 'projectwizard/values/(:any)',
			'method'  => 'POST',
			'action'  => function (string $blockType) {
				$data = kirby()->request()->body()->toArray();
				ProjectConfig::saveBlockValues($blockType, $data);
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::loadBlockValues($blockType);
			}
		],
		// Get element style defaults + overrides
		[
			'pattern' => 'projectwizard/elements',
			'method'  => 'GET',
			'action'  => function () {
				return ProjectConfig::loadElements();
			}
		],
		// Save element style overrides
		[
			'pattern' => 'projectwizard/elements',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				ProjectConfig::saveElements($data);
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::loadElements();
			}
		],
		// Get footer defaults + overrides
		[
			'pattern' => 'projectwizard/footer',
			'method'  => 'GET',
			'action'  => function () {
				return ProjectConfig::loadFooter();
			}
		],
		// Save footer overrides
		[
			'pattern' => 'projectwizard/footer',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				ProjectConfig::saveFooter($data);
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::loadFooter();
			}
		],
		// Get navigation defaults + overrides
		[
			'pattern' => 'projectwizard/navigation',
			'method'  => 'GET',
			'action'  => function () {
				return ProjectConfig::loadNavigation();
			}
		],
		// Save navigation overrides
		[
			'pattern' => 'projectwizard/navigation',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				ProjectConfig::saveNavigation($data);
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::loadNavigation();
			}
		],
		// Get all fonts (builtin + project)
		[
			'pattern' => 'projectwizard/fonts',
			'method'  => 'GET',
			'action'  => function () {
				return ProjectConfig::loadFonts();
			}
		],
		// Add a font
		[
			'pattern' => 'projectwizard/fonts',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				$family = trim($data['family'] ?? 'font');
				$key = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $family));
				ProjectConfig::addFont($key, [
					'family'   => $family,
					'category' => $data['category'] ?? 'sans-serif',
					'italic'   => ($data['italic'] ?? false) === true || $data['italic'] === 'true',
					'files'    => $data['files'] ?? [],
				]);
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::loadFonts();
			}
		],
		// Google Fonts: the families to choose from (must be before (:any) route)
		[
			'pattern' => 'projectwizard/fonts/google',
			'method'  => 'GET',
			'action'  => function () {
				try {
					return ['fonts' => GoogleFonts::list()];
				} catch (\Throwable $e) {
					return ['error' => $e->getMessage()];
				}
			}
		],
		// Google Fonts: install a family – its files into the project
		[
			'pattern' => 'projectwizard/fonts/google',
			'method'  => 'POST',
			'action'  => function () {
				try {
					GoogleFonts::install((string) kirby()->request()->body()->get('family'));
				} catch (\Throwable $e) {
					return ['error' => $e->getMessage()];
				}
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::loadFonts();
			}
		],
		// Upload font file (base64, must be before (:any) route)
		[
			'pattern' => 'projectwizard/fonts/upload',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				$name = basename($data['name'] ?? '');
				$base64 = $data['data'] ?? '';

				$binary = base64_decode($base64, true);

				// a woff2 file starts with "wOF2"
				if (!$name || !str_ends_with(strtolower($name), '.woff2') || !$binary || !str_starts_with($binary, 'wOF2')) {
					return ['error' => t('prw.error.invalidFile', 'Invalid file')];
				}

				// into the content folder: travels with the content, a code
				// deploy never removes it
				$fontsDir = ProjectConfig::fontsDir();
				if (!is_dir($fontsDir)) mkdir($fontsDir, 0755, true);

				file_put_contents($fontsDir . '/' . $name, $binary);

				return ['uploaded' => [$name]];
			}
		],
		// Search engines: the rules for titles, descriptions, the image for sharing
		[
			'pattern' => 'projectwizard/seo',
			'method'  => 'GET',
			'action'  => fn () => ProjectConfig::loadSeo(),
		],
		[
			'pattern' => 'projectwizard/seo',
			'method'  => 'POST',
			'action'  => function () {
				ProjectConfig::saveSeo(kirby()->request()->body()->toArray());
				return ProjectConfig::loadSeo();
			}
		],
		[
			'pattern' => 'projectwizard/seo/image',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				$binary = base64_decode((string) ($data['data'] ?? ''), true);
				$error = $binary ? ProjectConfig::uploadSeoImage((string) ($data['name'] ?? ''), $binary) : t('prw.seo.error.image');
				return $error ? ['error' => $error] : ProjectConfig::loadSeo();
			}
		],
		[
			'pattern' => 'projectwizard/seo/image',
			'method'  => 'DELETE',
			'action'  => function () {
				ProjectConfig::removeSeoImage();
				return ProjectConfig::loadSeo();
			}
		],
		// Favicon: the uploaded files and the background
		[
			'pattern' => 'projectwizard/favicon',
			'method'  => 'GET',
			'action'  => function () {
				return ProjectConfig::loadFavicon();
			}
		],
		// Upload the SVG with the PNG the Panel drew from it (base64, must be before (:any) route)
		[
			'pattern' => 'projectwizard/favicon/upload',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				$binary = base64_decode($data['data'] ?? '', true);
				$png = isset($data['png']) ? base64_decode((string) $data['png'], true) : null;
				$error = $binary && $png !== false
					? ProjectConfig::uploadFavicon((string) ($data['kind'] ?? ''), (string) ($data['name'] ?? ''), $binary, $png)
					: t('prw.error.invalidFile', 'Invalid file');
				return $error ? ['error' => $error] : ProjectConfig::loadFavicon();
			}
		],
		// Background of the app icons
		[
			'pattern' => 'projectwizard/favicon',
			'method'  => 'POST',
			'action'  => function () {
				$color = (string) (kirby()->request()->body()->get('background') ?? '');
				ProjectConfig::saveFaviconSettings(['background' => preg_match('/^#[0-9a-f]{6}$/i', $color) ? strtolower($color) : null]);
				return ProjectConfig::loadFavicon();
			}
		],
		// Remove the PNG or the SVG
		[
			'pattern' => 'projectwizard/favicon/(png|svg)',
			'method'  => 'DELETE',
			'action'  => function (string $kind) {
				ProjectConfig::removeFavicon($kind);
				return ProjectConfig::loadFavicon();
			}
		],
		// Delete a single font file
		[
			'pattern' => 'projectwizard/fonts/(:any)/file/(:num)',
			'method'  => 'DELETE',
			'action'  => function (string $key, int $fileIndex) {
				ProjectConfig::removeFontFile($key, $fileIndex);
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::loadFonts();
			}
		],
		// Delete an entire font
		[
			'pattern' => 'projectwizard/fonts/(:any)',
			'method'  => 'DELETE',
			'action'  => function (string $key) {
				ProjectConfig::removeFont($key);
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::loadFonts();
			}
		],
		// Set default font
		[
			'pattern' => 'projectwizard/fonts/default',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				ProjectConfig::setDefaultFont($data['family'] ?? 'Inter');
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::loadFonts();
			}
		],
		// Get fontsize defaults + overrides
		[
			'pattern' => 'projectwizard/fontsizes',
			'method'  => 'GET',
			'action'  => function () {
				return ProjectConfig::loadFontsizes();
			}
		],
		// Save fontsize overrides
		[
			'pattern' => 'projectwizard/fontsizes',
			'method'  => 'POST',
			'action'  => function () {
				$data = kirby()->request()->body()->toArray();
				ProjectConfig::saveFontsizes($data);
				SetupWizard::triggerProjectbuilder();
				return ProjectConfig::loadFontsizes();
			}
		],
		// Does an installed plugin send mails? (only then Settings › Sending)
		[
			'pattern' => 'projectwizard/mail/used',
			'method'  => 'GET',
			'action'  => fn () => ['used' => pwMail::used() && (bool) kirby()->user()?->isAdmin()],
		],
		// The mail server (Settings › Sending): admins only – the password
		// is only ever sent here, never back
		[
			'pattern' => 'projectwizard/mail',
			'method'  => 'GET',
			'action'  => function () {
				if (!kirby()->user()?->isAdmin()) throw new \Kirby\Exception\PermissionException(message: 'Admins only.');
				return pwMail::settings();
			}
		],
		[
			'pattern' => 'projectwizard/mail',
			'method'  => 'POST',
			'action'  => function () {
				if (!kirby()->user()?->isAdmin()) throw new \Kirby\Exception\PermissionException(message: 'Admins only.');
				pwMail::save(kirby()->request()->body()->toArray());
				return pwMail::settings();
			}
		],
		// a test mail to the logged-in user: the server's answer on failure
		[
			'pattern' => 'projectwizard/mail/test',
			'method'  => 'POST',
			'action'  => function () {
				if (!kirby()->user()?->isAdmin()) throw new \Kirby\Exception\PermissionException(message: 'Admins only.');
				$to = (string) kirby()->user()->email();
				$error = pwMail::test($to);
				return $error === null ? ['sent' => $to] : ['error' => $error];
			}
		],
	]
];
