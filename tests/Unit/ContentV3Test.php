<?php
/**
 * Plain PHP unit test for content/chapter-01/v3.php (0.6.0): the redesigned activities.
 * Checks the shape the validator and the screens rely on, that the learner wording matches the
 * V4 walkthrough when its file is on this computer, and that no teacher-only V4 sentence
 * ("What to look for", follow-up questions) is anywhere in the repository.
 *
 * The teacher-only sentences are never written in this file: they are read from the briefs
 * folder when it exists (it is not in the repository), and otherwise compared by SHA-256
 * hash only (lower case, spaces collapsed).
 *
 * Run: php tests/Unit/ContentV3Test.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$root = dirname( __DIR__, 2 );
require $root . '/src/Domain/ItemRules.php';
require $root . '/src/Domain/ResponseValidator.php';
require $root . '/src/Domain/ActivityVersion.php';
require $root . '/src/Domain/ActivityV3Validator.php';

use Tangnest\ThinkingQuest\Domain\ActivityV3Validator;
use Tangnest\ThinkingQuest\Domain\ItemRules;

$failures = 0;
$checks   = 0;
$skipped  = 0;

/**
 * @param string $name     Check name.
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 */
function tq_check( $name, $expected, $actual ) {
	global $failures, $checks;
	$checks++;
	if ( $expected === $actual ) {
		echo 'PASS  ' . $name . PHP_EOL;
		return;
	}
	$failures++;
	echo 'FAIL  ' . $name . ' (expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . ')' . PHP_EOL;
}

/**
 * @param mixed $value Value.
 * @return bool
 */
function tq_filled( $value ) {
	return is_string( $value ) && '' !== trim( $value );
}

/**
 * Every string in a nested array, with its path.
 *
 * @param mixed  $value Value.
 * @param string $path  Path.
 * @param array  $out   Collected strings.
 */
function tq_strings( $value, $path, &$out ) {
	if ( is_array( $value ) ) {
		foreach ( $value as $k => $v ) {
			tq_strings( $v, '' === $path ? (string) $k : $path . '.' . $k, $out );
		}
	} elseif ( is_string( $value ) ) {
		$out[ $path ] = $value;
	}
}

/**
 * Teacher-only sentences of the V4 walkthrough: "What to look for", its note, the follow-up
 * questions and their note. Same rules as the stored hashes.
 *
 * @param string $src V4 source.
 * @return string[]
 */
function tq_teacher_sentences( $src ) {
	$parts = array();
	if ( preg_match( '/What to look for<\/h3><p>\$\{\[(.*?)\]\[n\]\}/s', $src, $m ) ) {
		$parts[] = $m[1];
	}
	if ( preg_match( '/<small>(Look for an explanation[^<]*)<\/small>/', $src, $m ) ) {
		$parts[] = "'" . $m[1] . "'";
	}
	if ( preg_match( '/function questions\(\)\{(.*?)\nreturn q\}/s', $src, $m ) ) {
		$parts[] = $m[1];
	}
	if ( preg_match( '/<p>(Choose a question and edit it before sending\.)<\/p>/', $src, $m ) ) {
		$parts[] = "'" . $m[1] . "'";
	}
	// A sentence that V4 also shows to learners (for example a field label) is not teacher-only.
	$rest = str_replace( $parts, '', $src );
	$out  = array();
	foreach ( $parts as $part ) {
		preg_match_all( "/'((?:[^'\\\\]|\\\\.)*)'/", $part, $lits );
		foreach ( $lits[1] as $lit ) {
			foreach ( preg_split( '/(?<=[.?!])\s+/', $lit ) as $sentence ) {
				$sentence = trim( preg_replace( '/\s+/', ' ', $sentence ) );
				if ( strlen( $sentence ) >= 25 && preg_match( '/[.?!]$/', $sentence ) && false === strpos( $rest, $sentence ) ) {
					$out[ $sentence ] = true;
				}
			}
		}
	}
	return array_keys( $out );
}

/**
 * Text files of the repository (no .git, no briefs folder).
 *
 * @param string $root Plugin folder.
 * @return string[] Paths.
 */
