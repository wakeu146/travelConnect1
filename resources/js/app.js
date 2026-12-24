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
	const mobileOnly = carousel.hasAttribute('data-carousel-mobile-only');
	const next = carousel.querySelector('[data-carousel-next]');
	const previous = carousel.querySelector('[data-carousel-prev]');
	const dots = carousel.querySelector('[data-carousel-dots]');
	let current = 0;
	let timer;
	let touchStart = null;

	const visibleSlides = () => mobileOnly && window.innerWidth >= 768
		? slides.length
		: window.innerWidth >= 1024 ? 3 : window.innerWidth >= 768 ? 2 : 1;
	const maxIndex = () => Math.max(0, slides.length - visibleSlides());

	const renderDots = () => {
		if (!dots) return;

		const dotCount = maxIndex() + 1;
		if (dots.childElementCount !== dotCount) {
			dots.replaceChildren();

			for (let index = 0; index < dotCount; index += 1) {
				const dot = document.createElement('button');
				dot.type = 'button';
				dot.className = 'h-2 w-2 border-0 transition';
				dot.setAttribute(
					'aria-label',
					(carousel.dataset.carouselDotLabel || 'Show agency group :number').replace(':number', String(index + 1)),
				);
				dot.addEventListener('click', () => { current = index; render(); });
				dots.append(dot);
			}
		}

		dots.querySelectorAll('button').forEach((dot, index) => {
			dot.classList.toggle('bg-[#e76f51]', index === current);
			dot.classList.toggle('bg-[#cbd9d8]', index !== current);
			dot.setAttribute('aria-current', index === current ? 'true' : 'false');
		});
	};

	const render = () => {
		current = Math.min(current, maxIndex());
		track.style.transform = `translateX(-${current * (100 / visibleSlides())}%)`;
		renderDots();
	};

	const move = (direction) => {
		current = current + direction;
		if (current > maxIndex()) current = 0;
		if (current < 0) current = maxIndex();
		render();
	};

	const stop = () => window.clearInterval(timer);
	const start = () => {
		stop();
		if (mobileOnly && window.innerWidth >= 768) return;
		timer = window.setInterval(() => move(1), 5000);
	};
	const onTouchStart = (event) => {
		const touch = event.changedTouches[0];
		if (!touch) return;

		touchStart = { x: touch.screenX, y: touch.screenY };
		stop();
	};
	const onTouchEnd = (event) => {
		if (!touchStart) return;

		const touch = event.changedTouches[0];
		const startPosition = touchStart;
		touchStart = null;

		if (touch) {
			const deltaX = startPosition.x - touch.screenX;
			const deltaY = startPosition.y - touch.screenY;
			if (Math.abs(deltaX) > 40 && Math.abs(deltaX) > Math.abs(deltaY)) {
				move(deltaX > 0 ? 1 : -1);
				event.preventDefault();
			}
		}

		start();
	};

	next?.addEventListener('click', () => move(1));
	previous?.addEventListener('click', () => move(-1));
	carousel.addEventListener('mouseenter', stop);
	carousel.addEventListener('mouseleave', start);
	carousel.addEventListener('focusin', stop);
	carousel.addEventListener('focusout', start);
	carousel.addEventListener('touchstart', onTouchStart, { passive: true });
	carousel.addEventListener('touchend', onTouchEnd);
	carousel.addEventListener('touchcancel', onTouchEnd);
	window.addEventListener('resize', () => {
		render();
		start();
	});
	render();
	start();
});

