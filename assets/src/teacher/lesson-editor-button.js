/*
 * Tangnest Thinking Quest — "Add Thinking Quest Chapter" button in Tutor LMS's course builder.
 * Plain JS, no build step. Tutor has no public slot for editor buttons, so this watches the
 * page and adds the button inside the lesson modal only (the modal with Tutor's "save lesson"
 * button), next to "Add H5P Content" or "Add Media". If Tutor's markup changes, nothing appears.
 */
(function () {
	'use strict';

	var cfg = window.tqLessonEditor;
	if (!cfg || !cfg.chapters || !cfg.chapters.length) {
		return;
	}

	var BUTTON_CLASS = 'tq-add-chapter-button';
	var LESSON_MODAL_MARKER = '[data-testid="save-lesson"]';

	function lessonModalOf(el) {
		var node = el;
		for (var depth = 0; node && depth < 40; depth++) {
			if (node.querySelector && node.querySelector(LESSON_MODAL_MARKER)) {
				return node;
			}
			node = node.parentElement;
		}
		return null;
	}

	function editorTarget(button) {
		var wrap = button.closest('.wp-editor-wrap');
		if (!wrap) {
			var modal = lessonModalOf(button);
			wrap = modal ? modal.querySelector('.wp-editor-wrap') : null;
		}
		if (!wrap) {
			return null;
		}
		var textarea = wrap.querySelector('textarea.wp-editor-area') || wrap.querySelector('textarea');
		if (!textarea) {
			return null;
		}
		var editor = window.tinymce && textarea.id ? window.tinymce.get(textarea.id) : null;
		var visual = wrap.classList.contains('tmce-active') && editor && !editor.isHidden();
		return { textarea: textarea, editor: visual ? editor : null };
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
		var target = editorTarget(button);
		if (!target) {
			window.alert(cfg.i18n.noEditor);
			return;
		}
		if (target.editor) {
			// Own paragraph, straight quotes and plain spaces.
			target.editor.focus();
			target.editor.insertContent('<p>' + shortcode + '</p>');
			target.editor.fire('change'); // Tutor saves the editor content on change/keyup/paste.
		} else {
			insertIntoTextarea(target.textarea, shortcode);
		}
		button.setAttribute('title', cfg.i18n.inserted);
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

	function makeButton() {
		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'button ' + BUTTON_CLASS;
		button.textContent = cfg.i18n.button;
		button.style.marginLeft = '6px';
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

	function placeIn(modal) {
		if (modal.querySelector('.' + BUTTON_CLASS)) {
			return; // One button per lesson modal.
		}
		var media = modal.querySelector('.button.insert-media.add_media');
		var h5p = modal.querySelector('.add-h5p-content-button');
		if (media) {
			// Tutor moves "Add H5P Content" right after "Add Media"; put ours after both.
			var anchor = h5p && h5p.parentElement === media.parentElement ? h5p : media;
			anchor.insertAdjacentElement('afterend', makeButton());
		} else if (h5p) {
			h5p.insertAdjacentElement('afterend', makeButton());
		}
	}

	function place() {
		var markers = document.querySelectorAll(LESSON_MODAL_MARKER);
		for (var i = 0; i < markers.length; i++) {
			// Smallest ancestor of the save button that also holds an editor.
			var node = markers[i].parentElement;
			for (var depth = 0; node && depth < 40; depth++) {
				if (node.querySelector('.wp-editor-wrap, .add-h5p-content-button')) {
					placeIn(node);
					break;
				}
				node = node.parentElement;
			}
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

	new MutationObserver(schedule).observe(document.documentElement, { childList: true, subtree: true });
	schedule();
}());