function tq_repo_files( $root ) {
	$out = array();
	$it  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $file ) {
		$path = str_replace( '\\', '/', (string) $file );
		if ( preg_match( '#/(\.git|briefs|node_modules)/#', $path ) || ! preg_match( '/\.(php|js|css|md|txt|json|yml|html)$/', $path ) ) {
			continue;
		}
		$out[] = $path;
	}
	return $out;
}

$file   = $root . '/content/chapter-01/v3.php';
$source = (string) file_get_contents( $file );
$v3     = require $file;

echo '--- File' . PHP_EOL;
tq_check( 'file returns an array', true, is_array( $v3 ) );
tq_check( 'file exits without ABSPATH', true, false !== strpos( $source, "if ( ! defined( 'ABSPATH' ) ) {\n\texit;" ) );
tq_check( 'file is valid UTF-8', 1, preg_match( '//u', $source ) );
tq_check( 'no UTF-8 byte order mark', false, 0 === strpos( $source, "\xEF\xBB\xBF" ) );
tq_check( 'schema_version 3', 3, $v3['schema_version'] );
tq_check( 'chapter-01', 'chapter-01', $v3['chapter'] );
tq_check( 'encodes as JSON', true, is_string( json_encode( $v3, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
tq_check( 'activities only: no project', false, isset( $v3['project'] ) );
tq_check( 'activities only: no tool vault', false, isset( $v3['tool_vault'] ) );

echo '--- Labels' . PHP_EOL;
tq_check( 'directions n, e, s, w', array( 'n', 'e', 's', 'w' ), array_column( $v3['labels']['dirs'], 'id' ) );
tq_check( 'direction labels (V4)', array( '↑ North', '→ East', '↓ South', '← West' ), array_column( $v3['labels']['dirs'], 'label' ) );
tq_check( 'operations', array( 'drive_forward', 'drive_reverse', 'turn_left', 'turn_right' ), array_column( $v3['labels']['ops'], 'id' ) );
tq_check( 'operation labels (V4)', array( 'Drive forward', 'Drive reverse', 'Turn left', 'Turn right' ), array_column( $v3['labels']['ops'], 'label' ) );

echo '--- Activities' . PHP_EOL;
$acts = $v3['activities'];
tq_check( 'three activities', 3, count( $acts ) );
tq_check( 'keys match ItemRules', ItemRules::ITEM_KEYS, array_column( $acts, 'key' ) );
tq_check( 'flows', array( 'drive', 'turns', 'grid' ), array_column( $acts, 'flow' ) );
tq_check( 'short names (V4)', array( 'Drive For', 'Turn For', 'Drive & Turn' ), array_column( $acts, 'short' ) );
tq_check( 'titles (V4)', array( 'Drive forward and reverse', 'Turn left and right', 'Drive, turn and drive again' ), array_column( $acts, 'title' ) );
$ops = array_column( $v3['labels']['ops'], 'id' );
$empty = array();
foreach ( $acts as $i => $a ) {
	$k = $a['key'];
	tq_check( $k . ': number', $i + 1, $a['number'] );
	tq_check( $k . ': official VEX link is https', 0, strpos( $a['vex_link'], 'https://' ) );
	foreach ( array( 'icon', 'type', 'short', 'title', 'goal' ) as $f ) {
		if ( ! tq_filled( $a[ $f ] ) ) {
			$empty[] = $k . '.' . $f;
		}
	}
	tq_check( $k . ': has practice buttons', true, ! empty( $a['practice']['buttons'] ) );
	foreach ( $a['practice']['buttons'] as $b ) {
		tq_check( $k . ': practice op ' . $b['op'], true, in_array( $b['op'], $ops, true ) );
	}
	tq_check( $k . ': apply ops are known', array(), array_values( array_diff( isset( $a['apply']['ops'] ) ? $a['apply']['ops'] : array(), $ops ) ) );
	foreach ( $a['program']['blocks'] as $b ) {
		tq_check( $k . ': program block ' . $b['op'] . ' ' . $b['v'], true, in_array( $b['op'], $ops, true ) && is_int( $b['v'] ) );
	}
	$lists = array( 'test.match' => $a['test']['match'] );
	if ( isset( $a['predict']['options'] ) ) {
		$lists['predict.options'] = $a['predict']['options'];
	}
	if ( isset( $a['test']['where'] ) && is_array( $a['test']['where'] ) ) {
		$lists['test.where'] = $a['test']['where'];
	}
	if ( isset( $a['apply']['choices'] ) ) {
		$lists['apply.choices'] = $a['apply']['choices'];
	}
	foreach ( $lists as $name => $list ) {
		$ids = array_column( $list, 'id' );
		tq_check( $k . ': ' . $name . ' ids unique and set', count( $list ), count( array_unique( array_filter( $ids, 'tq_filled' ) ) ) );
		tq_check( $k . ': ' . $name . ' labels set', count( $list ), count( array_filter( array_column( $list, 'label' ), 'tq_filled' ) ) );
	}
}
tq_check( 'no empty field', array(), $empty );
tq_check( 'activity 1: one block to submit', 1, $acts[0]['apply']['max_blocks'] );
tq_check( 'activity 1: drive blocks only', array( 'drive_forward', 'drive_reverse' ), $acts[0]['apply']['ops'] );
tq_check( 'activity 1: starts 750 mm ahead facing north', array( 'x' => 0, 'y' => 750, 'heading' => 0 ), $acts[0]['apply']['start'] );
tq_check( 'activity 2: three trials', 3, count( $acts[1]['trials'] ) );
tq_check( 'activity 2: four turn choices', array( 'left90', 'right90', 'left180', 'right180' ), array_column( $acts[1]['apply']['choices'], 'id' ) );
tq_check( 'activity 2: match choices', array( 'all', 'two', 'one', 'none' ), array_column( $acts[1]['test']['match'], 'id' ) );
tq_check( 'activity 3: up to 20 blocks', 20, $acts[2]['apply']['max_blocks'] );
tq_check( 'activity 3: rows start at block 4', 4, $acts[2]['apply']['first'] );
tq_check( 'activity 3: grid bounds', array( 'x_min' => -3, 'x_max' => 3, 'y_min' => -1, 'y_max' => 5, 'square' => 200 ), $acts[2]['predict']['grid'] );

// The home trip starts where the program ends (blocks 1 to 3 from START, facing north).
$x = 0;
$y = 0;
$d = 0;
foreach ( $acts[2]['program']['blocks'] as $b ) {
	if ( 'turn_right' === $b['op'] ) {
		$d = ( $d + $b['v'] ) % 360;
	} elseif ( 'turn_left' === $b['op'] ) {
		$d = ( $d - $b['v'] + 360 ) % 360;
	} else {
		$s  = 'drive_reverse' === $b['op'] ? -1 : 1;
		$x += (int) round( sin( deg2rad( $d ) ) * $b['v'] ) * $s;
		$y += (int) round( cos( deg2rad( $d ) ) * $b['v'] ) * $s;
	}
}
tq_check( 'activity 3: home trip starts where the program ends', array( 'x' => $x, 'y' => $y, 'heading' => $d ), $acts[2]['apply']['start'] );

echo '--- Validator agrees with the content' . PHP_EOL;
foreach ( $acts as $a ) {
	tq_check( $a['key'] . ': empty response is a valid draft', true, ( new ActivityV3Validator() )->validate( ActivityV3Validator::empty_response( $a['flow'] ), $a, $v3['labels'] )['valid'] );
}

echo '--- Placeholders the browser can fill' . PHP_EOL;
$all = array();
tq_strings( $v3, '', $all );
// The learner script's fmt() fills only %s and %1$s style placeholders, so %d would be shown as it is.
$odd = array();
foreach ( $all as $path => $s ) {
	if ( preg_match( '/%(?!(?:\d+\$)?s)(?:\d+\$)?[a-z]/i', (string) $s ) ) {
		$odd[] = $path;
	}
}
tq_check( 'only %s / %1$s placeholders in the content', array(), $odd );

echo '--- No answers for learners' . PHP_EOL;
$keys = array();
array_walk_recursive(
	$v3,
	function ( $v, $k ) use ( &$keys ) {
		$keys[] = (string) $k;
	}
);
foreach ( array( 'answer', 'answers', 'correct', 'solution', 'expected', 'look_for', 'model' ) as $bad ) {
	tq_check( 'no "' . $bad . '" key', false, in_array( $bad, $keys, true ) );
}

echo '--- Teacher-only V4 sentences are nowhere in the repository' . PHP_EOL;
$hashes = array(
	'a148980fc455ec4835494907cc5a023f4f3fa82ad44424e1d96c578094b35a50',
	'b87c9892be3a36200ed11cf0f62e44683ae10224ef89dc78710fa1516f0dd82a',
	'ce6e17601991478b9a1ceedf1f545b229a640019b3bc8f715de1c8ff6e893cb8',
	'78c69cce7014806bacbbd64e121065f26cc55127f0b95413bc43025d7788806e',
	'424cc6afd7521a83282104283ff3209abd0d1f0aa3beb0c1e2169ae740556f6d',
	'3455b6e3cdf08b237435f61ce1ff499f4874fe39974118a2ebd32f9c55737913',
	'b22d93517eefefd3f44bee2e698ab3c77d6f6aed107a5d1e6327b081d774abd6',
	'428224205e37fc02aafef33a5066ed6ed1e93d31fc11aa39b3a82a45ecee3c7c',
	'34f9922f65da7cfe88343d60c132476eded69bab096f70c4d120eb07a56d300d',
	'c3ca7c1aae15734bc6a3cf90e1988c9d39b178d549a2a2b13748865211c5671c',
	'c9fdde97370ee24e3a2a7d3d3c69582e32a87bfda496aac25f508604333388b3',
	'cd2f4c91f2b4edef8c005472a64a7c5df5441a18c589b286be4f45ef26877ef2',
	'65efe470455f170c303614585dbabd17aa500a1f6ee4d33b4d5e1afd90892e29',
	'57f02038944f031b931b7268175e09494ad16b09697e26eeb5972f8c44a06faa',
	'654ebe47f98b788d7b89fddebedea253c1c6e8414d4c196b53f4e2641c2035ed',
	'ebdcd39b8cfa8f6734be0dda55e2d3f7ad3e37c62792c0b6a0f0c4af2c2e6feb',
	'8d44ec19b761c24c57f832e4a7044f2dfa7f39129b2d0ef215e17fdd98e6a31d',
	'f623bbadd86fc6b06247a0c8c48b71ed1e458ab10ba7d4265fdb44f59ec048d3',
	'39a67a29045af7b6454beafb5894eb13e5507ce8dd5a8fab57bd08cfa240a0b4',
	'1bce09404a3ea7f6040c7159f4e1e473a38c5c39d30ec67d1370a1f138c4112e',
	'a74174d0f75970729daf292674efc14158a4413b6775978f5582a82acaac0058',
	'9556e15a834fc99bd81d3a8460046bbb1ba1dfa9ba7534cee94f63e0d2fbd366',
	'95b84f03aff066ae8c5bce8083f2a21be921dc40b9d38694e11be7381e914363',
	'9e50276f9561d6ffc3d60b7df183ee1129171ae54af9e19204afa92a73f304b8',
	'5c8e72bdfc0f3ed654a46d4aed155c613d0519e2a7f160b111b1ad0bff555327',
	'0da0333b506da1a9a036e8277efbf3825efd75a6d3a5d00222cda202d351bb33',
	'b8dd8295eb6ccbc900ede5c6339893f7332e609c562602de675dba966faccecd',
	'1409ba8a02db4916aa1024af20816d1c4e2761c7cc83b7bd80a48b20be237a8a',
	'f792df31ef6b9982baadb0c15b962cd23f64cd0a08bac619a7cd9af7b4ebae15',
);
$normal = function ( $s ) {
	return strtolower( trim( preg_replace( '/\s+/', ' ', $s ) ) );
};
$v4file = $root . '/briefs/Tangnest-Castle-Crasher-Activities-Walkthrough-V4.html';
$texts  = array();
foreach ( tq_repo_files( $root ) as $path ) {
	$texts[ substr( $path, strlen( str_replace( '\\', '/', $root ) ) + 1 ) ] = $normal( (string) file_get_contents( $path ) );
}
// Check 1 (always): no stretch of any repository file has a stored hash. A sentence can sit after other
// text on the same line (a comment marker, a quote, a tag), so every start after a word boundary and
// every end at . ? or ! inside each piece is tried, with and without HTML tags.
$found  = array();
$lookup = array_flip( $hashes );
foreach ( $texts as $path => $text ) {
	$variants = array( $text );
	$untagged = trim( preg_replace( '/\s+/', ' ', strip_tags( $text ) ) );
	if ( $untagged !== $text ) {
		$variants[] = $untagged;
	}
	foreach ( $variants as $variant ) {
		foreach ( preg_split( '/(?<=[.?!])\s+/', $variant ) as $piece ) {
			$len = strlen( $piece );
			if ( $len < 25 ) {
				continue;
			}
			$starts = array( 0 );
			$ends   = array( $len );
			for ( $i = 0; $i < $len; $i++ ) {
				$c = $piece[ $i ];
				if ( false !== strpos( " '\"`<>{}[]()/\\:;,=*#|-", $c ) ) {
					$starts[] = $i + 1;
				} elseif ( '.' === $c || '?' === $c || '!' === $c ) {
					$ends[] = $i + 1;
				}
			}
			foreach ( $starts as $a ) {
				foreach ( $ends as $b ) {
					if ( $b - $a >= 25 && $b - $a <= 600 && isset( $lookup[ hash( 'sha256', trim( substr( $piece, $a, $b - $a ) ) ) ] ) ) {
						$found[] = $path;
						break 4;
					}
				}
			}
		}
	}
}
tq_check( 'no repository file holds a teacher-only sentence (by hash, ' . count( $hashes ) . ' hashes)', array(), array_values( array_unique( $found ) ) );
// Check 2 (only when the V4 file is on this computer): read the sentences, look for each one.
if ( is_readable( $v4file ) ) {
	$v4src    = (string) file_get_contents( $v4file );
	$teacher  = tq_teacher_sentences( $v4src );
	$mismatch = array_values( array_diff( array_map( function ( $s ) use ( $normal ) {
		return hash( 'sha256', $normal( $s ) );
	}, $teacher ), $hashes ) );
	tq_check( 'stored hashes match the V4 file', array( count( $hashes ), array() ), array( count( $teacher ), $mismatch ) );
	$hits = array();
	foreach ( $teacher as $sentence ) {
		foreach ( $texts as $path => $text ) {
			if ( false !== strpos( $text, $normal( $sentence ) ) ) {
				$hits[] = $path; // The path only: the sentence is never printed.
			}
		}
	}
	tq_check( 'no repository file contains a teacher-only sentence (read from the V4 file)', array(), array_values( array_unique( $hits ) ) );

	// Learner wording comes from V4.
	$plain = str_replace( array( '&amp;', '&lt;', '&gt;' ), array( '&', '<', '>' ), preg_replace( '#</?(b|strong|em)>#', '', $v4src ) );
	$miss  = array();
	foreach ( $acts as $a ) {
		foreach ( array( 'title', 'goal' ) as $f ) {
			if ( false === strpos( $plain, $a[ $f ] ) ) {
				$miss[] = $a['key'] . '.' . $f;
			}
		}
		foreach ( array( 'prompt', 'note', 'intro', 'title', 'box', 'question' ) as $f ) {
			if ( isset( $a['apply'][ $f ] ) && false === strpos( $plain, $a['apply'][ $f ] ) ) {
				$miss[] = $a['key'] . '.apply.' . $f;
			}
		}
		if ( false === strpos( $plain, $a['test']['why'] ) ) {
			$miss[] = $a['key'] . '.test.why';
		}
		if ( false === strpos( $plain, $a['practice']['intro'] ) ) {
			$miss[] = $a['key'] . '.practice.intro';
		}
	}
	tq_check( 'learner wording is V4 wording', array(), $miss );
} else {
	$skipped++;
	echo 'SKIP  V4 file not on this computer: the read-from-V4 checks did not run (the hash check did).' . PHP_EOL;
}

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . ( $skipped ? ' ' . $skipped . ' group skipped.' : '' ) . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
