/*
 * Tangnest Thinking Quest — "Add Thinking Quest Chapter" button in Tutor LMS's course builder.
 * Plain JS, no build step. Tutor has no public slot for editor buttons, so this watches the
 * page and adds the button to the lesson modal's own editor only (the modal holding Tutor's
 * data-testid="save-lesson" button), after "Add H5P Content" or "Add Media".
 *
 * Diagnostics (0.2.2): <html data-tq-editor-button="loaded|no-modal|no-editor|placed"> shows the
 * last state. Add ?tq_debug=1 to the builder URL to log each step to the browser console.
 * Nothing is sent anywhere.
 */
(function () {
	'use strict';

	var root = document.documentElement;
	var DEBUG = /[?&]tq_debug=1(?:&|$)/.test(window.location.search);
	var lastLogged = '';

	function state(value, detail) {
		root.setAttribute('data-tq-editor-button', value);
		if (DEBUG && window.console) {
			var line = value + (detail ? ' — ' + detail : '');
			if (line !== lastLogged) {
				lastLogged = line;
				window.console.info('[Thinking Quest] editor button: ' + line);
			}
		}
	}

	var cfg = window.tqLessonEditor;
	if (!cfg || !cfg.chapters || !cfg.chapters.length) {
		state('no-config', 'window.tqLessonEditor missing or no chapters');
		return;
	}
	state('loaded', cfg.chapters.length + ' chapter(s)');

	var BUTTON_CLASS = 'tq-add-chapter-button';
	var LESSON_MODAL_MARKER = '[data-testid="save-lesson"]';

	function isVisible(el) {
		return !!(el && el.getClientRects && el.getClientRects().length);
	}

	/** Number of ancestors shared by two nodes (higher = closer together). */
	function sharedDepth(a, b) {
		var chain = [];
		for (var n = a; n; n = n.parentNode) {
			chain.push(n);
		}
		for (var m = b; m; m = m.parentNode) {
			var index = chain.indexOf(m);
			if (index !== -1) {
				return chain.length - index;
			}
		}
		return 0;
	}

	/**
	 * The lesson modal's editor for one "save lesson" button: walk up until a container holds
	 * a visible editor, then take the visible editor closest to the save button.
	 */
	function lessonEditorFor(marker) {
		var node = marker.parentElement;
		for (var depth = 0; node && depth < 40; depth++) {
			var wraps = Array.prototype.filter.call(node.querySelectorAll('.wp-editor-wrap'), isVisible);
			if (wraps.length) {
				wraps.sort(function (x, y) {
					return sharedDepth(marker, y) - sharedDepth(marker, x);
				});
				return { modal: node, wrap: wraps[0] };
			}
			node = node.parentElement;
		}
		return null;
	}

	function textareaOf(wrap) {
		return wrap.querySelector('textarea.wp-editor-area') || wrap.querySelector('textarea');
	}

	function insertIntoTextarea(textarea, text) {
		var start = typeof textarea.selectionStart === 'number' ? textarea.selectionStart : textarea.value.length;
		var end = typeof textarea.selectionEnd === 'number' ? textarea.selectionEnd : start;
		var before = textarea.value.slice(0, start);
		var after = textarea.value.slice(end);
		var prefix = before && !/\n$/.test(before) ? '\n' : '';
		textarea.value = before + prefix + text + '\n' + after;
		// Tutor listens to input and change on this textarea.
		textarea.dispatchEvent(new Event('input', { bubbles: true }));
		textarea.dispatchEvent(new Event('change', { bubbles: true }));
	}

	function insert(button, shortcode) {
		var wrap = button.tqWrap && button.tqWrap.isConnected ? button.tqWrap : button.closest('.wp-editor-wrap');
		var textarea = wrap ? textareaOf(wrap) : null;
		if (!textarea) {
			state('no-editor', 'editor gone at click time');
			window.alert(cfg.i18n.noEditor);
			return;
		}
		var editor = window.tinymce && textarea.id ? window.tinymce.get(textarea.id) : null;
		var visual = wrap.classList.contains('tmce-active') && editor && !editor.isHidden();
		if (visual) {
			// Own paragraph, straight quotes and plain spaces.
			editor.focus();
			editor.insertContent('<p>' + shortcode + '</p>');
			editor.fire('change'); // Tutor saves the editor content on change/keyup/paste.
		} else {
			insertIntoTextarea(textarea, shortcode);
		}
		button.setAttribute('title', cfg.i18n.inserted);
		if (DEBUG && window.console) {
			window.console.info('[Thinking Quest] inserted into #' + textarea.id + (visual ? ' (visual)' : ' (text)'));
		}
	}

	function closeMenus() {
		var menus = document.querySelectorAll('.tq-chapter-menu');
		for (var i = 0; i < menus.length; i++) {
			menus[i].parentNode.removeChild(menus[i]);
		}
	}

	function openMenu(button) {
		closeMenus();
		var menu = document.createElement('div');
		menu.className = 'tq-chapter-menu';
		menu.setAttribute('role', 'menu');
		menu.style.cssText = 'position:absolute;z-index:100000;margin-top:4px;padding:6px;background:#fff;border:1px solid #c3c4c7;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,.15);';
		var title = document.createElement('div');
		title.textContent = cfg.i18n.choose;
		title.style.cssText = 'font-weight:600;padding:4px 6px;';
		menu.appendChild(title);
		cfg.chapters.forEach(function (chapter) {
			var item = document.createElement('button');
			item.type = 'button';
			item.setAttribute('role', 'menuitem');
			item.textContent = chapter.title;
			item.style.cssText = 'display:block;width:100%;text-align:left;padding:6px 8px;border:0;background:none;cursor:pointer;';
			item.addEventListener('click', function (event) {
				event.preventDefault();
				event.stopPropagation();
				closeMenus();
				insert(button, chapter.shortcode);
			});
			menu.appendChild(item);
		});
		button.insertAdjacentElement('afterend', menu);
	}

	function makeButton(wrap) {
		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'button ' + BUTTON_CLASS;
		button.textContent = cfg.i18n.button;
		button.style.marginLeft = '6px';
		button.tqWrap = wrap;
		button.addEventListener('click', function (event) {
			event.preventDefault();
			event.stopPropagation();
			if (cfg.chapters.length === 1) {
				insert(button, cfg.chapters[0].shortcode);
			} else {
				openMenu(button);
			}
		});
		return button;
	}

	/** Place one button for this lesson editor; returns true when a button is there. */
	function placeFor(found) {
		var wrap = found.wrap;
		var existing = found.modal.querySelectorAll('.' + BUTTON_CLASS);
		for (var i = 0; i < existing.length; i++) {
			if (existing[i].tqWrap === wrap && existing[i].isConnected) {
				return true; // Already placed for this editor.
			}
			// Left over from an editor Tutor re-created: remove it.
			existing[i].parentNode.removeChild(existing[i]);
		}

		var media = wrap.querySelector('.button.insert-media.add_media');
		var h5p = found.modal.querySelector('.add-h5p-content-button');
		var anchor = null;
		if (media) {
			// Tutor moves "Add H5P Content" right after "Add Media"; go after both.
			anchor = h5p && h5p.parentElement === media.parentElement ? h5p : media;
		} else if (h5p && isVisible(h5p)) {
			anchor = h5p;
		}
		if (!anchor) {
			state('no-editor', 'lesson editor has no "Add Media" or "Add H5P Content" button yet');
			return false;
		}
		anchor.insertAdjacentElement('afterend', makeButton(wrap));
		state('placed', 'next to ' + (anchor === media ? '"Add Media"' : '"Add H5P Content"') + ' of #' + (textareaOf(wrap) || {}).id);
		return true;
	}

	function place() {
		var markers = Array.prototype.filter.call(document.querySelectorAll(LESSON_MODAL_MARKER), isVisible);
		if (!markers.length) {
			if (root.getAttribute('data-tq-editor-button') !== 'loaded') {
				state('no-modal', 'no open lesson modal');
			}
			return;
		}
		for (var i = 0; i < markers.length; i++) {
			var found = lessonEditorFor(markers[i]);
			if (!found) {
				state('no-editor', 'lesson modal open, editor not found yet');
				continue;
			}
			placeFor(found);
		}
	}

	var scheduled = false;
	function schedule() {
		if (scheduled) {
			return;
		}
		scheduled = true;
		window.requestAnimationFrame(function () {
			scheduled = false;
			place();
		});
	}

	document.addEventListener('click', function (event) {
		if (!event.target.closest || !event.target.closest('.tq-chapter-menu, .' + BUTTON_CLASS)) {
			closeMenus();
		}
	});

	new MutationObserver(schedule).observe(root, { childList: true, subtree: true });
	schedule();
}());
