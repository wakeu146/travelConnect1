const syncDashboardBrandLogos = () => {
	const adminShell = document.querySelector('[data-admin-shell]');
	const dark = adminShell?.dataset.adminTheme === 'dark'
		|| document.body.classList.contains('dashboard-dark');

	document.querySelectorAll('[data-brand-logo-light]').forEach((logo) => {
		logo.hidden = dark;
		logo.classList.toggle('hidden', dark);
		logo.style.display = dark ? 'none' : 'block';
	});

	document.querySelectorAll('[data-brand-logo-dark]').forEach((logo) => {
		logo.hidden = !dark;
		logo.classList.toggle('hidden', !dark);
		logo.style.display = dark ? 'block' : 'none';
	});
};

syncDashboardBrandLogos();

const dashboardThemeObserver = new MutationObserver(syncDashboardBrandLogos);
dashboardThemeObserver.observe(document.body, { attributes: true, attributeFilter: ['class'] });
document.querySelectorAll('[data-admin-shell]').forEach((shell) => {
	dashboardThemeObserver.observe(shell, { attributes: true, attributeFilter: ['data-admin-theme'] });
});

document.querySelectorAll('[data-carousel]').forEach((carousel) => {
	const track = carousel.querySelector('[data-carousel-track]');
	if (!track) return;
	const slides = Array.from(track.children);
	const next = carousel.querySelector('[data-carousel-next]');
	const previous = carousel.querySelector('[data-carousel-prev]');
	const dots = carousel.querySelector('[data-carousel-dots]');
	let current = 0;
	let timer;

	const visibleSlides = () => window.innerWidth >= 1024 ? 3 : window.innerWidth >= 768 ? 2 : 1;
	const maxIndex = () => Math.max(0, slides.length - visibleSlides());

	const render = () => {
		current = Math.min(current, maxIndex());
		track.style.transform = `translateX(-${current * (100 / visibleSlides())}%)`;
		dots?.querySelectorAll('button').forEach((dot, index) => {
			dot.classList.toggle('bg-[#e76f51]', index === current);
			dot.classList.toggle('bg-[#cbd9d8]', index !== current);
			dot.setAttribute('aria-current', index === current ? 'true' : 'false');
		});
	};

	const move = (direction) => {
		current = current + direction;
		if (current > maxIndex()) current = 0;
		if (current < 0) current = maxIndex();
		render();
	};

	for (let index = 0; index <= maxIndex(); index += 1) {
		if (!dots) break;
		const dot = document.createElement('button');
		dot.type = 'button';
		dot.className = 'h-2 w-2 rounded-full transition';
		dot.setAttribute('aria-label', `Show agency group ${index + 1}`);
		dot.addEventListener('click', () => { current = index; render(); });
		dots.append(dot);
	}

	const start = () => { timer = window.setInterval(() => move(1), 5000); };
	const stop = () => window.clearInterval(timer);

	next?.addEventListener('click', () => move(1));
	previous?.addEventListener('click', () => move(-1));
	carousel.addEventListener('mouseenter', stop);
	carousel.addEventListener('mouseleave', start);
	carousel.addEventListener('focusin', stop);
	carousel.addEventListener('focusout', start);
	window.addEventListener('resize', render);
	render();
	start();
});

const getCurrentLocale = () => {
	const searchLocale = new URLSearchParams(window.location.search).get('lang');
	const htmlLocale = (document.documentElement.lang || '').split('-')[0];
	if (searchLocale && ['en', 'fr'].includes(searchLocale)) return searchLocale;
	if (htmlLocale && ['en', 'fr'].includes(htmlLocale)) return htmlLocale;
	return 'en';
};

const preserveLocaleOnUrl = (urlValue) => {
	const locale = getCurrentLocale();
	if (!['en', 'fr'].includes(locale)) return urlValue;
	const nextUrl = new URL(urlValue, window.location.href);
	if (nextUrl.origin === window.location.origin) {
		nextUrl.searchParams.set('lang', locale);
	}
	return nextUrl.toString();
};

const applyLocaleToLinks = () => {
	document.querySelectorAll('a[href]').forEach((link) => {
		if (link.closest('[data-lang-button]')) return;
		const href = link.getAttribute('href');
		if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
		const absoluteHref = new URL(href, window.location.href);
		if (absoluteHref.origin === window.location.origin) {
			link.href = preserveLocaleOnUrl(link.href);
		}
	});
};

applyLocaleToLinks();
document.addEventListener('DOMContentLoaded', applyLocaleToLinks);

