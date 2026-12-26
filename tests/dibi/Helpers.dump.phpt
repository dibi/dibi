<?php declare(strict_types=1);

use Dibi\Helpers;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


test('blank lines are removed and keywords highlighted', function () {
	Assert::same(
		"<pre class=\"dump\"><strong style=\"color:blue\">SELECT</strong> 1\n <em style=\"color:gray\">/* a */</em> \n<strong style=\"color:blue\">FROM</strong> t</pre>\n\n",
		Helpers::dump("SELECT 1\n \n\n  /* a */ FROM t", return: true, html: true),
	);
});


test('comment without an end', function () {
	Assert::same(
		"<pre class=\"dump\"><strong style=\"color:blue\">SELECT</strong> <em style=\"color:gray\">/* 1 </em></pre>\n\n",
		Helpers::dump('SELECT /* 1', return: true, html: true),
	);
});


test('large input', function () {
	foreach (["\n", " \n", "\r\n", '/*a', '**a', '/**/', '(', 'ON '] as $fragment) {
		foreach ([true, false] as $html) {
			$res = Helpers::dump("SELECT 'a" . str_repeat($fragment, 30_000) . "b'", return: true, html: $html);
			Assert::contains('SELECT', $res);
			Assert::contains("b'", $html ? html_entity_decode($res, ENT_QUOTES) : $res);
		}
	}
});
