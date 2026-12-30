<?php

class HTMLFilterTest extends \Codeception\Test\Unit
{
	public function testHTMLFilterClean()
	{
		config('mediafilter.classes', array());

		// remove iframe
		$source = '<div class="frame"><iframe src="path/to/file.html"></iframe><p><a href="#iframe">IFrame</a></p></div>';
		$target = '<div><iframe></iframe><p><a href="#iframe">IFrame</a></p></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		// expression
		$source = '<div class="dummy" style="xss:expr/*XSS*/ession(alert(\'XSS\'))\">';
		$target = '<div></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		// no quotes and no semicolon - http://ha.ckers.org/xss.html
		$source = '<img src=javascript:alert(\'xss\')>';
		$target = '';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		// embedded encoded tab to break up XSS - http://ha.ckers.org/xss.html
		$source = '<IMG SRC="jav&#x09;ascript:alert(\'XSS\');">';
		$target = '<img src="jav%20ascript%3Aalert(\'XSS\');" alt="" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		// issue 178
		$source = '<img src="invalid.jpg"\nonerror="alert(1)" />';
		$target = '<img src="invalid.jpg" alt="" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		// issue 534
		$source = '<img src=\'as"df dummy=\'"1234\'" 4321\' asdf/*/>*/"  onerror="console.log(\'Yet another XSS\')">';
		$target = '<img src="as" alt="" />*/"  onerror="console.log(\'Yet another XSS\')"&gt;';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		// issue 602
		$source = '<img alt="test" src="(http://static.naver.com/www/u/2010/0611/nmms_215646753.gif" onload="eval(String.fromCharCode(105,61,49,48,48,59,119,104,105,108,101, 40,105,62,48,41,97,108,101,114,116,40,40,105,45,45,41,43,39,48264,47564,32, 45908,32,53364,47533,54616,49464,50836,39,41,59));">';
		$target = '<img alt="test" src="(http%3A//static.naver.com/www/u/2010/0611/nmms_215646753.gif" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		// issue #1813 https://github.com/xpressengine/xe-core/issues/1813
		$source = '<p><img src="?act=dispLayoutPreview" alt="dummy" /></p>';
		$target = '<p></p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<p><img src="?act =dispLayoutPreview" alt="dummy" /></p>';
		$target = '<p></p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = "<p><img src=\"?act\n=dispLayoutPreview\" alt=\"dummy\" /></p>";
		$target = '<p></p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = "<p><img src=\"?pam=act&a\nct  =\r\n\tdispLayoutPreview\" alt=\"dummy\" /></p>";
		$target = '<p></p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		// fix broken HTML
		$source = '<div><p>Test';
		$target = '<div><p>Test</p></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<span><a href=https://www.google.com target=\'_blank\'>Google</span></a>';
		$target = '<span><a href="https://www.google.com" target="_blank" rel="noreferrer noopener">Google</a></span>';
		$this->assertEquals($target, str_replace('nofollow ', '', Rhymix\Framework\Filters\HTMLFilter::clean($source)));

		// delimiter confusion
		$source = '<img src="x" alt="a rx&#95;data&#95;sequence=b" title="onerror=console.log(1) x">';
		$target = '<img src="x" alt="a rx_data_sequence=b" title="onerror=console.log(1) x" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<p title="src=">act=procXYZ " onmouseover=alert(1) x</p>';
		$target = '<p title="src=">act=procXYZ " onmouseover=alert(1) x</p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));
	}

	public function testHTMLFilterHTML5()
	{
		$source = '<div><audio autoplay="autoplay" src="./foo/bar.mp3"></audio></div>';
		$target = '<div><audio autoplay="" src="./foo/bar.mp3"></audio></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<video autoplay width="320" height="240"><source src="./foo/bar.mp4" type="video/mp4" /></video>';
		$target = '<video autoplay="" width="320" height="240"><source src="./foo/bar.mp4" type="video/mp4" /></video>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<nav>123</nav><section>456</section><article>789</article><aside>0</aside>';
		$target = '<nav>123</nav><section>456</section><article>789</article><aside>0</aside>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<div contenteditable="true"><div contenteditable="false"><p contenteditable="false"></p></div></div>';
		$target = '<div><div contenteditable="false"><p contenteditable="false"></p></div></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<details open><summary>Summary</summary><div>Content</div><p>Paragraph</p></details>';
		$target = '<details open=""><summary>Summary</summary><div>Content</div><p>Paragraph</p></details>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));
	}