const scrollToTopButtons = document.querySelectorAll('[data-scroll-to-top]');
if (scrollToTopButtons.length > 0) {
	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
	let scrollVisibilityScheduled = false;

	const updateScrollToTopButtons = () => {
		const isVisible = window.scrollY > 320;

		scrollToTopButtons.forEach((button) => {
			button.classList.toggle('pointer-events-none', !isVisible);
			button.classList.toggle('translate-y-3', !isVisible);
			button.classList.toggle('opacity-0', !isVisible);
			button.classList.toggle('visible', isVisible);
			button.classList.toggle('invisible', !isVisible);
			button.setAttribute('aria-hidden', String(!isVisible));
			button.tabIndex = isVisible ? 0 : -1;
		});
	};

	window.addEventListener('scroll', () => {
		if (scrollVisibilityScheduled) return;
		scrollVisibilityScheduled = true;
		window.requestAnimationFrame(() => {
			updateScrollToTopButtons();
			scrollVisibilityScheduled = false;
		});
	}, { passive: true });

	scrollToTopButtons.forEach((button) => {
		button.addEventListener('click', () => {
			window.scrollTo({
				top: 0,
				behavior: reducedMotion.matches ? 'auto' : 'smooth',
			});
		});
	});

	updateScrollToTopButtons();
}

window.addEventListener('pageshow', (event) => {
	if (!event.persisted) return;

	if (document.querySelector('[data-account-shell], [data-agency-shell]')) {
		window.location.reload();
	}
});

const previewObjectUrls = new WeakMap();
const validateImageFileSize = (input) => {
	const maximumBytes = Number(input.dataset.maxFileSizeBytes);
	const file = input.files?.[0];
	const isTooLarge = Boolean(
		file
		&& Number.isFinite(maximumBytes)
		&& maximumBytes > 0
		&& file.size > maximumBytes
	);
	const errorElement = input.dataset.fileSizeErrorId
		? document.getElementById(input.dataset.fileSizeErrorId)
		: null;
	const errorMessage = isTooLarge ? input.dataset.fileSizeMessage : '';

	input.setCustomValidity(errorMessage || '');
	if (errorElement) {
		errorElement.textContent = errorMessage || '';
		errorElement.hidden = !isTooLarge;
	}

	return !isTooLarge;
};

document.addEventListener('invalid', (event) => {
	const input = event.target;
	if (!(input instanceof HTMLInputElement) || !input.matches('input[type="file"][data-max-file-size-bytes]')) return;
	validateImageFileSize(input);
}, true);

document.addEventListener('change', (event) => {
	const changedInput = event.target;
	if (!(changedInput instanceof HTMLInputElement)) return;
	if (changedInput.matches('input[type="file"][data-max-file-size-bytes]') && !validateImageFileSize(changedInput)) return;
	const input = changedInput.closest('[data-image-preview-input]');
	const file = input?.files?.[0];
	if (!input || !file || !file.type.startsWith('image/')) return;
	const preview = document.querySelector(input.dataset.imagePreviewInput);
	if (!preview) return;
	const previousUrl = previewObjectUrls.get(preview);
	if (previousUrl) URL.revokeObjectURL(previousUrl);
	const objectUrl = URL.createObjectURL(file);
	previewObjectUrls.set(preview, objectUrl);
	preview.src = objectUrl;
	preview.classList.remove('hidden');
	const fallback = document.getElementById(`${preview.id}-fallback`);
	fallback?.classList.add('hidden');
	const removeInput = input.name === 'logo' ? document.querySelector('[name="remove_logo"]') : (input.name === 'cover_image' ? document.querySelector('[name="remove_cover_image"]') : null);
	if (removeInput) removeInput.checked = false;
});

document.addEventListener('change', (event) => {
	const removeInput = event.target.closest('[name="remove_logo"], [name="remove_cover_image"]');
	if (!removeInput) return;
	const targetId = removeInput.name === 'remove_logo' ? 'agency-logo-preview' : 'agency-cover-preview';
	const preview = document.getElementById(targetId);
	const fallback = document.getElementById(`${targetId}-fallback`);
	if (removeInput.checked) {
		preview?.classList.add('hidden');
		fallback?.classList.remove('hidden');
	} else if (preview?.dataset.originalSrc) {
		preview.src = preview.dataset.originalSrc;
		preview.classList.remove('hidden');
		fallback?.classList.add('hidden');
	}
});

document.addEventListener('click', (event) => {
	const link = event.target.closest('a[href]');
	if (!link || link.closest('[data-lang-button]')) return;
	if (link.getAttribute('href') === '#saved' || link.getAttribute('href') === '#activity') {
		event.preventDefault();
		window.location.href = `/account/${link.getAttribute('href').slice(1)}?lang=${getCurrentLocale()}`;
		return;
	}
	const href = link.getAttribute('href');
	if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
	const absoluteHref = new URL(href, window.location.href);
	if (absoluteHref.origin === window.location.origin) {
		link.href = preserveLocaleOnUrl(link.href);
	}
});

document.querySelectorAll('[data-lang-button]').forEach((button) => {
	button.addEventListener('click', (event) => {
		event.stopPropagation();
	});
});

