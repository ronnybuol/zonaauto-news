<?php
// Standalone smoke test. Stub WP functions; NOT a WordPress integration test.
define('ABSPATH', __DIR__.'/');
require __DIR__.'/../includes/class-syndication.php';
function wp_kses_allowed_html($context) { return ['p'=>[],'a'=>['href'=>true],'img'=>['src'=>true],'strong'=>[]]; }
function wp_kses($html,$allowed,$protocols) { return strip_tags($html,array_keys($allowed)); }
function verify($condition,$message) {
    if (!$condition) { fwrite(STDERR,$message.PHP_EOL); exit(1); }
    echo "PASS: ".$message.PHP_EOL;
}
$fixture=<<<XML
<rss version="2.0" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:media="http://search.yahoo.com/mrss/"><channel><item><title>Rilis uji</title><link>https://example.org/release</link><guid>fixture-1</guid><pubDate>Sat, 28 Nov 2026 01:00:00 GMT</pubDate><content:encoded><![CDATA[<p>Paragraf lengkap.</p><p>Paragraf terakhir.</p>]]></content:encoded><media:content url="https://example.org/photo.jpg" medium="image" type="image/jpeg"/></item></channel></rss>
XML;
$xml=simplexml_load_string($fixture,'SimpleXMLElement',LIBXML_NONET|LIBXML_NOCDATA);
verify($xml!==false,'Synthetic RSS parses');
$item=$xml->channel->item;
$body=(string)$item->children('http://purl.org/rss/1.0/modules/content/')->encoded;
verify(strpos($body,'Paragraf terakhir.')!==false,'Full content namespace retains final paragraph');
$media=$item->children('http://search.yahoo.com/mrss/');
verify((string)$media->content->attributes()['url']==='https://example.org/photo.jpg','Media namespace supplies image URL');
$clean=ZonAuto_Syndication::sanitize_release('<p>Isi [shortcode]</p><script>alert(1)</script><!-- wp:test -->');
verify(strpos($clean,'alert(1)')===false && strpos($clean,'<!--')===false,'Script block and comments removed');
verify(strpos($clean,'[shortcode]')===false && strpos($clean,'&#91;shortcode&#93;')!==false,'Shortcode text encoded');
verify(ZonAuto_Syndication::FEATURED_MAX_BYTES===300000,'Editorial image byte cap');
$key=hash('sha256','apoc|'.(string)$item->guid);
verify($key===hash('sha256','apoc|fixture-1'),'Stable synthetic GUID hash (not database deduplication)');
echo "Smoke tests complete; real WordPress, image compression and feed tests remain required.".PHP_EOL;

function sanitize_text_field($s) { return trim(strip_tags($s)); }
verify(ZonAuto_Syndication::clean_title('【Hotel】 Nikmati [Kobe]')==='Hotel Nikmati Kobe','Title brackets removed');
$sample='<p><a href="https://example.org/photo.jpg"><img src="https://example.org/photo.jpg"></a></p><h3>■ Subjudul</h3><p><strong>■ Subjudul dua</strong></p><p>Isi asli &amp; data [abc].</p><p><img src="https://example.org/photo2.jpg"></p>';
$formatted=ZonAuto_Syndication::format_release($sample,'https://example.org/photo.jpg');
verify(strpos($formatted,'photo.jpg')===false,'Identical lead image and empty link removed');
verify(strpos($formatted,'photo2.jpg')!==false,'Other image retained');
verify(substr_count($formatted,'<p><strong>')===2 && strpos($formatted,'<h2>')===false && strpos($formatted,'■')===false,'Subheadings normalized to bold paragraphs');
verify(strpos($formatted,'Isi asli &amp; data &#91;abc&#93;.')!==false,'Body text and shortcode protection retained');
verify(strpos(ZonAuto_Syndication::format_release($sample,'https://example.org/other.jpg'),'photo.jpg')!==false,'Different first image retained');
verify(strpos(ZonAuto_Syndication::format_release($sample),'photo.jpg')!==false,'Image retained when no featured image confirmed');

$small=ZonAuto_Syndication::format_release('<h2>▼ 【Situs Resmi】</h2><p>Isi asli.</p>');
verify(strpos($small,'<p><strong>Situs Resmi</strong></p>')!==false,'Decorative heading markers removed and body-sized bold retained');