document.querySelectorAll('[data-destination-image-rotator]').forEach((card) => {
	const slides = Array.from(card.querySelectorAll('[data-destination-image-slide]'));
	if (slides.length < 2) return;

	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
	if (reducedMotion.matches) return;

	let currentSlide = 0;
	let timer;

	const stop = () => window.clearInterval(timer);
	const render = () => {
		slides.forEach((slide, index) => {
			const isActive = index === currentSlide;
			slide.classList.toggle('opacity-100', isActive);
			slide.classList.toggle('opacity-0', !isActive);
		});
	};
	const start = () => {
		stop();
		if (card.matches(':hover') || card.contains(document.activeElement)) return;
		timer = window.setInterval(() => {
			currentSlide = (currentSlide + 1) % slides.length;
			render();
		}, 8000);
	};

	card.addEventListener('mouseenter', stop);
	card.addEventListener('mouseleave', start);
	card.addEventListener('focusin', stop);
	card.addEventListener('focusout', (event) => {
		if (!card.contains(event.relatedTarget)) start();
	});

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
	if (document.querySelector('[data-admin-shell]') && window.scrollX !== 0) {
		window.scrollTo(0, window.scrollY);
	}

	if (!event.persisted) return;

	if (document.querySelector('[data-account-shell], [data-agency-shell], [data-admin-shell]')) {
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

document.querySelectorAll('[data-account-locale]').forEach((button) => {
	button.addEventListener('click', () => {
		const locale = button.dataset.accountLocale;
		if (!['en', 'fr'].includes(locale)) return;

		const nextUrl = new URL(window.location.href);
		nextUrl.searchParams.set('lang', locale);
		window.location.assign(nextUrl.toString());
	});
});

document.querySelectorAll('[data-journal-subscription-form]').forEach((form) => {
	form.addEventListener('submit', (event) => {
		event.preventDefault();
		form.querySelector('[data-journal-subscription-message]').classList.remove('hidden');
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

const showSubmitLoadingState = (control) => {
	control.setAttribute('aria-busy', 'true');
	control.classList.add('cursor-wait', 'opacity-80');
	const label = control.querySelector('[data-submit-label]');
	if (label) label.textContent = control.dataset.submitLoadingLabel || 'Loading...';
	control.querySelector('[data-submit-spinner]')?.classList.remove('hidden');
};

document.querySelectorAll('[data-loading-submit]').forEach((button) => {
	const form = button.closest('form');
	if (!form) return;
	form.addEventListener('submit', () => {
		if (button.disabled) return;
		button.disabled = true;
		showSubmitLoadingState(button);
	});
});

document.querySelectorAll('[data-loading-link]').forEach((link) => {
	let isLoading = false;
	link.addEventListener('click', (event) => {
		if (isLoading) {
			event.preventDefault();
			return;
		}

		isLoading = true;
		link.setAttribute('aria-disabled', 'true');
		showSubmitLoadingState(link);
	});
});

document.querySelectorAll('[data-tc-guide]').forEach((guide) => {
	const panel = guide.querySelector('[data-tc-guide-panel]');
	const toggle = guide.querySelector('[data-tc-guide-toggle]');
	const close = guide.querySelector('[data-tc-guide-close]');
	const greetingWrap = guide.querySelector('[data-tc-guide-greeting-wrap]');
	const greeting = guide.querySelector('[data-tc-guide-greeting]');
	const greetingDismiss = guide.querySelector('[data-tc-guide-greeting-dismiss]');
	const greetingDismissUrl = greetingWrap?.dataset.tcGuideGreetingDismissUrl;
	const greetingCopy = guide.querySelector('[data-tc-guide-greeting-copy]');
	const greetingOptions = Array.from(guide.querySelectorAll('[data-tc-guide-greeting-option]'));
	const initialGreetingDelayMs = Number(greetingWrap?.dataset.tcGuideGreetingDelayMs || 0);
	const scrollLatest = guide.querySelector('[data-tc-guide-scroll-latest]');
	const status = guide.querySelector('[data-tc-guide-status]');
	const form = guide.querySelector('[data-tc-guide-form]');
	const input = guide.querySelector('[data-tc-guide-input]');
	const messages = guide.querySelector('[data-tc-guide-messages]');
	const send = guide.querySelector('[data-tc-guide-send]');
	const locale = guide.dataset.guideLanguage === 'fr' ? 'fr' : 'en';
	const idleStatus = locale === 'fr' ? 'Toujours là pour vous aider' : 'Always here to help you';
	const activeStatus = locale === 'fr' ? 'Je discute avec vous' : 'Chatting with you';
	const waitingStatus = locale === 'fr' ? 'Je cherche votre réponse...' : 'Finding your answer...';
	const greetings = [greetingCopy?.textContent.trim(), ...greetingOptions.map((option) => option.textContent.trim())]
		.filter(Boolean);
	let greetingAvailable = greetingWrap?.dataset.tcGuideGreetingVisible === 'true';
	let greetingRotationTimer;
	let greetingDismissTimer;

	guide.querySelectorAll('[data-tc-guide-avatar-image]').forEach((image) => {
		const revealImage = () => {
			image.classList.remove('opacity-0');
			image.classList.add('opacity-100');
		};

		image.addEventListener('load', revealImage, { once: true });

		if (image.complete && image.naturalWidth > 0) revealImage();
	});

	const setStatus = (message) => {
		if (status) status.textContent = message;
	};

	const isNearLatestMessage = () => !messages
		|| messages.scrollHeight - messages.clientHeight - messages.scrollTop <= 48;

	const updateScrollLatestButton = () => {
		if (!messages || !scrollLatest) return;

		const hasOlderMessages = messages.scrollHeight > messages.clientHeight + 8
			&& !isNearLatestMessage();

		scrollLatest.classList.toggle('hidden', !hasOlderMessages);
		scrollLatest.classList.toggle('grid', hasOlderMessages);
		scrollLatest.setAttribute('aria-hidden', String(!hasOlderMessages));
		scrollLatest.tabIndex = hasOlderMessages ? 0 : -1;
	};

	const scrollToLatestMessage = () => {
		messages?.scrollTo({ top: messages.scrollHeight, behavior: 'smooth' });
	};

	const showGreetingCycle = () => {
		if (!greeting || !greetingAvailable || panel?.classList.contains('hidden') !== true || !greetings.length) return;

		let greetingIndex = 0;
		const showNextGreeting = () => {
			if (panel?.classList.contains('hidden') !== true) return;

			if (greetingIndex >= greetings.length) {
				greetingRotationTimer = window.setTimeout(showGreetingCycle, 120000);
				return;
			}

			if (greetingCopy) greetingCopy.textContent = greetings[greetingIndex];
			greetingIndex += 1;
			greetingRotationTimer = window.setTimeout(showNextGreeting, 10000);
		};

		showNextGreeting();
	};

	const revealGreeting = () => {
		greetingAvailable = true;
		if (panel?.classList.contains('hidden') === true) {
			greetingWrap?.classList.remove('hidden');
			showGreetingCycle();
		}
	};

	const scheduleGreeting = (delayMs) => {
		window.clearTimeout(greetingDismissTimer);
		greetingAvailable = false;

		if (delayMs <= 0) {
			revealGreeting();
			return;
		}

		greetingDismissTimer = window.setTimeout(revealGreeting, delayMs);
	};

	if (!greetingAvailable) scheduleGreeting(initialGreetingDelayMs);

	const setOpen = (isOpen) => {
		panel?.classList.toggle('hidden', !isOpen);
		guide.dataset.guideOpen = String(isOpen);
		toggle?.setAttribute('aria-expanded', String(isOpen));
		if (isOpen) {
			window.clearTimeout(greetingRotationTimer);
			greetingWrap?.classList.add('hidden');
			setStatus(activeStatus);
			window.requestAnimationFrame(updateScrollLatestButton);
			input?.focus();
		} else {
			setStatus(idleStatus);
			if (greetingAvailable) {
				greetingWrap?.classList.remove('hidden');
				showGreetingCycle();
			}
		}
	};

	toggle?.addEventListener('click', () => setOpen(panel?.classList.contains('hidden') === true));
	greeting?.addEventListener('click', () => setOpen(true));
	greetingDismiss?.addEventListener('click', async () => {
		if (!greetingDismissUrl || greetingDismiss.disabled) return;

		window.clearTimeout(greetingRotationTimer);
		greetingDismiss.disabled = true;
		greetingWrap?.classList.add('hidden');

		try {
			const response = await fetch(greetingDismissUrl, {
				method: 'POST',
				headers: {
					'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
					Accept: 'application/json',
				},
			});

			if (!response.ok) {
				throw new Error(`TC Guide greeting dismissal failed with HTTP ${response.status}.`);
			}

			const result = await response.json();
			const delayMs = Number(result.delay_ms);

			if (!Number.isFinite(delayMs) || delayMs <= 0) {
				throw new Error('TC Guide greeting dismissal returned an invalid cooldown.');
			}

			greetingWrap.dataset.tcGuideGreetingVisible = 'false';
			greetingWrap.dataset.tcGuideGreetingDelayMs = String(delayMs);
			scheduleGreeting(delayMs);
			toggle?.focus();
		} catch (error) {
			greetingWrap?.classList.remove('hidden');
			console.error('Unable to save the TC Guide greeting dismissal.', error);
		} finally {
			greetingDismiss.disabled = false;
		}
	});
	close?.addEventListener('click', () => setOpen(false));
	messages?.addEventListener('scroll', updateScrollLatestButton, { passive: true });
	scrollLatest?.addEventListener('click', scrollToLatestMessage);
	updateScrollLatestButton();
	if (greetingAvailable) showGreetingCycle();

	form?.addEventListener('submit', async (event) => {
		event.preventDefault();
		const message = input?.value.trim();
		if (!message || send?.disabled) return;

		const userMessage = document.createElement('p');
		userMessage.className = 'ml-auto mt-2 w-fit max-w-[15rem] break-words whitespace-pre-wrap rounded-2xl rounded-br-sm bg-[#6259d9] px-3 py-2 text-[13px] leading-5 text-white';
		userMessage.textContent = message;
		messages?.appendChild(userMessage);
		input.value = '';
		scrollToLatestMessage();
		send.disabled = true;
		send.classList.add('cursor-wait', 'opacity-80');
		setStatus(waitingStatus);

		const waiting = document.createElement('div');
		waiting.className = 'mt-2 flex w-fit items-center gap-1.5 rounded-2xl rounded-tl-sm bg-white px-3 py-2 shadow-sm';
		waiting.setAttribute('role', 'status');
		waiting.setAttribute('aria-label', locale === 'fr' ? 'TC Guide rédige une réponse' : 'TC Guide is typing');
		for (let index = 0; index < 3; index += 1) {
			const dot = document.createElement('span');
			dot.className = 'tc-guide-typing-dot h-2 w-2 rounded-full bg-[#6259d9]';
			dot.setAttribute('aria-hidden', 'true');
			waiting.appendChild(dot);
		}
		messages?.appendChild(waiting);
		scrollToLatestMessage();

		try {
			const response = await fetch('/api/guide/ask', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'Accept': 'application/json',
					'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
				},
				body: JSON.stringify({
					message,
					lang: locale,
					page: window.location.pathname,
				}),
			});
			const data = await response.json();
			const shouldFollowLatest = isNearLatestMessage();
			waiting.remove();

			const answer = document.createElement('div');
			answer.className = 'mt-2 flex max-w-[16rem] items-start gap-1.5';
			const answerAvatar = document.createElement('img');
			answerAvatar.src = '/images/tc-guide-bot.jpeg';
			answerAvatar.alt = '';
			answerAvatar.className = 'mt-1 h-7 w-7 shrink-0 rounded-full object-cover';
			answer.appendChild(answerAvatar);
			const answerBubble = document.createElement('div');
			answerBubble.className = 'rounded-2xl rounded-tl-sm border border-[#dbe3e5] bg-white px-3 py-2.5 shadow-sm';
			const text = document.createElement('p');
			text.className = 'whitespace-pre-wrap text-[13px] leading-5 text-[#173042]';
			text.textContent = data.answer || (locale === 'fr'
				? 'Le guide est temporairement indisponible.'
				: 'The guide is temporarily unavailable.');
			answerBubble.appendChild(text);

			if (Array.isArray(data.sources) && data.sources.length > 0) {
				const sources = document.createElement('div');
				sources.className = 'mt-3 flex flex-col gap-1';
				data.sources.forEach((source) => {
					if (!source?.url || !source?.title) return;
					const link = document.createElement('a');
					try {
						const sourceUrl = new URL(source.url, window.location.origin);
						if (!['http:', 'https:'].includes(sourceUrl.protocol)) return;
						link.href = sourceUrl.toString();
					} catch (error) {
						return;
					}
					link.textContent = source.title;
					link.className = 'text-[11px] font-bold text-[#e76f51] underline underline-offset-2';
					sources.appendChild(link);
				});
				answerBubble.appendChild(sources);
			}
			answer.appendChild(answerBubble);

			messages?.appendChild(answer);
			if (shouldFollowLatest) scrollToLatestMessage();
		} catch (error) {
			const shouldFollowLatest = isNearLatestMessage();
			waiting.remove();
			const errorMessage = document.createElement('p');
			errorMessage.className = 'mt-2 max-w-[15rem] rounded-2xl rounded-tl-sm bg-[#fff1ed] px-3 py-2.5 text-[13px] leading-5 text-[#173042]';
			errorMessage.textContent = locale === 'fr'
				? 'Le guide est temporairement indisponible. Veuillez réessayer.'
				: 'The guide is temporarily unavailable. Please try again.';
			messages?.appendChild(errorMessage);
			if (shouldFollowLatest) scrollToLatestMessage();
		} finally {
			send.disabled = false;
			send.classList.remove('cursor-wait', 'opacity-80');
			setStatus(activeStatus);
			updateScrollLatestButton();
			input?.focus();
		}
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
		const favoriteUrl = toggle.dataset.favoriteUrl || toggle.closest('[data-favorite-url]')?.dataset.favoriteUrl;
		if (!favoriteUrl) throw new Error('Favorite endpoint is missing');
		const response = await fetch(favoriteUrl, {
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
		const mobileView = document.querySelector('[data-discover-mobile-search]');
		const mobileInput = mobileView?.querySelector('[data-mobile-search-input]');
		const recentSection = mobileView?.querySelector('[data-mobile-recent-searches]');
		const recentList = mobileView?.querySelector('[data-mobile-recent-list]');
		const recentEmpty = mobileView?.querySelector('[data-mobile-recent-empty]');
		const clearRecentButton = mobileView?.querySelector('[data-mobile-search-clear-all]');
		const mobileResults = mobileView?.querySelector('[data-mobile-search-results]');
		const filterBars = [
			discoverPage.querySelector('[data-search-filter-bar="discover"]'),
			mobileView?.querySelector('[data-mobile-search-filters]'),
		].filter(Boolean);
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
		let searchType = form.querySelector('[data-search-type-input]')?.value || 'all';

		const showSearchFilters = (show) => {
			filterBars.forEach((filterBar) => filterBar.classList.toggle('hidden', !show));
		};

		const updateSearchFilters = () => {
			filterBars.forEach((filterBar) => {
				filterBar.querySelectorAll('[data-search-filter]').forEach((button) => {
					const selected = button.dataset.searchFilter === searchType;
					button.setAttribute('aria-pressed', String(selected));
					if (filterBar.matches('[data-mobile-search-filters]')) {
						button.classList.toggle('border-[#e76f51]', selected);
						button.classList.toggle('border-transparent', !selected);
						button.classList.toggle('font-semibold', selected);
						button.classList.toggle('font-medium', !selected);
						button.classList.toggle('text-[#173042]', selected);
						button.classList.toggle('text-[#607985]', !selected);
						button.classList.toggle('dark:text-white', selected);
						button.classList.toggle('dark:text-white/70', !selected);
						return;
					}

					button.classList.toggle('border-[#173042]', selected);
					button.classList.toggle('bg-[#173042]', selected);
					button.classList.toggle('text-white', selected);
					button.classList.toggle('border-[#dbe3e5]', !selected);
					button.classList.toggle('bg-white', !selected);
					button.classList.toggle('text-[#607985]', !selected);
				});
			});
		};

		filterBars.forEach((filterBar) => {
			filterBar.addEventListener('click', (event) => {
				const button = event.target instanceof Element
					? event.target.closest('[data-search-filter]')
					: null;
				if (!button || button.dataset.searchFilter === searchType) return;

				searchType = button.dataset.searchFilter;
				const typeInput = form.querySelector('[data-search-type-input]');
				if (typeInput) typeInput.value = searchType;
				updateSearchFilters();
				scheduleSearch(mobileView.classList.contains('hidden') ? input : mobileInput);
			});
		});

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

		const renderMobileMatches = (agencies, packages, query) => {
			mobileResults.replaceChildren();
			if (agencies.length === 0 && packages.length === 0) {
				setMobileMessage(form.dataset.searchNoResults.replace(':query', query));
				return;
			}

			const renderGroup = (label, items, type) => {
				if (items.length === 0) return null;

				const section = document.createElement('section');
				section.className = 'grid gap-1';
				const heading = document.createElement('h2');
				heading.className = 'py-2 text-xs font-bold uppercase tracking-wide text-[#607985] dark:text-white/70';
				heading.textContent = label;
				section.append(heading);

				const list = document.createElement('ul');
				list.className = 'grid';
				items.forEach((itemData) => {
					const item = document.createElement('li');
					const link = document.createElement('a');
					link.href = itemData.url;
					link.dataset.searchResult = '';
					link.className = 'flex items-center gap-3 border-b border-[#e4e9e7] py-3 dark:border-white/15';

					const imageFrame = document.createElement('span');
					imageFrame.className = 'flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden bg-[#f1f6f4] text-sm font-bold text-[#173042] dark:bg-white/10 dark:text-white';
					if (type === 'agencies') imageFrame.classList.add('rounded-full');
					if (itemData.image_url) {
						const image = document.createElement('img');
						image.src = itemData.image_url;
						image.alt = '';
						image.loading = 'lazy';
						image.className = 'h-full w-full object-cover';
						image.addEventListener('error', () => {
							image.replaceWith(document.createTextNode(itemData.name.trim().slice(0, 2).toUpperCase()));
						}, { once: true });
						imageFrame.append(image);
					} else {
						imageFrame.textContent = itemData.name.trim().slice(0, 2).toUpperCase();
					}

					const details = document.createElement('span');
					details.className = 'grid min-w-0 flex-1 gap-1';
					const name = document.createElement('span');
					name.className = 'truncate text-[15px] leading-5 font-semibold text-[#173042] dark:text-white';
					name.textContent = itemData.name;
					details.append(name);

					const services = Array.isArray(itemData.services) ? itemData.services : [];
					const serviceSummary = services.length > 0
						? `${services.slice(0, 3).join(' · ')}${services.length > 3 ? ` +${services.length - 3}` : ''}`
						: itemData.category || itemData.service;
					const metadata = type === 'packages'
						? [itemData.destination, itemData.agency]
						: [itemData.location, serviceSummary];
					const description = document.createElement('span');
					description.className = 'truncate text-[13px] leading-4 text-[#607985] dark:text-white/70';
					description.textContent = metadata.filter(Boolean).join(' · ');
					details.append(description);

					link.append(imageFrame, details);
					if (itemData.saved) {
						const saved = document.createElement('span');
						saved.className = 'shrink-0 text-xs font-semibold text-[#e76f51]';
						saved.textContent = '♥';
						saved.setAttribute('aria-label', form.dataset.savedLabel);
						link.append(saved);
					}
					item.append(link);
					list.append(item);
				});

				section.append(list);

				return section;
			};

			const groups = [
				renderGroup(form.dataset.filterPackages, packages, 'packages'),
				renderGroup(form.dataset.filterAgencies, agencies, 'agencies'),
			].filter(Boolean);
			mobileResults.replaceChildren(...groups);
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
			if (!Array.isArray(payload.agencies)
				|| !Array.isArray(payload.packages)
				|| typeof payload.count !== 'number'
				|| typeof payload.cards_html !== 'string') {
				throw new Error('Global search response was invalid.');
			}

			grid.innerHTML = payload.cards_html;
			heading.textContent = form.dataset.searchResults.replace(/:query|:count/g, (token) => (
				token === ':query' ? query : String(payload.count)
			));
			if (pagination) pagination.hidden = true;
			if (payload.count === 0) renderDesktopEmptyState(query);
			renderMobileMatches(payload.agencies, payload.packages, query);
		};

		const restoreOriginalResults = () => {
			grid.innerHTML = originalGrid;
			heading.textContent = originalHeading;
			if (pagination) pagination.hidden = originalPaginationHidden;
			showSearchFilters(false);
			mobileResults.replaceChildren();
			mobileResults.classList.add('hidden');
		};

		async function searchAgencies(query, revision) {
			activeRequest?.abort();
			const request = new AbortController();
			activeRequest = request;
			const url = new URL(form.dataset.searchUrl, window.location.origin);
			url.searchParams.set('search', query);
			url.searchParams.set('type', searchType);
			mobileResults.replaceChildren();
			setMobileMessage(form.dataset.searchLoading);

			try {
				const response = await fetch(url, {
					headers: { Accept: 'application/json' },
					signal: request.signal,
				});
				if (!response.ok) throw new Error('Global search request failed.');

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
			searchType = 'all';
			const typeInput = form.querySelector('[data-search-type-input]');
			if (typeInput) typeInput.value = searchType;
			updateSearchFilters();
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

			showSearchFilters(true);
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
			const result = event.target instanceof Element ? event.target.closest('[data-search-result]') : null;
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

	const mobileView = document.querySelector('[data-discover-mobile-search]');
	const mobileInput = mobileView?.querySelector('[data-mobile-search-input]');
	const mobileFilters = mobileView?.querySelector('[data-mobile-search-filters]');
	const recentSection = mobileView?.querySelector('[data-mobile-recent-searches]');
	const recentList = mobileView?.querySelector('[data-mobile-recent-list]');
	const recentEmpty = mobileView?.querySelector('[data-mobile-recent-empty]');
	const clearRecentButton = mobileView?.querySelector('[data-mobile-search-clear-all]');
	const mobileResults = mobileView?.querySelector('[data-mobile-search-results]');
	const mobileBreakpoint = window.matchMedia('(max-width: 768px)');
	const recentStorageKey = 'travelconnect:recent-agency-searches';
	let previousBodyOverflow = '';

	const panel = document.createElement('div');
	panel.className = 'absolute left-0 right-0 top-full z-50 mt-2 hidden border border-[#dbe3e5] bg-white shadow-xl';
	const filters = document.createElement('div');
	filters.className = 'hidden flex flex-wrap gap-2 border-b border-[#e4e9e7] p-2';
	filters.setAttribute('role', 'group');
	filters.setAttribute('aria-label', form.dataset.filterLabel);
	const results = document.createElement('div');
	results.id = input.getAttribute('aria-controls');
	results.className = 'max-h-[min(70vh,28rem)] overflow-y-auto p-2';
	results.setAttribute('role', 'region');
	results.setAttribute('aria-live', 'polite');
	results.dataset.agencySearchResults = '';
	panel.append(filters, results);
	form.append(panel);

	let debounceTimer = null;
	let activeRequest = null;
	let searchRevision = 0;
	let searchType = form.querySelector('[data-search-type-input]')?.value || 'all';

	const updateMobileFilters = () => {
		mobileFilters?.querySelectorAll('[data-search-filter]').forEach((button) => {
			const selected = button.dataset.searchFilter === searchType;
			button.setAttribute('aria-pressed', String(selected));
			button.classList.toggle('border-[#e76f51]', selected);
			button.classList.toggle('border-transparent', !selected);
			button.classList.toggle('font-semibold', selected);
			button.classList.toggle('font-medium', !selected);
			button.classList.toggle('text-[#173042]', selected);
			button.classList.toggle('text-[#607985]', !selected);
			button.classList.toggle('dark:text-white', selected);
			button.classList.toggle('dark:text-white/70', !selected);
		});
	};

	const renderFilters = () => {
		filters.replaceChildren();
		[
			['all', form.dataset.filterAll],
			['agencies', form.dataset.filterAgencies],
			['packages', form.dataset.filterPackages],
		].forEach(([type, label]) => {
			const button = document.createElement('button');
			button.type = 'button';
			button.dataset.searchFilter = type;
			button.setAttribute('aria-pressed', String(type === searchType));
			button.className = 'border px-3 py-1.5 text-xs font-semibold';
			button.classList.toggle('border-[#173042]', type === searchType);
			button.classList.toggle('bg-[#173042]', type === searchType);
			button.classList.toggle('text-white', type === searchType);
			button.classList.toggle('border-[#dbe3e5]', type !== searchType);
			button.classList.toggle('bg-white', type !== searchType);
			button.classList.toggle('text-[#607985]', type !== searchType);
			button.textContent = label;
			button.addEventListener('click', () => {
				if (searchType === type) return;
				searchType = type;
				const typeInput = form.querySelector('[data-search-type-input]');
				if (typeInput) typeInput.value = type;
				renderFilters();
				scheduleSearch();
			});
			filters.append(button);
		});
		updateMobileFilters();
	};

	renderFilters();

	const mobileSearchIsOpen = () => mobileView && !mobileView.classList.contains('hidden');

	const setMobileMessage = (message, isError = false) => {
		if (!mobileResults) return;
		const status = document.createElement('p');
		status.className = 'py-4 text-sm ' + (isError ? 'text-[#b42318]' : 'text-[#607985] dark:text-white/70');
		status.setAttribute('role', isError ? 'alert' : 'status');
		status.textContent = message;
		mobileResults.replaceChildren(status);
		mobileResults.classList.remove('hidden');
		recentSection?.classList.add('hidden');
	};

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
		if (!recentList) return;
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
				scheduleSearch();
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
		const recentSearches = readRecentSearches()
			.filter((item) => item.toLocaleLowerCase() !== search.toLocaleLowerCase());
		writeRecentSearches([search, ...recentSearches].slice(0, 8));
	};

	const renderMobileMatches = (agencies, packages, query) => {
		if (!mobileResults) return;
		mobileResults.replaceChildren();
		if (agencies.length === 0 && packages.length === 0) {
			setMobileMessage(form.dataset.searchNoResults.replace(':query', query));
			return;
		}

		const renderGroup = (label, items, type) => {
			if (items.length === 0) return null;

			const section = document.createElement('section');
			section.className = 'grid gap-1';
			const heading = document.createElement('h2');
			heading.className = 'py-2 text-xs font-bold uppercase tracking-wide text-[#607985] dark:text-white/70';
			heading.textContent = label;
			section.append(heading);

			const list = document.createElement('ul');
			list.className = 'grid';
			items.forEach((itemData) => {
				const item = document.createElement('li');
				const link = document.createElement('a');
				link.href = itemData.url;
				link.dataset.searchResult = '';
				link.className = 'flex items-center gap-3 border-b border-[#e4e9e7] py-3 dark:border-white/15';

				const imageFrame = document.createElement('span');
				imageFrame.className = 'flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden bg-[#f1f6f4] text-sm font-bold text-[#173042] dark:bg-white/10 dark:text-white';
				if (type === 'agencies') imageFrame.classList.add('rounded-full');
				if (itemData.image_url) {
					const image = document.createElement('img');
					image.src = itemData.image_url;
					image.alt = '';
					image.loading = 'lazy';
					image.className = 'h-full w-full object-cover';
					image.addEventListener('error', () => {
						image.replaceWith(document.createTextNode(itemData.name.trim().slice(0, 2).toUpperCase()));
					}, { once: true });
					imageFrame.append(image);
				} else {
					imageFrame.textContent = itemData.name.trim().slice(0, 2).toUpperCase();
				}

				const details = document.createElement('span');
				details.className = 'grid min-w-0 flex-1 gap-1';
				const name = document.createElement('span');
				name.className = 'truncate text-[15px] leading-5 font-semibold text-[#173042] dark:text-white';
				name.textContent = itemData.name;
				details.append(name);

				const services = Array.isArray(itemData.services) ? itemData.services : [];
				const serviceSummary = services.length > 0
					? `${services.slice(0, 3).join(' · ')}${services.length > 3 ? ` +${services.length - 3}` : ''}`
					: itemData.category || itemData.service;
				const metadata = type === 'packages'
					? [itemData.destination, itemData.agency]
					: [itemData.location, serviceSummary];
				const description = document.createElement('span');
				description.className = 'truncate text-[13px] leading-4 text-[#607985] dark:text-white/70';
				description.textContent = metadata.filter(Boolean).join(' · ');
				details.append(description);

				link.append(imageFrame, details);
				if (itemData.saved) {
					const saved = document.createElement('span');
					saved.className = 'shrink-0 text-xs font-semibold text-[#e76f51]';
					saved.textContent = '♥';
					saved.setAttribute('aria-label', form.dataset.savedLabel);
					link.append(saved);
				}
				item.append(link);
				list.append(item);
			});

			section.append(list);
			return section;
		};

		const groups = [
			renderGroup(form.dataset.filterPackages, packages, 'packages'),
			renderGroup(form.dataset.filterAgencies, agencies, 'agencies'),
		].filter(Boolean);
		mobileResults.replaceChildren(...groups);
		mobileResults.classList.remove('hidden');
		recentSection?.classList.add('hidden');
	};

	const openMobileSearch = () => {
		if (!mobileView || !mobileInput || !mobileBreakpoint.matches) return;
		mobileInput.value = input.value;
		previousBodyOverflow = document.body.style.overflow;
		document.body.style.overflow = 'hidden';
		mobileView.classList.remove('hidden');
		mobileView.classList.add('flex');
		mobileView.setAttribute('aria-hidden', 'false');
		if (mobileInput.value.trim()) {
			recentSection?.classList.add('hidden');
			scheduleSearch();
		} else {
			mobileResults?.replaceChildren();
			mobileResults?.classList.add('hidden');
			mobileFilters?.classList.add('hidden');
			recentSection?.classList.remove('hidden');
			renderRecentSearches();
		}
		mobileInput.focus({ preventScroll: true });
	};

	const closeMobileSearch = () => {
		if (!mobileView) return;
		mobileView.classList.remove('flex');
		mobileView.classList.add('hidden');
		mobileView.setAttribute('aria-hidden', 'true');
		document.body.style.overflow = previousBodyOverflow;
		if (mobileInput) input.value = mobileInput.value;
		closeResults();
	};

	mobileFilters?.addEventListener('click', (event) => {
		const button = event.target instanceof Element
			? event.target.closest('[data-search-filter]')
			: null;
		if (!button || button.dataset.searchFilter === searchType) return;
		searchType = button.dataset.searchFilter;
		const typeInput = form.querySelector('[data-search-type-input]');
		if (typeInput) typeInput.value = searchType;
		renderFilters();
		scheduleSearch();
	});

	mobileInput?.addEventListener('input', () => {
		input.value = mobileInput.value;
		scheduleSearch();
	});
	mobileView?.querySelector('[data-mobile-search-close]')?.addEventListener('click', closeMobileSearch);
	clearRecentButton?.addEventListener('click', () => {
		writeRecentSearches([]);
		renderRecentSearches();
	});
	mobileResults?.addEventListener('click', (event) => {
		const result = event.target instanceof Element ? event.target.closest('[data-search-result]') : null;
		if (result && mobileInput?.value.trim()) saveRecentSearch(mobileInput.value.trim());
	});
	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && mobileSearchIsOpen()) closeMobileSearch();
	});
	mobileBreakpoint.addEventListener('change', (event) => {
		if (!event.matches && mobileSearchIsOpen()) closeMobileSearch();
	});

	const closeResults = () => {
		panel.classList.add('hidden');
		input.setAttribute('aria-expanded', 'false');
	};

	const showMessage = (message, isError = false) => {
		const status = document.createElement('p');
		status.className = 'px-3 py-3 text-sm ' + (isError ? 'text-[#b42318]' : 'text-[#607985]');
		status.setAttribute('role', isError ? 'alert' : 'status');
		status.textContent = message;
		results.replaceChildren(status);
		panel.classList.remove('hidden');
		input.setAttribute('aria-expanded', 'true');
		if (mobileSearchIsOpen()) setMobileMessage(message, isError);
	};

	const showResults = (payload) => {
		results.replaceChildren();
		filters.classList.remove('hidden');
		if (payload.agencies.length === 0 && payload.packages.length === 0) {
			showMessage(form.dataset.searchEmpty);
			if (mobileSearchIsOpen()) {
				setMobileMessage(form.dataset.searchNoResults.replace(':query', input.value.trim()));
			}
			return;
		}

		const renderGroup = (label, items, type) => {
			if (items.length === 0) return;

			const section = document.createElement('section');
			section.className = 'grid gap-1';
			const heading = document.createElement('h2');
			heading.className = 'px-3 py-2 text-xs font-bold uppercase tracking-wide text-[#607985]';
			heading.textContent = label;
			section.append(heading);

			items.forEach((itemData) => {
				const link = document.createElement('a');
				link.href = itemData.url;
				link.className = 'flex items-center gap-3 border-b border-[#e4e9e7] px-3 py-3 last:border-b-0 hover:bg-[#f7f8f6] focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#e76f51]';

				const imageFrame = document.createElement('span');
				imageFrame.className = 'flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden bg-[#f1f6f4] text-sm font-bold text-[#173042]';
				if (itemData.image_url) {
					const image = document.createElement('img');
					image.src = itemData.image_url;
					image.alt = '';
					image.loading = 'lazy';
					image.className = 'h-full w-full object-cover';
					image.addEventListener('error', () => {
						image.replaceWith(document.createTextNode(itemData.name.trim().slice(0, 2).toUpperCase()));
					}, { once: true });
					imageFrame.append(image);
				} else {
					imageFrame.textContent = itemData.name.trim().slice(0, 2).toUpperCase();
				}
				link.append(imageFrame);

				const details = document.createElement('span');
				details.className = 'grid min-w-0 flex-1 gap-1';
				const name = document.createElement('span');
				name.className = 'truncate text-sm font-bold text-[#173042]';
				name.textContent = itemData.name;
				details.append(name);

				const metadata = type === 'packages'
					? [itemData.destination, itemData.agency]
					: [itemData.destinations.join(', '), itemData.service, itemData.location];
				if (metadata.filter(Boolean).length > 0) {
					const description = document.createElement('span');
					description.className = 'truncate text-xs text-[#607985]';
					description.textContent = metadata.filter(Boolean).join(' · ');
					details.append(description);
				}

				if (itemData.rating) {
					const rating = document.createElement('span');
					rating.className = 'text-xs font-semibold text-[#607985]';
					rating.textContent = '★ ' + itemData.rating + ' · ' + itemData.review_count;
					details.append(rating);
				}

				link.append(details);
				if (itemData.saved) {
					const saved = document.createElement('span');
					saved.className = 'shrink-0 text-xs font-semibold text-[#e76f51]';
					saved.textContent = '♥';
					saved.setAttribute('aria-label', form.dataset.savedLabel);
					link.append(saved);
				}
				section.append(link);
			});

			results.append(section);
		};

		renderGroup(form.dataset.filterPackages, payload.packages, 'packages');
		renderGroup(form.dataset.filterAgencies, payload.agencies, 'agencies');
		panel.classList.remove('hidden');
		input.setAttribute('aria-expanded', 'true');
		if (mobileSearchIsOpen()) {
			renderMobileMatches(payload.agencies, payload.packages, input.value.trim());
		}
	};

	const searchResults = async (revision) => {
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
		url.searchParams.set('type', searchType);
		showMessage(form.dataset.searchLoading);

		try {
			const response = await fetch(url, {
				headers: { Accept: 'application/json' },
				signal: request.signal,
			});
			if (!response.ok) throw new Error('Agency search request failed.');

			const payload = await response.json();
			if (!Array.isArray(payload.agencies) || !Array.isArray(payload.packages)) {
				throw new Error('Global search response was invalid.');
			}
			if (revision !== searchRevision) return;
			showResults(payload);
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
			if (mobileSearchIsOpen()) {
				if (input.value.trim() === '') {
					mobileResults?.replaceChildren();
					mobileResults?.classList.add('hidden');
					mobileFilters?.classList.add('hidden');
					recentSection?.classList.remove('hidden');
					renderRecentSearches();
				} else {
					recentSection?.classList.add('hidden');
					mobileFilters?.classList.remove('hidden');
					setMobileMessage(form.dataset.searchPrompt);
				}
			}
			return;
		}

		showMessage(form.dataset.searchLoading);
		filters.classList.remove('hidden');
		if (mobileSearchIsOpen()) mobileFilters?.classList.remove('hidden');
		debounceTimer = window.setTimeout(() => searchResults(revision), 220);
	};

	input.addEventListener('input', scheduleSearch);
	input.addEventListener('focus', () => {
		if (mobileBreakpoint.matches && mobileView) {
			input.blur();
			openMobileSearch();
			return;
		}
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

const updateSettingsTablistOrientation = (tablist) => {
	tablist.setAttribute('aria-orientation', window.matchMedia('(min-width: 1024px)').matches ? 'vertical' : 'horizontal');
};

const activateSettingsTab = (settings, activeTab) => {
	const tabs = Array.from(settings.querySelectorAll('[data-settings-tab]'));
	const panels = Array.from(settings.querySelectorAll('[data-settings-panel]'));

	tabs.forEach((tab) => {
		const isActive = tab === activeTab;
		tab.setAttribute('aria-selected', String(isActive));
		tab.tabIndex = isActive ? 0 : -1;
		tab.classList.toggle('border-[#e76f51]', isActive);
		tab.classList.toggle('text-[#173042]', isActive);
		tab.classList.toggle('border-transparent', !isActive);
		tab.classList.toggle('text-[#607985]', !isActive);
	});

	panels.forEach((panel) => {
		const isActive = panel.dataset.settingsPanel === activeTab.dataset.settingsTab;
		panel.classList.toggle('hidden', !isActive);
	});
};

document.addEventListener('click', (event) => {
	if (!(event.target instanceof Element)) return;
	const activeTab = event.target.closest('[data-settings-tab]');
	const settings = activeTab?.closest('[data-account-settings]');
	const tablist = settings?.querySelector('[data-settings-tablist]');
	if (!activeTab || !settings || !tablist) return;

	updateSettingsTablistOrientation(tablist);
	activateSettingsTab(settings, activeTab);
});

document.addEventListener('keydown', (event) => {
	if (!(event.target instanceof Element)) return;
	const tab = event.target.closest('[data-settings-tab]');
	const settings = tab?.closest('[data-account-settings]');
	const tablist = settings?.querySelector('[data-settings-tablist]');
	if (!tab || !settings || !tablist) return;

	updateSettingsTablistOrientation(tablist);
	const tabs = Array.from(settings.querySelectorAll('[data-settings-tab]'));
	const currentIndex = tabs.indexOf(tab);
	const isVertical = tablist.getAttribute('aria-orientation') === 'vertical';
	let nextIndex = currentIndex;

	if (event.key === 'Home') {
		nextIndex = 0;
	} else if (event.key === 'End') {
		nextIndex = tabs.length - 1;
	} else if (isVertical && event.key === 'ArrowDown') {
		nextIndex = (currentIndex + 1) % tabs.length;
	} else if (isVertical && event.key === 'ArrowUp') {
		nextIndex = (currentIndex - 1 + tabs.length) % tabs.length;
	} else if (!isVertical && event.key === 'ArrowRight') {
		nextIndex = (currentIndex + 1) % tabs.length;
	} else if (!isVertical && event.key === 'ArrowLeft') {
		nextIndex = (currentIndex - 1 + tabs.length) % tabs.length;
	} else {
		return;
	}

	event.preventDefault();
	const nextTab = tabs[nextIndex];
	activateSettingsTab(settings, nextTab);
	nextTab.focus();
});

const updateSettingsTablistOrientations = () => {
	document.querySelectorAll('[data-settings-tablist]').forEach(updateSettingsTablistOrientation);
};

updateSettingsTablistOrientations();
window.addEventListener('resize', updateSettingsTablistOrientations);

document.querySelectorAll('[data-phone-country]').forEach((countrySelect) => {
	const numberInput = document.querySelector('[data-phone-number]');
	const countryFlag = document.querySelector('[data-phone-country-flag]');
	const dialCode = document.querySelector('[data-phone-country-dial]');
	if (!numberInput || !countryFlag || !dialCode) return;

	const flagForCountry = (countryCode) => Array.from(countryCode.toUpperCase())
		.map((character) => String.fromCodePoint(character.charCodeAt(0) + 127397))
		.join('');

	const updatePhoneCountry = () => {
		const selectedOption = countrySelect.selectedOptions[0];
		if (!selectedOption) return;

		countryFlag.textContent = flagForCountry(selectedOption.value);
		dialCode.textContent = selectedOption.dataset.dialCode;
		numberInput.placeholder = numberInput.dataset.phoneExampleTemplate
			.replace('__EXAMPLE__', selectedOption.dataset.phoneExample);
		selectedOption.parentElement.querySelectorAll('option').forEach((option) => {
			option.textContent = `${flagForCountry(option.value)} ${option.dataset.countryName} (${option.dataset.dialCode})`;
		});
	};

	countrySelect.addEventListener('change', () => {
		updatePhoneCountry();
	});
	numberInput.addEventListener('input', () => {
		numberInput.value = numberInput.value.replace(/\D/g, '').slice(0, 30);
	});
	updatePhoneCountry();
});
