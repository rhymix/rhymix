<?php

class ContextTest extends \Codeception\Test\Unit
{
    /**
     * @var \UnitTester
     */
    protected $tester;

    protected function _before()
    {
    }

    protected function _after()
    {
		// Reinitialization after test
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_GET = $_POST = $_REQUEST = array();
		unset($GLOBALS['HTTP_RAW_POST_DATA']);
        unset($_SERVER['HTTP_ACCEPT']);
		Context::clearRequestVars();
		Context::clearUserVars();
        Context::setRequestMethod();
		Context::setRequestArguments();
    }

    public function testGetInstance()
    {
        $this->assertInstanceOf('Context', Context::getInstance());
        $this->assertSame(Context::getInstance(), Context::getInstance());
    }

    public function testSetGetVars()
    {
        $this->assertEquals(Context::get('var1'), null);
        Context::getInstance()->context = new stdClass;
        Context::set('var1', 'val1');
        $this->assertEquals(Context::get('var1'), 'val1');

        Context::set('var2', 'val2');
        $this->assertSame(Context::get('var2'), 'val2');

        Context::set('var3', 'val3');
        $data = new stdClass();
        $data->var1 = 'val1';
        $data->var2 = 'val2';
        $this->assertEquals(Context::gets('var1','var2'), $data);
        $data->var3 = 'val3';
        $this->assertEquals('val1', Context::getAll()->var1);
        $this->assertEquals('val2', Context::getAll()->var2);
        $this->assertEquals('val3', Context::getAll()->var3);
    }

    public function testAddGetBodyClass()
    {
        $this->assertEquals(Context::getBodyClass(), '');
        Context::addBodyClass('red');
        $this->assertEquals(Context::getBodyClass(), ' class="red"');
        Context::addBodyClass('green');
        $this->assertEquals(Context::getBodyClass(), ' class="red green"');
        Context::addBodyClass('blue');
        $this->assertEquals(Context::getBodyClass(), ' class="red green blue"');
        Context::addBodyClass('yellow');
        $this->assertEquals(Context::getBodyClassList(), ['red', 'green', 'blue', 'yellow']);

        // remove class manually
        Context::removeBodyClass('yellow');
        $this->assertEquals(Context::getBodyClassList(), ['red', 'green', 'blue']);

        // remove duplicated class
        Context::addBodyClass('red');
        $this->assertEquals(Context::getBodyClass(), ' class="red green blue"');
        $this->assertEquals(Context::getBodyClassList(), ['red', 'green', 'blue']);
    }

	public function testSetRequestMethod()
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_GET = $_REQUEST = array('foo' => 'bar');
		$_POST = array();
		Context::clearRequestVars();
		Context::clearUserVars();
        Context::setRequestMethod();
		Context::setRequestArguments();
		$this->assertEquals('GET', Context::getRequestMethod());
		$this->assertEquals('bar', Context::getRequestVars()->foo);

		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_GET = array('foo' => 'barrr', 'xe_js_callback' => 'callback12345');
		$_POST = array();
		$_REQUEST = array('foo' => 'barrr');
		Context::clearRequestVars();
		Context::clearUserVars();
        Context::setRequestMethod();
		Context::setRequestArguments();
		$this->assertEquals('JS_CALLBACK', Context::getRequestMethod());
		$this->assertEquals('barrr', Context::getRequestVars()->foo);

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_GET = $_REQUEST = array('foo' => 'bazz');  // Request method is POST but actual values are given as GET
		$_POST = array();
		Context::clearRequestVars();
		Context::clearUserVars();
        Context::setRequestMethod();
		Context::setRequestArguments();
		$this->assertEquals('POST', Context::getRequestMethod());
		$this->assertNull(Context::getRequestVars()->foo ?? null);
		$this->assertNull(Context::get('foo'));  // This is different from XE behavior

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_GET = array();
		$_POST = $_REQUEST = array('foo' => 'rhymixtest');
		Context::clearRequestVars();
		Context::clearUserVars();
        Context::setRequestMethod();
		Context::setRequestArguments();
		$this->assertEquals('POST', Context::getRequestMethod());
		$this->assertEquals('rhymixtest', Context::getRequestVars()->foo);

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_GET = $_POST = $_REQUEST = array();
		$GLOBALS['HTTP_RAW_POST_DATA'] = '<?xml version="1.0" encoding="utf-8" ?><methodCall><params><foo>TestRhymix</foo></params></methodCall>';
		Context::clearRequestVars();
		Context::clearUserVars();
        Context::setRequestMethod();
		Context::setRequestArguments();
		$this->assertEquals('XMLRPC', Context::getRequestMethod());
		$this->assertEquals('TestRhymix', Context::getRequestVars()->foo);

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_GET = $_POST = $_REQUEST = array();
		$GLOBALS['HTTP_RAW_POST_DATA'] = 'foo=JSON_TEST';  // Not actual JSON
        $_SERVER['HTTP_ACCEPT'] = 'application/json';
		Context::clearRequestVars();
		Context::clearUserVars();
        Context::setRequestMethod();
		Context::setRequestArguments();
		$this->assertEquals('JSON', Context::getRequestMethod());
		$this->assertEquals('JSON_TEST', Context::getRequestVars()->foo);

