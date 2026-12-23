/*
 * Tangnest Thinking Quest — robot route maths (no drawing, no DOM), so Node can test it.
 *
 * The robot starts at (0, 0) facing north (heading 0). Headings are degrees clockwise from
 * north, always kept from 0 to 359: right turns add, left turns subtract. Drive moves along
 * the heading; reverse moves backwards without turning. x is east, y is north (mm).
 *
 * Browser: window.TQRouteMath. Node: require('.../route-math.js').
 */
(function (root, factory) {
	'use strict';
	var api = factory();
	if (typeof module === 'object' && module.exports) {
		module.exports = api;
	} else {
		root.TQRouteMath = api;
	}
}(typeof self !== 'undefined' ? self : this, function () {
	'use strict';

	var LIMITS = {
		blocks: 20,
		drive: { min: 1, max: 2000, dirs: ['forward', 'reverse'] },
		turn: { min: 1, max: 360, dirs: ['right', 'left'] }
	};

	/** Heading kept from 0 to 359. */
	function normalizeHeading(degrees) {
		var h = degrees % 360;
		if (h < 0) {
			h += 360;
		}
		return h === 0 ? 0 : h; // No -0.
	}

	/** Rounds away floating-point noise (cos 90° is 6e-17, not 0). */
	function clean(value) {
		var v = Math.round(value * 1e6) / 1e6;
		return v === 0 ? 0 : v;
	}

	/** A block the route tool accepts (same rules as the server's ResponseValidator). */
	function isValidBlock(block) {
		if (!block || typeof block !== 'object') {
			return false;
		}
		var rule = LIMITS[block.type];
		if (!rule || (block.type !== 'drive' && block.type !== 'turn')) {
			return false;
		}
		return rule.dirs.indexOf(block.dir) !== -1 &&
			typeof block.value === 'number' && Math.floor(block.value) === block.value &&
			block.value >= rule.min && block.value <= rule.max;
	}

	/**
	 * Runs the blocks. Invalid blocks are skipped (the tool never adds one).
	 * Returns { x, y, heading, points: [{x, y}], blocks }.
	 */
	function run(blocks) {
		var x = 0;
		var y = 0;
		var heading = 0;
		var points = [{ x: 0, y: 0 }];
		var count = 0;
		var list = Array.isArray(blocks) ? blocks : [];

		for (var i = 0; i < list.length; i++) {
			var block = list[i];
			if (!isValidBlock(block)) {
				continue;
			}
			count++;
			if (block.type === 'turn') {
				heading = normalizeHeading(heading + (block.dir === 'right' ? block.value : -block.value));
			} else {
				var sign = block.dir === 'forward' ? 1 : -1;
				var rad = heading * Math.PI / 180;
				x = clean(x + sign * block.value * Math.sin(rad));
				y = clean(y + sign * block.value * Math.cos(rad));
				points.push({ x: x, y: y });
			}
		}
		return { x: x, y: y, heading: heading, points: points, blocks: count };
	}

	/** Whole millimetres for the text result (never -0). */
	function roundMm(value) {
		var v = Math.round(value);
		return v === 0 ? 0 : v;
	}

	/**
	 * Parts for the sentence "End position: (200 mm east, 400 mm north), heading 90° ...".
	 * Negative x is west, negative y is south.
	 */
	function describe(result) {
		var east = roundMm(result.x);
		var north = roundMm(result.y);
		return {
			ew: east < 0 ? 'west' : 'east',
			ewValue: Math.abs(east),
			ns: north < 0 ? 'south' : 'north',
			nsValue: Math.abs(north),
			heading: Math.round(result.heading) % 360,
			blocks: result.blocks
		};
	}

	/** Bounds of the drawn path, padded and snapped to the 200 mm grid. */
	function bounds(points, grid) {
		var g = grid || 200;
		var minX = 0;
		var maxX = 0;
		var minY = 0;
		var maxY = 0;
		for (var i = 0; i < points.length; i++) {
			minX = Math.min(minX, points[i].x);
			maxX = Math.max(maxX, points[i].x);
			minY = Math.min(minY, points[i].y);
			maxY = Math.max(maxY, points[i].y);
		}
		return {
			minX: Math.floor(minX / g) * g - g,
			maxX: Math.ceil(maxX / g) * g + g,
			minY: Math.floor(minY / g) * g - g,
			maxY: Math.ceil(maxY / g) * g + g
		};
	}

	return {
		LIMITS: LIMITS,
		normalizeHeading: normalizeHeading,
		isValidBlock: isValidBlock,
		run: run,
		describe: describe,
		bounds: bounds
	};
}));