	public function testHTMLFilterCSS3()
	{
		$source = '<div style="display:flex;border-radius:1px 2px 3px 4px;"></div>';
		$target = '<div style="display:flex;border-radius:1px 2px 3px 4px;"></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<div style="box-sizing:border-box;box-shadow:5px 5px 2px #123456;"></div>';
		$target = '<div style="box-sizing:border-box;box-shadow:5px 5px 2px #123456;"></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<div style="overflow-x:auto;overflow-y:scroll;left:-500px;"></div>';
		$target = '<div style="overflow-x:auto;overflow-y:scroll;"></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<div style="aspect-ratio:9/16;"></div><div style="aspect-ratio:0.5825;"></div>';
		$target = '<div style="aspect-ratio:9/16;"></div><div style="aspect-ratio:0.5825;"></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<div style="object-fit:cover;"><span style="object-fit:invalid-value;">foobar</span></div>';
		$target = '<div style="object-fit:cover;"><span>foobar</span></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));
	}

	public function testHTMLFilterEmbeddedMedia()
	{
		$source = '<iframe title="Video Test" width="640" height="360" src="http://vod.sooplive.co.kr/any/path?foo=bar&amp;param=%ED%95%9C%EA%B8%80" frameborder="0" scrolling="no"></iframe>';
		$target = '<iframe title="Video Test" width="640" height="360" src="http://vod.sooplive.co.kr/any/path?foo=bar&amp;param=%ED%95%9C%EA%B8%80" frameborder="0" scrolling="no"></iframe>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<iframe title="Video Test" width="640" height="360" src="http://not-allowed.com/whatever-video.mp4" frameborder="0" scrolling="no"></iframe>';
		$target = '<iframe title="Video Test" width="640" height="360" frameborder="0" scrolling="no"></iframe>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<iframe src="https://www.youtube.com/" allow="autoplay; nonexistent; disallowd-feature; encrypted-media; picture-in-picture" allowfullscreen></iframe>';
		$target = '<iframe src="https://www.youtube.com/" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen=""></iframe>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<iframe src="https://www.youtube.com/" referrerpolicy="no-referrer" hello="world"></iframe>';
		$target = '<iframe src="https://www.youtube.com/" referrerpolicy="no-referrer"></iframe>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<iframe src="https://www.youtube.com/" loading="lazy" sandbox="allow-presentation allow-scripts  allow-whatever"></iframe>';
		$target = '<iframe src="https://www.youtube.com/" loading="lazy" sandbox="allow-presentation allow-scripts"></iframe>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<iframe src="https://www.youtube.com/" loading="invalid" sandbox=" "></iframe>';
		$target = '<iframe src="https://www.youtube.com/"></iframe>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<object type="application/x-shockwave-flash" width="640px" height="360px" align="middle" classid="clsid:d27cdb6e-ae6d-11cf-96b8-444553540000" codebase="http://fpdownload.macromedia.com/pub/shockwave/cabs/flash/swflash.cab#version=10,3,0,0">' .
			'<param name="movie" value="http://tv.kakao.com/player/VodPlayer.swf" />' .
			'<param name="allowScriptAccess" value="always" />' .
			'<param name="allowFullScreen" value="true" />' .
			'<param name="bgcolor" value="#000000" />' .
			'<param name="wmode" value="window" />' .
			'<param name="flashvars" value="vid=s474b7BR2zzREo0g7OT7EKo&playLoc=undefined&alert=true" />' .
			'<embed src="http://tv.kakao.com/player/VodPlayer.swf" width="640px" height="360px" allowScriptAccess="always" type="application/x-shockwave-flash" allowFullScreen="true" bgcolor="#000000" flashvars="vid=s474b7BR2zzREo0g7OT7EKo&playLoc=undefined&alert=true"></embed>' .
			'</object>';
		$target = '<object type="application/x-shockwave-flash" width="640" height="360" data="http://tv.kakao.com/player/VodPlayer.swf">' .
			'<param name="allowScriptAccess" value="never" />' .
			'<param name="allowNetworking" value="internal" />' .
			'<param name="movie" value="http://tv.kakao.com/player/VodPlayer.swf" />' .
			'<param name="allowFullScreen" value="true" />' .
			'<param name="wmode" value="window" />' .
			'<param name="flashvars" value="vid=s474b7BR2zzREo0g7OT7EKo&amp;playLoc=undefined&amp;alert=true" />' .
			'<embed src="http://tv.kakao.com/player/VodPlayer.swf" width="640" height="360" type="application/x-shockwave-flash" flashvars="vid=s474b7BR2zzREo0g7OT7EKo&amp;playLoc=undefined&amp;alert=true" allowscriptaccess="never" allownetworking="internal" />' .
			'</object>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<audio src="https://www.youtube.com/whatever"></audio>';
		$target = '<audio src="https://www.youtube.com/whatever"></audio>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<audio src="https://www-youtube.com/whatever"></audio>';
		$target = '<audio></audio>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<video width="320" height="240"><source src="http://player.vimeo.com/something" type="video/mp4" /></video>';
		$target = '<video width="320" height="240"><source src="http://player.vimeo.com/something" type="video/mp4" /></video>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<video width="320" height="240"><source src="http://wrong-site.net/" type="video/mp4" /></video>';
		$target = '<video width="320" height="240"><source type="video/mp4" /></video>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));
	}