document.querySelectorAll('form').forEach((form) => {
	form.addEventListener('submit', () => {
		const locale = getCurrentLocale();
		if (!['en', 'fr'].includes(locale) || locale === 'en') return;
		if (form.querySelector('input[name="lang"]')) return;
		const hiddenLang = document.createElement('input');
		hiddenLang.type = 'hidden';
		hiddenLang.name = 'lang';
		hiddenLang.value = locale;
		form.appendChild(hiddenLang);
	});
});

document.querySelectorAll('[data-menu-toggle]').forEach((toggle) => {
	const menu = document.getElementById(toggle.getAttribute('aria-controls'));
	const backdrop = document.querySelector('[data-mobile-backdrop]');
	const close = menu.querySelector('[data-menu-close]');
	const icon = toggle.querySelector('[data-menu-icon]');

	const setOpen = (isOpen) => {
		toggle.setAttribute('aria-expanded', String(isOpen));
		menu.classList.toggle('hidden', !isOpen);
		menu.classList.toggle('translate-x-full', !isOpen);
		menu.classList.toggle('translate-x-0', isOpen);
		backdrop.classList.toggle('hidden', !isOpen);
		backdrop.classList.toggle('opacity-0', !isOpen);
		backdrop.classList.toggle('opacity-100', isOpen);
		icon.innerHTML = isOpen
			? '<path d="m6 6 12 12M18 6 6 18"/> '
			: '<path d="M4 6h16M4 12h16M4 18h16"/>';
		document.body.classList.toggle('overflow-hidden', isOpen);
	};

	toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
	close.addEventListener('click', () => setOpen(false));
	backdrop.addEventListener('click', () => setOpen(false));
	menu.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
});

document.querySelectorAll('[data-loading-submit]').forEach((button) => {
	button.closest('form').addEventListener('submit', () => {
		button.disabled = true;
		button.classList.add('cursor-wait', 'opacity-80');
		button.querySelector('[data-submit-label]').textContent = 'Loading...';
		button.querySelector('[data-submit-spinner]').classList.remove('hidden');
	});
});

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
	const password = document.getElementById('password');
	const icon = toggle.querySelector('[data-password-icon]');

	toggle.addEventListener('click', () => {
		const isPassword = password.type === 'password';
		password.type = isPassword ? 'text' : 'password';
		toggle.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
		icon.innerHTML = isPassword
			? '<path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.3A10.8 10.8 0 0 1 12 5c6 0 9.5 7 9.5 7a16.8 16.8 0 0 1-3 3.8M6.2 6.2C3.8 8.1 2.5 12 2.5 12s3.5 7 9.5 7c1.2 0 2.3-.3 3.3-.7"/>'
			: '<path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/>';
	});
});

document.addEventListener('click', async (event) => {
	const toggle = event.target instanceof Element ? event.target.closest('[data-favorite-toggle]') : null;
	if (!toggle) return;

	event.preventDefault();
	if (toggle.dataset.authenticated !== 'true') {
		window.location.href = toggle.dataset.loginUrl;
		return;
	}
	if (toggle.disabled) return;
	toggle.disabled = true;
	try {
		const response = await fetch('/agencies/' + toggle.dataset.agencySlug + '/favorite', {
			method: 'POST',
			headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', Accept: 'application/json' },
		});
		if (!response.ok) throw new Error('Favorite request failed');
		const { saved } = await response.json();
		toggle.setAttribute('aria-pressed', String(saved));
		if (toggle.dataset.removeSavedAgency === 'true' && !saved) {
			window.location.reload();
			return;
		}
		toggle.classList.toggle('text-[#e76f51]', saved);
		const icon = toggle.querySelector('[data-favorite-icon]') || toggle;
		const label = toggle.querySelector('[data-favorite-label]');
		if (icon) icon.textContent = saved ? '♥' : '♡';
		if (label) label.textContent = saved ? 'Agency saved' : 'Save agency';
	} catch (error) {
		console.error(error);
	} finally {
		toggle.disabled = false;
	}
});

document.querySelectorAll('[data-rating]').forEach((ratingButton) => {
	ratingButton.addEventListener('click', () => {
		if (!document.querySelector('[data-rating-section]') && !document.body.classList.contains('authenticated')) {
			window.location.href = `/login?lang=${getCurrentLocale()}`;
			return;
		}
		const rating = Number(ratingButton.dataset.rating);
		ratingButton.parentElement.querySelectorAll('[data-rating]').forEach((button) => {
			button.classList.toggle('text-[#e76f51]', Number(button.dataset.rating) <= rating);
		});
		const message = ratingButton.closest('section').querySelector('[data-rating-message]');
		message.textContent = `${rating} star${rating === 1 ? '' : 's'} selected. Sign in to publish your rating and comment.`;
	});
});