        Context::setRequestMethod('POST');
		$_GET = $_POST = $_REQUEST = array();
		unset($GLOBALS['HTTP_RAW_POST_DATA']);
        unset($_SERVER['HTTP_ACCEPT']);
		Context::clearRequestVars();
		Context::clearUserVars();
        Context::setRequestMethod();
		Context::setRequestArguments();
        $this->assertEquals('POST', Context::getRequestMethod());

        Context::setRequestMethod('POST');
		$_GET = array();
		$_POST = $_REQUEST = array('foo' => 'legacy', '_rx_ajax_compat' => 'XMLRPC');
		$GLOBALS['HTTP_RAW_POST_DATA'] = http_build_query($_POST);
		$_SERVER['HTTP_ACCEPT'] = 'application/json';
		Context::clearRequestVars();
		Context::clearUserVars();
        Context::setRequestMethod();
		Context::setRequestArguments();
        $this->assertEquals('XMLRPC', Context::getRequestMethod());
		$this->assertEquals('legacy', Context::getRequestVars()->foo);
	}

	public function testSetRequestArguments()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST = [
			'foo' => 'bar',
			'member_srl' => '123',
			'empty_string' => '',
			'null_value' => null,
			'zero' => 0,
			'array' => ['apples', 'bananas', '', '', 'oranges'],
			'dict' => ['key1' => 'value1', 'key2' => 'value2', 'key3' => ''],
			'empty_array' => [],
			'empty_string_array' => [''],
			'empty_nested_array' => [['', ['']]],
			'nested_array' => [
				'fruit' => ['A' => 'apples', 'B' => '<"bananas">'],
				'vegetable' => ['C' => 'carrot', 'D' => '', 'E' => ['eggplant' => 75]],
			],
			'stray_object' => (object)['key' => 'value'],
			'success_return_url' => 'https://www.example.com/',
			'error_return_url' => '/index.php?module=foo&amp;act=test',
			'_rx_ajax_compat' => 'JSON',
		];

        Context::setRequestMethod('POST');
		Context::setRequestArguments();

		$this->assertEquals('bar', Context::get('foo'));
		$this->assertEquals(123, Context::get('member_srl'));
		$this->assertNull(Context::get('empty_string'));
		$this->assertNull(Context::get('null_value'));
		$this->assertEquals(0, Context::get('zero'));

		$this->assertEquals([0 => 'apples', 1 => 'bananas', 4 => 'oranges'], Context::get('array'));
		$this->assertEquals(['key1' => 'value1', 'key2' => 'value2'], Context::get('dict'));
		$this->assertNull(Context::get('empty_array'));
		$this->assertNull(Context::get('empty_string_array'));
		$this->assertNull(Context::get('empty_nested_array'));
		$this->assertEquals([
			'fruit' => ['A' => 'apples', 'B' => '<"bananas">'],
			'vegetable' => ['C' => 'carrot', 'E' => ['eggplant' => 75]],
		], Context::get('nested_array'));
		$this->assertEquals(['key' => 'value'], Context::get('stray_object'));
		$this->assertEquals('value', Context::getRequestVars()->stray_object['key']);

		$this->assertNull(Context::get('success_return_url'));
		$this->assertEquals('/index.php?module=foo&act=test', Context::get('error_return_url'));
		$this->assertNull(Context::get('_rx_ajax_compat'));
	}

    public function testSetResponseMethod()
    {
        $this->assertEquals(Context::getResponseMethod(), 'HTML');

        Context::setRequestMethod('JSON');
        $this->assertEquals(Context::getResponseMethod(), 'JSON');

        Context::setResponseMethod('WRONG_TYPE');
        $this->assertEquals(Context::getResponseMethod(), 'HTML');

        Context::setResponseMethod('XMLRPC');
        $this->assertEquals(Context::getResponseMethod(), 'XMLRPC');

        Context::setResponseMethod('HTML');
        $this->assertEquals(Context::getResponseMethod(), 'HTML');
    }

    public function testDefaultPlugin()
    {
        $this->assertTrue(Context::isDefaultPlugin('board', 'module'));
		$this->assertFalse(Context::isDefaultPlugin('board', 'widget'));
		$this->assertTrue(Context::isDefaultPlugin('xedition', 'layout'));
		$this->assertFalse(Context::isDefaultPlugin('xedition', 'addon'));
	}

    public function testBlacklistedPlugin()
    {
        $this->assertTrue(Context::isBlacklistedPlugin('autolang'));
		$this->assertFalse(Context::isBlacklistedPlugin('autolang', 'module'));
		$this->assertFalse(Context::isBlacklistedPlugin('document'));
		$this->assertTrue(Context::isBlacklistedPlugin('jquerycdn', 'addon'));
	}

    public function testReservedWord()
    {
        $this->assertTrue(Context::isReservedWord('mid'));
		$this->assertFalse(Context::isReservedWord('foo'));
	}
}