	public function testHTMLFilterAllowedClasses()
	{
		config('mediafilter.classes', array());
		$source = '<p class="mytest">Hello World</p>';
		$target = '<p>Hello World</p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		config('mediafilter.classes', array('mytest'));
		$source = '<p class="mytest">Hello World</p>';
		$target = '<p class="mytest">Hello World</p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		config('mediafilter.classes', array());
		$source = '<p class="whatever">Hello World</p>';
		$target = '<p class="whatever">Hello World</p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, true));

		$source = '<p class="foobar whatever zbxe_widget_output">Hello World</p>';
		$target = '<p class="foobar">Hello World</p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, array('foobar')));

		$source = '<p class="zbxe_widget_output">Hello World</p>';
		$target = '<p>Hello World</p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, true));

		$source = '<p class="zbxe_widget_output">Hello World</p>';
		$target = '<p>Hello World</p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, array('zbxe_widget_output')));
	}

	public function testHTMLFilterEditorComponent()
	{
		$source = '<img somekey="somevalue" otherkey="othervalue" onmouseover="alert(\'xss\');" editor_component="component_name" src="./foo/bar.jpg" alt="My Picture" style="width:320px;height:240px;" width="320" height="240" />';
		$target = '<img somekey="somevalue" otherkey="othervalue" editor_component="component_name" src="./foo/bar.jpg" alt="My Picture" style="width:320px;height:240px;" width="320" height="240" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<img somekey="somevalue" otherkey="othervalue" onkeypress="alert(\'xss\');" editor_component="component_name" />';
		$target = '<img somekey="somevalue" otherkey="othervalue" src="" editor_component="component_name" alt="" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<div somekey="somevalue" otherkey="othervalue" onload="alert(\'xss\');" id="foo" class="bar" editor_component="component_name"></div>';
		$target = '<div somekey="somevalue" otherkey="othervalue" id="user_content_foo" editor_component="component_name"></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<div editor_component="component_name" style="width:400px;height:300px;" draggable dropzone contextmenu="whatever"></div>';
		$target = '<div editor_component="component_name" style="width:400px;height:300px;"></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<img somekey="somevalue" otherkey="othervalue" onmouseover="alert(\'xss\');" editor_component="component_name" src="./foo/bar.jpg" alt="My Picture" style="width:320px;height:240px;" width="320" height="240" />';
		$target = '<img src="./foo/bar.jpg" alt="My Picture" style="width:320px;height:240px;" width="320" height="240" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, false, false));

		$source = '<img src="./foo/bar.jpg" alt="Picture" editor_component="component_name" editor_component_property="java Script:alert()" />';
		$target = '<img src="./foo/bar.jpg" alt="Picture" editor_component="component_name" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<img src="./foo/bar.jpg" alt="Picture" editor_component="component_name" rx_encoded_properties="alert()" />';
		$target = '<img src="./foo/bar.jpg" alt="Picture" editor_component="component_name" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<img somekey="somevalue" otherkey="othervalue" onkeypress="alert(\'xss\');" editor_component="component_name" />';
		$target = '';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, false, false));

		$source = '<img src="./foo/bar.jpg" editor_component="x" test="foobar\'s" rx_encoded_properties="baz:baz" rx_editcomp_sequence="2" />';
		$target = '<img test="foobar&#039;s" src="./foo/bar.jpg" editor_component="x" alt="" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<div editor_component="x" custom_key="value"></div>';
		$target = '<div custom_key="value" editor_component="x"></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, false, ['x', 'y', 'z']));

		$source = '<div editor_component="x" custom_key="value"></div>';
		$target = '<div></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, false, []));

		$source = '<div editor_component="poll_maker" poll_srl="not a number" undefined_attr="whatever"></div>';
		$target = '<div editor_component="poll_maker"></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<div editor_component="poll_maker" poll_srl="123" skin="default"></div>';
		$target = '<div poll_srl="123" skin="default" editor_component="poll_maker"></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));
	}

	public function testHTMLFilterWidgetCode()
	{
		$source = '<p>Hello World</p><img class="zbxe_widget_output" widget="content" skin="default" colorset="white" widget_sequence="1234" widget_cache="1m" content_type="document" module_srls="56" list_type="normal" tab_type="none" markup_type="table" page_count="1" option_view="title,regdate,nickname" show_browser_title="Y" show_comment_count="Y" show_trackback_count="Y" show_category="Y" show_icon="Y" show_secret="N" order_target="regdate" order_type="desc" thumbnail_type="crop" />';
		$target = '<p>Hello World</p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<p>Hello World</p><img src="foo.jpg" class="zbxe_widget_output" widget="content" skin="default" colorset="white" widget_sequence="1234" widget_cache="1m" content_type="document" module_srls="56" list_type="normal" tab_type="none" markup_type="table" page_count="1" option_view="title,regdate,nickname" show_browser_title="Y" show_comment_count="Y" show_trackback_count="Y" show_category="Y" show_icon="Y" show_secret="N" order_target="regdate" order_type="desc" thumbnail_type="crop" />';
		$target = '<p>Hello World</p><img src="foo.jpg" alt="" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, true, true, true));

		$source = '<p>Hello World</p><div class="zbxe_widget_output" widget="content" onmouseover="alert(\'xss\');" skin="default" colorset="white" widget_sequence="1234" widget_cache="1m" content_type="document" module_srls="56" list_type="normal" tab_type="none" markup_type="table" page_count="1" option_view="title,regdate,nickname" show_browser_title="Y" show_comment_count="Y" show_trackback_count="Y" show_category="Y" show_icon="Y" show_secret="N" order_target="regdate" order_type="desc" thumbnail_type="crop"></div>';
		$target = '<p>Hello World</p><div></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, true, true, true));

		$source = '<p><img editor_component="x" widget="widgetContent" body="AAAAAAAAAAAAAAAA" /></p>';
		$target = '<p></p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, false, false));

		$source = '<p><img editor_component="x" widget="widgetContent" body="AAAAAAAAAAAAAAAA" /></p>';
		$target = '<p><img body="AAAAAAAAAAAAAAAA" src="" editor_component="x" alt="" /></p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, true, true, true));

		$source = '<div class="zbxe_widget_output" widget="content"></div><div class="zbxe_widget_output" widget="content" widget="content"></div>';
		$target = '<div></div><div></div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source, true, true, true));
	}

	public function testHTMLFilterUserContentID()
	{
		$source = '<p id="foobar">Hello World!</p>';
		$target = '<p id="user_content_foobar">Hello World!</p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<p id="user_content_foobar">Hello World!</p>';
		$target = '<p id="user_content_foobar">Hello World!</p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));
	}

	public function testHTMLFilterMiscellaneous()
	{
		// data-file-srl attribute
		$source = '<p><img src="foo.jpg" alt="foobar" data-file-srl="1234" /></p>';
		$target = '<p><img src="foo.jpg" alt="foobar" data-file-srl="1234" /></p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<p><img src="foo.jpg" alt="foobar" data-file-srl="NaN" /></p>';
		$target = '<p><img src="foo.jpg" alt="foobar" /></p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<p><img src="foo.jpg" alt="foobar" data-file-srl="javascript:xss()" /></p>';
		$target = '<p><img src="foo.jpg" alt="foobar" /></p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<video src="foo.mp4" poster="foo.jpg" data-file-srl="1234"></video>';
		$target = '<video src="foo.mp4" poster="foo.jpg" data-file-srl="1234"></video>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<audio src="foo.mp3" invalid="" data-file-srl="1234"></audio>';
		$target = '<audio src="foo.mp3" data-file-srl="1234"></audio>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		// Other data-* attribute
		$source = '<div data-foo="foobar" data-bar="bazz" style="width:100%;">Hello World</div>';
		$target = '<div style="width:100%;" data-foo="foobar" data-bar="bazz">Hello World</div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<img src="test.jpg" data-file-srl="123" alt="TEST" data-not-properly-encoded="Rhymix\'s Future" width="174" />';
		$target = '<img src="test.jpg" data-file-srl="123" alt="TEST" width="174" data-not-properly-encoded="Rhymix&#039;s Future" />';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<article nonsense="#" data-json="{&quot;foo&quot;:[&quot;bar&quot;,777]}"><p>Hello World<p></article>';
		$target = '<article data-json="{&quot;foo&quot;:[&quot;bar&quot;,777]}"><p>Hello World</p><p></p></article>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<p data-dangerous=" javascript: xss() ">Hello World</p>';
		$target = '<p>Hello World</p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		// Potential CSTI
		$source = '<div editor_component="x" x-init="alert(1)" v-html="alert(1)">Hello World</div>';
		$target = '<div editor_component="x">Hello World</div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<div editor_component="x" ng-focus="alert(1)" hx-get="alert(1)">Hello World</div>';
		$target = '<div editor_component="x">Hello World</div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<div data-dangerous=" java' . "\t" . 'Script: xss() ">Hello World</div>';
		$target = '<div>Hello World</div>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));

		$source = '<p><img editor_component="x" data-file-srl="123" src="test.jpg" alt="test" /></p>';
		$target = '<p><img editor_component="x" data-file-srl="123" src="test.jpg" alt="test" /></p>';
		$this->assertEquals($target, Rhymix\Framework\Filters\HTMLFilter::clean($source));
	}

	public function testHTMLFilterFixMediaUrls()
	{
		$baseurl = '/' . basename(dirname(dirname(dirname(dirname(__DIR__))))) . '/';

		$content = Rhymix\Framework\Filters\HTMLFilter::fixRelativeUrls('<img src="files/attach/foobar.jpg" alt="TEST" />');
		$this->assertEquals('<img src="https://www.rhymix.org' . $baseurl . 'files/attach/foobar.jpg" alt="TEST" />', $content);
		$content = Rhymix\Framework\Filters\HTMLFilter::fixRelativeUrls('<img src="./files/attach/foobar.jpg" editor_component="foobar" />');
		$this->assertEquals('<img src="https://www.rhymix.org' . $baseurl . 'files/attach/foobar.jpg" />', $content);
		$content = Rhymix\Framework\Filters\HTMLFilter::fixRelativeUrls('<img src="' . $baseurl . 'files/attach/foobar.jpg" id="foobar" data-file-srl="2345" />');
		$this->assertEquals('<img src="https://www.rhymix.org' . $baseurl . 'files/attach/foobar.jpg" />', $content);
		$content = Rhymix\Framework\Filters\HTMLFilter::fixRelativeUrls('<img src="//external.site/files/attach/foobar.jpg" alt="TEST" class="zbxe_widget_output" widget="baz" />');
		$this->assertEquals('<img src="//external.site/files/attach/foobar.jpg" alt="TEST" />', $content);
	}
}
