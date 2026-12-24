/*
 * Tangnest Thinking Quest — Castle Explorer map maths (0.4.0). No drawing, no DOM, so Node can
 * test it. Same rules as the V1.5 map:
 *
 * - The playground is 2000 × 2000 mm; map x grows to the right, y grows downwards.
 * - The robot starts at (1000, 1700) facing up (heading 0). Headings are degrees clockwise.
 * - Steps: { k, v, c }. k 0 drive forward, 1 drive reverse (backwards, no turn), 2 turn left,
 *   3 turn right, 4 mark a visit (v 0). Drives 1-3000 mm, turns 1-360°. c is the colour 0-5.
 *
 * Browser: window.TQCastleMap. Node: require('.../castle-map.js').
 */
(function (root, factory) {
	'use strict';
	var api = factory();
	if (typeof module === 'object' && module.exports) {
		module.exports = api;
	} else {
		root.TQCastleMap = api;
	}
}(typeof self !== 'undefined' ? self : this, function () {
	'use strict';

	var LIMITS = { steps: 40, tests: 10, drive: 3000, turn: 360, colours: 6 };
	var START = { x: 1000, y: 1700, heading: 0 };
	var SIZE = 2000;
	/** [centre x, centre y, width] of each castle, as on the V1.5 map. */
	var CASTLES = [[225, 235, 300], [1765, 270, 130], [1000, 1000, 315], [230, 1730, 135], [1750, 1730, 215]];
	var COLOURS = ['#c22947', '#00805b', '#265ad7', '#8840ba', '#bb6900', '#20364f'];

	function isInt(value) {
		return typeof value === 'number' && isFinite(value) && Math.floor(value) === value;
	}

	/** Rounds away floating-point noise (sin 180° is 1e-16, not 0). */
	function clean(value) {
		var v = Math.round(value * 1e6) / 1e6;
		return v === 0 ? 0 : v;
	}

	/**
	 * A step the server accepts. plan: route planner (marks and colours allowed), otherwise the
	 * algorithm builder (k 0-3, no colour).
	 */
	function isValidStep(step, plan) {
		if (!step || typeof step !== 'object') {
			return false;
		}
		var keys = Object.keys(step);
		var allowed = plan ? ['k', 'v', 'c'] : ['k', 'v'];
		for (var i = 0; i < keys.length; i++) {
			if (allowed.indexOf(keys[i]) < 0) {
				return false;
			}
		}
		var k = step.k;
		if (!isInt(k) || k < 0 || k > (plan ? 4 : 3)) {
			return false;
		}
		if (plan && (!isInt(step.c) || step.c < 0 || step.c >= LIMITS.colours)) {
			return false;
		}
		if (k === 4) {
			return step.v === 0;
		}
		return isInt(step.v) && step.v >= 1 && step.v <= (k < 2 ? LIMITS.drive : LIMITS.turn);
	}

	/** An amount typed by the learner for move k: null when it is not allowed. */
	function amount(k, value) {
		if (k === 4) {
			return 0;
		}
		var v = Number(value);
		if (!isInt(v) || v < 1 || v > (k < 2 ? LIMITS.drive : LIMITS.turn)) {
			return null;
		}
		return v;
	}

	/**
	 * Follows a route. Returns the drawing model:
	 * segments [{x1, y1, x2, y2, c, reverse}], marks [{x, y, n, c}],
	 * labels [{x, y, c, kind: 'drive'|'turn', v, left}], the final pose, the number of visits,
	 * out (the route leaves the playground) and fromStart (mm).
	 */
	function run(route) {
		var x = START.x;
		var y = START.y;
		var h = START.heading;
		var n = 0;
		var out = false;
		var model = { segments: [], marks: [], labels: [] };
		(route || []).forEach(function (step) {
			var c = isInt(step.c) && step.c >= 0 && step.c < LIMITS.colours ? step.c : 0;
			if (step.k === 4) {
				n++;
				model.marks.push({ x: x, y: y, n: n, c: c });
				return;
			}
			if (step.k < 2) {
				var d = step.k === 0 ? step.v : -step.v;
				var angle = h * Math.PI / 180;
				var nx = clean(x + d * Math.sin(angle));
				var ny = clean(y - d * Math.cos(angle));
				model.segments.push({ x1: x, y1: y, x2: nx, y2: ny, c: c, reverse: step.k === 1 });
				var shift = Math.abs(nx - x) < 200 ? (x > 1600 ? -205 : 205) : 0;
				model.labels.push({ x: clean((x + nx) / 2 + shift), y: clean((y + ny) / 2 - 40), c: c, kind: 'drive', v: step.v, left: false });
				x = nx;
				y = ny;
				out = out || x < 0 || x > SIZE || y < 0 || y > SIZE;
				return;
			}
			h = (h + (step.k === 2 ? -step.v : step.v) + 360) % 360;
			model.labels.push({ x: x + (x < 300 ? 185 : -185), y: y + 60, c: c, kind: 'turn', v: step.v, left: step.k === 2 });
		});
		model.x = x;
		model.y = y;
		model.heading = h;
		model.visits = n;
		model.out = out;
		model.fromStart = Math.hypot(x - START.x, y - START.y);
		return model;
	}

	return {
		LIMITS: LIMITS,
		START: START,
		SIZE: SIZE,
		CASTLES: CASTLES,
		COLOURS: COLOURS,
		isValidStep: isValidStep,
		amount: amount,
		run: run
	};
}));
