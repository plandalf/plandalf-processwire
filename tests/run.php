<?php namespace ProcessWire;

interface Module {}
interface ConfigurableModule {}
class WireData {
	public $host, $mode, $sitewide, $page;
	public function __construct() {}
	public function set($name, $value) { $this->$name = $value; }
	public function wire() { return $this; }
}
class HookEvent {
	public $return;
}
require dirname(__DIR__) . '/Plandalf.module.php';

$count = 0;
function check($result, $name) {
	global $count;
	if(!$result) throw new \RuntimeException($name);
	$count++;
}
$m = new Plandalf();
$m->page = (object) ['template' => (object) ['name' => 'home']];
function render($content) {
	global $m;
	$event = new HookEvent();
	$event->return = $content;
	$m->renderPage($event);
	return $event->return;
}
foreach(['checkout', 'embed', 'timer'] as $method) {
	check($m->$method(' ') === '', 'missing slug');
	$html = $m->$method('"><b>', ['class' => '"><b>', 'label' => '<b>', 'size' => '"><b>', 'timer' => '"><b>']);
	check(strpos($html, '<b>') === false && strpos($html, '&quot;&gt;') !== false, 'escaping');
	check(substr_count(render("<body>$html</body>"), 'plandalf-sdk.js') === 1, 'template');
}
foreach(['modal', 'slideout', 'bottom', 'fullscreen'] as $frame) {
	check(strpos($m->checkout('x', ['frame' => $frame]), "frame=\"$frame\"") !== false, $frame);
}
foreach(['inline', 'bar', 'banner'] as $frame) {
	check(strpos($m->timer('x', ['frame' => $frame]), "frame=\"$frame\"") !== false, $frame);
}
check($m->checkout('x', ['class' => '', 'mode' => 'bad', 'frame' => 'embedded']) ===
	'<button type="button" data-plandalf-present="x" data-plandalf-mode="live" data-plandalf-frame="modal">Buy now</button>', 'defaults');
$tag = '<p>[plandalf_checkout slug="x" label=&quot;A &amp; B&quot;]</p>';
$page = "<body>$tag$tag</body>";
$output = render($page);
check(substr_count($output, 'A &amp; B') === 2 && substr_count($output, ' async ') === 1, 'multiple');
check(render($output) === $output, 'idempotence');
foreach(["<pre>$tag</pre>", "<script>$tag</script>", "<!--$tag-->", "<div title='$tag'></div>", '<p>[plandalf_timer]</p>'] as $text) {
	check(render("<body>$text</body>") === "<body>$text</body>", 'ignore');
}
$m->sitewide = 1;
check(render('{"x":1}') === '{"x":1}', 'non-document');
$m->page->template->name = 'admin';
check(render($page) === $page, 'admin');
echo "$count checks passed\n";