document.querySelectorAll('[data-destination-carousel]').forEach((carousel) => {
	const track = carousel.querySelector('[data-destination-track]');
	const slides = Array.from(track.children);
	const next = carousel.querySelector('[data-destination-next]');
	const previous = carousel.querySelector('[data-destination-prev]');
	let current = 0;
	let timer;

	const visibleSlides = () => window.innerWidth >= 1024 ? 3 : window.innerWidth >= 640 ? 2 : 1;
	const maxIndex = () => Math.max(0, slides.length - visibleSlides());
	const render = () => {
		current = Math.min(current, maxIndex());
		track.style.transform = `translateX(-${current * (100 / visibleSlides())}%)`;
	};
	const move = (direction) => {
		current = current + direction;
		if (current > maxIndex()) current = 0;
		if (current < 0) current = maxIndex();
		render();
	};
	const start = () => { timer = window.setInterval(() => move(1), 4500); };
	const stop = () => window.clearInterval(timer);

	next?.addEventListener('click', () => move(1));
	previous?.addEventListener('click', () => move(-1));
	carousel.addEventListener('mouseenter', stop);
	carousel.addEventListener('mouseleave', start);
	carousel.addEventListener('focusin', stop);
	carousel.addEventListener('focusout', start);
	window.addEventListener('resize', render);
	render();
	start();
});

