<?php namespace ProcessWire;

class Plandalf extends WireData implements Module, ConfigurableModule {

	const HOST = 'admin.plandalf.dev';

	public static function getModuleInfo() {
		return [
			'title' => 'Plandalf',
			'version' => 100,
			'summary' => 'Add Buy buttons, inline Checkouts and Deadline timers to public pages.',
			'author' => 'Plandalf',
			'href' => 'https://plandalf.com/docs/websites/processwire',
			'requires' => ['ProcessWire>=3.0.0', 'PHP>=7.4.0'],
			'autoload' => true,
			'singular' => true,
		];
	}

	public function __construct() {
		parent::__construct();
		$this->set('host', self::HOST);
		$this->set('mode', 'live');
		$this->set('sitewide', 0);
	}

	public function init() {
		$this->addHookBefore('Modules::saveConfig', $this, 'validateSettings');
		$this->addHookAfter('ProcessPageView::execute', $this, 'renderPage');
	}

	public function getModuleConfigInputfields() {
		$form = new InputfieldWrapper();
		$host = $this->wire()->modules->get('InputfieldText');
		$host->name = 'host';
		$host->label = $this->_('Plandalf host');
		$host->description = $this->_('Use admin.plandalf.dev or a subdomain of plandalf.dev without https://. Deadline timers require your shop’s own host.');
		$host->required = true;
		$host->value = $this->host;
		$form->add($host);

		$mode = $this->wire()->modules->get('InputfieldSelect');
		$mode->name = 'mode';
		$mode->required = true;
		$mode->label = $this->_('Default mode');
		$mode->addOptions(['live' => $this->_('Live'), 'test' => $this->_('Test')]);
		$mode->value = $this->mode;
		$form->add($mode);

		$all = $this->wire()->modules->get('InputfieldCheckbox');
		$all->name = 'sitewide';
		$all->label = $this->_('Load on every page');
		$all->value = 1;
		$all->checked = (bool) $this->sitewide;
		$form->add($all);
		return $form;
	}

	private function validHost($host) {
		return is_string($host) && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
			&& preg_match('/\.plandalf\.dev$/iD', $host);
	}

	public function validateSettings(HookEvent $event) {
		if(wireClassName($event->arguments(0)) !== 'Plandalf') return;
		$data = $event->arguments(1);
		if(is_array($data)) {
			if(!array_key_exists('host', $data) || $this->validHost($data['host'])) return;
			// Keep the working host and save the other settings.
			$data['host'] = $this->validHost($this->host) ? $this->host : self::HOST;
			$event->arguments(1, $data);
			$this->error($this->_('Plandalf host not changed. Enter a host such as admin.plandalf.dev.'));
		} else if($data === 'host' && !$this->validHost($event->arguments(2))) {
			$event->replace = true;
			$event->return = false;
		}
	}

	private function escape($value) {
		return is_string($value) ? htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
	}

	private function attributes($values) {
		$html = '';
		foreach($values as $key => $value) {
			$value = $this->escape($value);
			if($value !== '') $html .= " $key=\"$value\"";
		}
		return $html;
	}

	private function checkoutMode($options) {
		$mode = $options['mode'] ?? '';
		if(in_array($mode, ['test', 'live'], true)) return $mode;
		return $this->mode === 'test' ? 'test' : 'live';
	}

	public function checkout(string $slug, array $options = []) {
		if(trim($slug) === '') return '';
		$frame = $options['frame'] ?? '';
		$attrs = $this->attributes([
			'class' => $options['class'] ?? 'button',
			'data-plandalf-present' => $slug,
			'data-plandalf-mode' => $this->checkoutMode($options),
			'data-plandalf-frame' => in_array($frame, ['modal', 'slideout', 'bottom', 'fullscreen'], true) ? $frame : 'modal',
			'data-plandalf-size' => $options['size'] ?? '',
			'data-plandalf-apply-promo' => $options['timer'] ?? '',
		]);
		return '<button type="button"' . $attrs . '>' . $this->escape($options['label'] ?? 'Buy now') . '</button>';
	}

	public function embed(string $slug, array $options = []) {
		if(trim($slug) === '') return '';
		return '<div' . $this->attributes([
			'data-plandalf-mount' => $slug,
			'data-plandalf-mode' => $this->checkoutMode($options),
		]) . '></div>';
	}

	public function timer(string $slug, array $options = []) {
		if(trim($slug) === '') return '';
		$frame = $options['frame'] ?? '';
		return '<div' . $this->attributes([
			'data-plandalf-promo' => $slug,
			'data-plandalf-frame' => in_array($frame, ['inline', 'bar', 'banner'], true) ? $frame : 'inline',
		]) . '></div>';
	}

	private function paragraph($paragraph, $content) {
		$text = html_entity_decode(trim($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$text = str_replace(["\u{201C}", "\u{201D}", "\u{A0}"], ['"', '"', ' '], $text);
		if(!preg_match('/^\[plandalf_(checkout|embed|timer)((?:\s+[a-z]+="[^"]*")+)\s*\]$/D', $text, $parts)) return $paragraph;
		preg_match_all('/([a-z]+)="([^"]*)"/', $parts[2], $pairs);
		$options = array_combine($pairs[1], $pairs[2]);
		$slug = $options['slug'] ?? '';
		return trim($slug) === '' ? $paragraph : $this->{$parts[1]}($slug, $options);
	}

	public function renderPage(HookEvent $event) {
		$html = $event->return;
		if($this->wire()->page->template->name === 'admin' || !is_string($html)) return;
		if(!$this->sitewide && stripos($html, 'plandalf') === false) return;
		foreach(headers_list() as $header) {
			if(stripos($header, 'Content-Type:') === 0 && !preg_match('~^Content-Type:\s*text/html(?:;|$)~i', $header)) return;
		}
		if(stripos($html, '</body>') === false || !$this->validHost($this->host)) return;

		// Work after the template cache, on standalone paragraphs only.
		$needed = (bool) $this->sitewide;
		$loaded = false;
		// Consume whole tags (including quoted attributes) and ignore inert text.
		$pattern = <<<'REGEX'
~<!--.*?-->|<(script|style|textarea|pre|code|template|title)\b(?:"[^"]*"|'[^']*'|[^'">])*+>.*?</\1\s*>|<p>\s*(\[plandalf_[^<]*\])\s*</p>|<[a-z](?:"[^"]*"|'[^']*'|[^'">])*+>~is
REGEX;
		$html = preg_replace_callback($pattern, function($match) use(&$needed, &$loaded) {
			$tag = $match[0];
			if(isset($match[2])) $tag = $this->paragraph($tag, $match[2]);
			if(preg_match('/^<(?:button|div)\b[^>]*\sdata-plandalf-(?:present|mount|promo)=/i', $tag)) {
				$needed = true;
			}
			if(preg_match('~^<script\b[^>]*\ssrc\s*=\s*["\x27]?https://[\w.-]+\.plandalf\.dev/js/plandalf-sdk\.js\b~i', $tag)) {
				$loaded = true;
			}
			return $tag;
		}, $html) ?? $html;
		if($needed && !$loaded) {
			$script = '<script async src="https://' . $this->escape($this->host) . '/js/plandalf-sdk.js"></script>';
			$html = substr_replace($html, $script, strripos($html, '</body>'), 0);
		}
		$event->return = $html;
	}
}