document.querySelectorAll('[data-agency-search]').forEach((form) => {
	const input = form.querySelector('input[name="search"]');
	if (!input) return;

	const discoverPage = document.querySelector('[data-discover-page]');
	if (discoverPage) {
		const grid = discoverPage.querySelector('[data-discover-grid]');
		const heading = discoverPage.querySelector('[data-discover-heading]');
		const pagination = discoverPage.querySelector('[data-discover-pagination]');
		const mobileView = discoverPage.querySelector('[data-discover-mobile-search]');
		const mobileInput = mobileView?.querySelector('[data-mobile-search-input]');
		const recentSection = mobileView?.querySelector('[data-mobile-recent-searches]');
		const recentList = mobileView?.querySelector('[data-mobile-recent-list]');
		const recentEmpty = mobileView?.querySelector('[data-mobile-recent-empty]');
		const clearRecentButton = mobileView?.querySelector('[data-mobile-search-clear-all]');
		const mobileResults = mobileView?.querySelector('[data-mobile-search-results]');
		if (!grid || !heading || !mobileView || !mobileInput || !recentSection || !recentList || !mobileResults) return;

		const originalGrid = grid.innerHTML;
		const originalHeading = heading.textContent;
		const originalPaginationHidden = pagination?.hidden ?? false;
		const recentStorageKey = 'travelconnect:recent-agency-searches';
		const mobileBreakpoint = window.matchMedia('(max-width: 768px)');
		let debounceTimer = null;
		let activeRequest = null;
		let searchRevision = 0;
		let previousBodyOverflow = '';

		const readRecentSearches = () => {
			try {
				const recentSearches = JSON.parse(window.localStorage.getItem(recentStorageKey) || '[]');
				return Array.isArray(recentSearches)
					? recentSearches.filter((search) => typeof search === 'string' && search.trim() !== '').slice(0, 8)
					: [];
			} catch (error) {
				console.error('Recent agency searches could not be read.', error);
				return [];
			}
		};

		const writeRecentSearches = (recentSearches) => {
			try {
				window.localStorage.setItem(recentStorageKey, JSON.stringify(recentSearches));
			} catch (error) {
				console.error('Recent agency searches could not be saved.', error);
			}
		};

		const renderRecentSearches = () => {
			const recentSearches = readRecentSearches();
			recentList.replaceChildren();
			recentSearches.forEach((search) => {
				const item = document.createElement('li');
				item.className = 'flex items-center gap-2';

				const searchButton = document.createElement('button');
				searchButton.type = 'button';
				searchButton.className = 'min-w-0 flex-1 truncate py-3 text-left text-sm text-[#173042] dark:text-white';
				searchButton.textContent = search;
				searchButton.addEventListener('click', () => {
					mobileInput.value = search;
					input.value = search;
					scheduleSearch(mobileInput);
				});

				const removeButton = document.createElement('button');
				removeButton.type = 'button';
				removeButton.className = 'flex h-9 w-9 shrink-0 items-center justify-center text-lg text-[#607985] dark:text-white/70';
				removeButton.setAttribute('aria-label', form.dataset.recentRemove.replace(':query', search));
				removeButton.textContent = '×';
				removeButton.addEventListener('click', () => {
					writeRecentSearches(readRecentSearches().filter((item) => item !== search));
					renderRecentSearches();
				});

				item.append(searchButton, removeButton);
				recentList.append(item);
			});

			recentEmpty?.classList.toggle('hidden', recentSearches.length > 0);
			if (clearRecentButton) clearRecentButton.hidden = recentSearches.length === 0;
		};

		const saveRecentSearch = (search) => {
			const recentSearches = readRecentSearches().filter((item) => item.toLocaleLowerCase() !== search.toLocaleLowerCase());
			writeRecentSearches([search, ...recentSearches].slice(0, 8));
		};

		const setMobileMessage = (message, isError = false) => {
			const status = document.createElement('p');
			status.className = 'py-4 text-sm ' + (isError ? 'text-[#b42318]' : 'text-[#607985] dark:text-white/70');
			status.setAttribute('role', isError ? 'alert' : 'status');
			status.textContent = message;
			mobileResults.replaceChildren(status);
			mobileResults.classList.remove('hidden');
		};

		const renderMobileMatches = (agencies, query) => {
			mobileResults.replaceChildren();
			if (agencies.length === 0) {
				setMobileMessage(form.dataset.searchNoResults.replace(':query', query));
				return;
			}

			const list = document.createElement('ul');
			list.className = 'grid';
			agencies.forEach((agency) => {
				const item = document.createElement('li');
				const link = document.createElement('a');
				link.href = agency.url;
				link.dataset.agencySearchResult = '';
				link.className = 'flex items-center gap-3 border-b border-[#e4e9e7] py-3 dark:border-white/15';

				const logo = document.createElement('span');
				logo.className = 'flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden bg-[#f1f6f4] text-sm font-bold text-[#173042] dark:bg-white/10 dark:text-white';
				if (agency.image_url) {
					const image = document.createElement('img');
					image.src = agency.image_url;
					image.alt = '';
					image.loading = 'lazy';
					image.className = 'h-full w-full object-cover';
					image.addEventListener('error', () => {
						image.replaceWith(document.createTextNode(agency.name.trim().slice(0, 2).toUpperCase()));
					}, { once: true });
					logo.append(image);
				} else {
					logo.textContent = agency.name.trim().slice(0, 2).toUpperCase();
				}

				const details = document.createElement('span');
				details.className = 'grid min-w-0 flex-1 gap-1';
				const name = document.createElement('span');
				name.className = 'truncate text-sm font-semibold text-[#173042] dark:text-white';
				name.textContent = agency.name;
				details.append(name);

				const metadata = [agency.location, agency.category || agency.service].filter(Boolean).join(' · ');
				if (metadata) {
					const description = document.createElement('span');
					description.className = 'truncate text-xs text-[#607985] dark:text-white/70';
					description.textContent = metadata;
					details.append(description);
				}

				link.append(logo, details);
				item.append(link);
				list.append(item);
			});

			mobileResults.append(list);
			mobileResults.classList.remove('hidden');
		};

		const renderDesktopEmptyState = (query) => {
			const emptyState = document.createElement('div');
			emptyState.className = 'col-span-full border border-dashed border-[#cbd9d8] p-12 text-center dark:border-white/20';

			const message = document.createElement('p');
			message.className = 'font-semibold text-[#173042] dark:text-white';
			message.textContent = form.dataset.searchNoResults.replace(':query', query);

			const clearButton = document.createElement('button');
			clearButton.type = 'button';
			clearButton.className = 'mt-4 text-sm font-bold text-[#e76f51]';
			clearButton.textContent = form.dataset.searchClear;
			clearButton.addEventListener('click', clearSearch);

			emptyState.append(message, clearButton);
			grid.replaceChildren(emptyState);
		};

		const renderSearchResults = (payload, query) => {
			if (!Array.isArray(payload.data) || typeof payload.count !== 'number' || typeof payload.cards_html !== 'string') {
				throw new Error('Agency search response was invalid.');
			}

			grid.innerHTML = payload.cards_html;
			heading.textContent = form.dataset.searchResults.replace(/:query|:count/g, (token) => (
				token === ':query' ? query : String(payload.count)
			));
			if (pagination) pagination.hidden = true;
			if (payload.count === 0) renderDesktopEmptyState(query);
			renderMobileMatches(payload.data, query);
		};

		const restoreOriginalResults = () => {
			grid.innerHTML = originalGrid;
			heading.textContent = originalHeading;
			if (pagination) pagination.hidden = originalPaginationHidden;
			mobileResults.replaceChildren();
			mobileResults.classList.add('hidden');
		};

		async function searchAgencies(query, revision) {
			activeRequest?.abort();
			const request = new AbortController();
			activeRequest = request;
			const url = new URL(form.dataset.searchUrl, window.location.origin);
			url.searchParams.set('search', query);
			mobileResults.replaceChildren();
			setMobileMessage(form.dataset.searchLoading);

			try {
				const response = await fetch(url, {
					headers: { Accept: 'application/json' },
					signal: request.signal,
				});
				if (!response.ok) throw new Error('Agency search request failed.');

				const payload = await response.json();
				if (revision !== searchRevision) return;
				renderSearchResults(payload, query);
			} catch (error) {
				if (error.name === 'AbortError' || revision !== searchRevision) return;
				console.error(error);
				grid.replaceChildren();
				const errorMessage = document.createElement('p');
				errorMessage.className = 'col-span-full py-4 text-sm text-[#b42318]';
				errorMessage.setAttribute('role', 'alert');
				errorMessage.textContent = form.dataset.searchError;
				grid.append(errorMessage);
				setMobileMessage(form.dataset.searchError, true);
			}
		}

		function clearSearch() {
			window.clearTimeout(debounceTimer);
			activeRequest?.abort();
			searchRevision += 1;
			input.value = '';
			mobileInput.value = '';
			restoreOriginalResults();
			if (!mobileView.classList.contains('hidden')) {
				recentSection.classList.remove('hidden');
				renderRecentSearches();
			}
		}

		function scheduleSearch(sourceInput) {
			const query = sourceInput.value.trim();
			input.value = query;
			if (sourceInput !== mobileInput) mobileInput.value = query;
			window.clearTimeout(debounceTimer);
			activeRequest?.abort();
			searchRevision += 1;
			const revision = searchRevision;

			if (query === '') {
				restoreOriginalResults();
				if (sourceInput === mobileInput) {
					recentSection.classList.remove('hidden');
					renderRecentSearches();
				}
				return;
			}

			if (sourceInput === mobileInput) {
				recentSection.classList.add('hidden');
				mobileResults.classList.remove('hidden');
				setMobileMessage(form.dataset.searchLoading);
			}
			debounceTimer = window.setTimeout(() => searchAgencies(query, revision), 300);
		}

		const openMobileSearch = () => {
			if (!mobileBreakpoint.matches) return;
			mobileInput.value = input.value;
			previousBodyOverflow = document.body.style.overflow;
			document.body.style.overflow = 'hidden';
			mobileView.classList.remove('hidden');
			mobileView.classList.add('flex');
			mobileView.setAttribute('aria-hidden', 'false');
			if (mobileInput.value.trim()) {
				recentSection.classList.add('hidden');
				scheduleSearch(mobileInput);
			} else {
				mobileResults.classList.add('hidden');
				recentSection.classList.remove('hidden');
				renderRecentSearches();
			}
			mobileInput.focus({ preventScroll: true });
		};

		const closeMobileSearch = () => {
			mobileView.classList.remove('flex');
			mobileView.classList.add('hidden');
			mobileView.setAttribute('aria-hidden', 'true');
			document.body.style.overflow = previousBodyOverflow;
			input.value = mobileInput.value;
		};

		form.addEventListener('submit', (event) => event.preventDefault());
		input.addEventListener('input', () => scheduleSearch(input));
		input.addEventListener('focus', () => {
			if (mobileBreakpoint.matches) {
				input.blur();
				openMobileSearch();
			}
		});
		mobileInput.addEventListener('input', () => scheduleSearch(mobileInput));
		mobileView.querySelector('[data-mobile-search-close]')?.addEventListener('click', closeMobileSearch);
		clearRecentButton?.addEventListener('click', () => {
			writeRecentSearches([]);
			renderRecentSearches();
		});
		mobileResults.addEventListener('click', (event) => {
			const result = event.target instanceof Element ? event.target.closest('[data-agency-search-result]') : null;
			if (result) saveRecentSearch(mobileInput.value.trim());
		});
		document.addEventListener('keydown', (event) => {
			if (event.key === 'Escape' && !mobileView.classList.contains('hidden')) closeMobileSearch();
		});
		mobileBreakpoint.addEventListener('change', (event) => {
			if (!event.matches && !mobileView.classList.contains('hidden')) closeMobileSearch();
		});

		if (input.value.trim()) scheduleSearch(input);

		return;
	}

	const results = document.createElement('div');
	results.id = input.getAttribute('aria-controls');
	results.className = 'absolute left-0 right-0 top-full z-50 mt-2 hidden max-h-[min(70vh,28rem)] overflow-y-auto border border-[#dbe3e5] bg-white p-2 shadow-xl';
	results.setAttribute('role', 'listbox');
	results.setAttribute('aria-live', 'polite');
	results.dataset.agencySearchResults = '';
	form.append(results);

	let debounceTimer = null;
	let activeRequest = null;
	let searchRevision = 0;

	const closeResults = () => {
		results.classList.add('hidden');
		input.setAttribute('aria-expanded', 'false');
	};

	const showMessage = (message, isError = false) => {
		const status = document.createElement('p');
		status.className = 'px-3 py-3 text-sm ' + (isError ? 'text-[#b42318]' : 'text-[#607985]');
		status.setAttribute('role', isError ? 'alert' : 'status');
		status.textContent = message;
		results.replaceChildren(status);
		results.classList.remove('hidden');
		input.setAttribute('aria-expanded', 'true');
	};

	const showAgencies = (agencies) => {
		results.replaceChildren();
		if (agencies.length === 0) {
			showMessage(form.dataset.searchEmpty);
			return;
		}

		agencies.forEach((agency) => {
			const link = document.createElement('a');
			link.href = agency.url;
			link.className = 'flex items-center gap-3 border-b border-[#e4e9e7] px-3 py-3 last:border-b-0 hover:bg-[#f7f8f6] focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#e76f51]';
			link.setAttribute('role', 'option');

			const imageFrame = document.createElement('span');
			imageFrame.className = 'flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden bg-[#f1f6f4] text-sm font-bold text-[#173042]';
			if (agency.image_url) {
				const image = document.createElement('img');
				image.src = agency.image_url;
				image.alt = '';
				image.loading = 'lazy';
				image.className = 'h-full w-full object-cover';
				image.addEventListener('error', () => {
					image.replaceWith(document.createTextNode(agency.name.trim().slice(0, 2).toUpperCase()));
				}, { once: true });
				imageFrame.append(image);
			} else {
				imageFrame.textContent = agency.name.trim().slice(0, 2).toUpperCase();
			}
			link.append(imageFrame);

			const details = document.createElement('span');
			details.className = 'grid min-w-0 flex-1 gap-1';
			const name = document.createElement('span');
			name.className = 'truncate text-sm font-bold text-[#173042]';
			name.textContent = agency.name;
			details.append(name);

			const metadata = [agency.destinations.join(', '), agency.service, agency.location]
				.filter(Boolean)
				.join(' · ');
			if (metadata) {
				const description = document.createElement('span');
				description.className = 'truncate text-xs text-[#607985]';
				description.textContent = metadata;
				details.append(description);
			}

			if (agency.rating) {
				const rating = document.createElement('span');
				rating.className = 'text-xs font-semibold text-[#607985]';
				rating.textContent = '★ ' + agency.rating + ' · ' + agency.review_count;
				details.append(rating);
			}

			link.append(details);
			if (agency.saved) {
				const saved = document.createElement('span');
				saved.className = 'shrink-0 text-xs font-semibold text-[#e76f51]';
				saved.textContent = '♥';
				saved.setAttribute('aria-label', form.dataset.savedLabel);
				link.append(saved);
			}
			results.append(link);
		});

		results.classList.remove('hidden');
		input.setAttribute('aria-expanded', 'true');
	};

	const searchAgencies = async (revision) => {
		const query = input.value.trim();
		if (query.length < 2) {
			closeResults();
			return;
		}

		activeRequest?.abort();
		const request = new AbortController();
		activeRequest = request;
		const url = new URL(form.dataset.searchUrl, window.location.origin);
		url.searchParams.set('search', query);
		showMessage(form.dataset.searchLoading);

		try {
			const response = await fetch(url, {
				headers: { Accept: 'application/json' },
				signal: request.signal,
			});
			if (!response.ok) throw new Error('Agency search request failed.');

			const payload = await response.json();
			if (!Array.isArray(payload.data)) throw new Error('Agency search response was invalid.');
			if (revision !== searchRevision) return;
			showAgencies(payload.data);
		} catch (error) {
			if (error.name === 'AbortError' || revision !== searchRevision) return;
			showMessage(form.dataset.searchError, true);
		}
	};

	const scheduleSearch = () => {
		window.clearTimeout(debounceTimer);
		activeRequest?.abort();
		searchRevision += 1;
		const revision = searchRevision;

		if (input.value.trim().length < 2) {
			closeResults();
			return;
		}

		showMessage(form.dataset.searchLoading);
		debounceTimer = window.setTimeout(() => searchAgencies(revision), 220);
	};

	input.addEventListener('input', scheduleSearch);
	input.addEventListener('focus', () => {
		if (input.value.trim().length >= 2) {
			scheduleSearch();
		} else {
			showMessage(form.dataset.searchPrompt);
		}
	});
	input.addEventListener('keydown', (event) => {
		if (event.key === 'Escape') closeResults();
		if (event.key === 'ArrowDown') results.querySelector('a')?.focus();
	});
	document.addEventListener('click', (event) => {
		if (!form.contains(event.target)) closeResults();
	});
});

document.querySelectorAll('[data-admin-shell]').forEach((shell) => {
	const sidebar = shell.querySelector('#admin-sidebar');
	const sidebarToggle = shell.querySelector('[data-admin-sidebar-toggle]');
	const sidebarClose = shell.querySelector('[data-admin-sidebar-close]');
	const backdrop = shell.querySelector('[data-admin-backdrop]');
	const themeToggle = shell.querySelector('[data-admin-theme-toggle]');
	const localeButtons = shell.querySelectorAll('[data-admin-locale]');
	const searchInput = shell.querySelector('[data-admin-search]');
	const searchResults = shell.querySelector('[data-admin-search-results]');
	const searchForm = shell.querySelector('[data-admin-search-form]');
	const searchItems = Array.from(shell.querySelectorAll('[data-admin-search-index] a'))
		.map((link) => ({
			label: link.textContent.trim(),
			context: link.dataset.adminSearchContext,
			url: link.href,
		}));
	const themeKey = 'travelconnect-dashboard-theme';
	const localeValues = ['en', 'fr'];

	const closeSidebar = (restoreFocus = false) => {
		if (!sidebar || window.innerWidth >= 1024) return;
		sidebar.classList.add('hidden');
		backdrop?.classList.add('hidden');
		sidebarToggle?.setAttribute('aria-expanded', 'false');
		document.body.classList.remove('overflow-hidden');
		if (restoreFocus) sidebarToggle?.focus();
	};

	sidebarToggle?.addEventListener('click', () => {
		const isOpen = sidebarToggle.getAttribute('aria-expanded') === 'true';
		if (isOpen) {
			closeSidebar();
			return;
		}
		sidebar?.classList.remove('hidden');
		backdrop?.classList.remove('hidden');
		sidebarToggle.setAttribute('aria-expanded', 'true');
		document.body.classList.add('overflow-hidden');
		sidebarClose?.focus();
	});
	sidebarClose?.addEventListener('click', () => closeSidebar(true));
	backdrop?.addEventListener('click', () => closeSidebar(true));
	sidebar?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => closeSidebar()));

	const applyTheme = (theme) => {
		const isDark = theme === 'dark';
		shell.dataset.adminTheme = isDark ? 'dark' : 'light';
		themeToggle?.setAttribute('aria-pressed', String(isDark));
		shell.querySelector('[data-theme-light-icon]')?.classList.toggle('hidden', isDark);
		shell.querySelector('[data-theme-dark-icon]')?.classList.toggle('hidden', !isDark);
	};

	applyTheme(localStorage.getItem(themeKey) === 'dark' ? 'dark' : 'light');
	themeToggle?.addEventListener('click', () => {
		const theme = shell.dataset.adminTheme === 'dark' ? 'light' : 'dark';
		localStorage.setItem(themeKey, theme);
		applyTheme(theme);
	});

	localeButtons.forEach((button) => {
		button.addEventListener('click', () => {
			if (!localeValues.includes(button.dataset.adminLocale)) return;
			const nextUrl = new URL(window.location.href);
			nextUrl.searchParams.set('lang', button.dataset.adminLocale);
			window.location.assign(nextUrl.toString());
		});
	});

	const closePopovers = (except = null) => {
		shell.querySelectorAll('[data-admin-popover-toggle]').forEach((toggle) => {
			if (toggle === except) return;
			const popover = shell.querySelector(`#${CSS.escape(toggle.dataset.adminPopoverToggle)}`);
			popover?.classList.add('hidden');
			toggle.setAttribute('aria-expanded', 'false');
		});
	};

	shell.querySelectorAll('[data-admin-popover-toggle]').forEach((toggle) => {
		toggle.addEventListener('click', () => {
			const popover = shell.querySelector(`#${CSS.escape(toggle.dataset.adminPopoverToggle)}`);
			const isOpen = toggle.getAttribute('aria-expanded') === 'true';
			closePopovers(toggle);
			popover?.classList.toggle('hidden', isOpen);
			toggle.setAttribute('aria-expanded', String(!isOpen));
		});
	});

	const closeSearch = () => {
		searchResults?.classList.add('hidden');
		searchInput?.setAttribute('aria-expanded', 'false');
	};

	const renderSearchResults = () => {
		if (!searchInput || !searchResults) return;
		const query = searchInput.value.trim().toLocaleLowerCase();
		searchResults.replaceChildren();
		if (!query) {
			closeSearch();
			return;
		}

		const matches = searchItems
			.filter((item) => item.label.toLocaleLowerCase().includes(query)
				|| (item.context ?? '').toLocaleLowerCase().includes(query))
			.slice(0, 8);

		if (matches.length === 0) {
			const empty = document.createElement('p');
			empty.className = 'px-3 py-2 text-sm admin-muted';
			empty.textContent = shell.dataset.searchEmpty;
			searchResults.append(empty);
		} else {
			matches.forEach((item) => {
				const link = document.createElement('a');
				link.href = item.url;
				link.className = 'admin-nav-link flex flex-col gap-0.5 rounded-lg px-3 py-2 text-sm font-medium';
				const label = document.createElement('span');
				label.textContent = item.label;
				link.append(label);
				if (item.context) {
					const context = document.createElement('span');
					context.className = 'text-xs font-normal admin-muted';
					context.textContent = item.context;
					link.append(context);
				}
				searchResults.append(link);
			});
		}

		searchResults.classList.remove('hidden');
		searchInput.setAttribute('aria-expanded', 'true');
	};

	searchInput?.addEventListener('input', renderSearchResults);
	searchInput?.addEventListener('focus', renderSearchResults);
	searchForm?.addEventListener('submit', (event) => event.preventDefault());
	document.addEventListener('click', (event) => {
		if (!event.target.closest('[data-admin-search-form]')) closeSearch();
		if (!event.target.closest('[data-admin-popover-toggle], [data-admin-popover]')) closePopovers();
	});
	document.addEventListener('keydown', (event) => {
		if (event.key !== 'Escape') return;
		closeSearch();
		closePopovers();
		if (sidebarToggle?.getAttribute('aria-expanded') === 'true') closeSidebar(true);
	});
});
