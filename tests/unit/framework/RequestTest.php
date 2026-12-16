<?php

class RequestTest extends \Codeception\Test\Unit
{
	public function testRequest()
	{
		$r = new Rhymix\Framework\Request('POST', 'board', 'www.rhymix.org', 'https');
		$this->assertEquals('POST', $r->getMethod());
		$this->assertEquals('https://www.rhymix.org' . \RX_BASEURL . 'board', $r->getFullUrl());

		$this->assertEquals(200, $r->getRouteStatus());
		$r->setRouteStatus(404);
		$this->assertEquals(404, $r->getRouteStatus());
	}

	public function testRouteOptions()
	{
		$r = new Rhymix\Framework\Request();
		$this->assertTrue($r->getRouteOption('cache_control'));
		$this->assertTrue($r->getRouteOption('check_csrf'));

		$r->setRouteOption('cache_control', false);
		$this->assertFalse($r->getRouteOption('cache_control'));
		$this->assertNull($r->getRouteOption('no_such_option'));
	}

	public function testRequestVars()
	{
		$r = new Rhymix\Framework\Request();

		$r->set('foo', 'bar');
		$this->assertEquals('bar', $r->get('foo'));
		$r->set('foo', null);
		$this->assertNull($r->get('foo'));

		$r->setAll(['foo' => 'baz', 'isnull' => null]);
		$all = $r->getAll();
		$this->assertEquals('baz', $all->foo);
		$this->assertFalse(isset($all->isnull));

		$r->setAll([
			'foo' => 42.195,
			'bar' => ['hello', '4world'],
			'rhymix' => 'CMS,Framework|@|XE',
			'yes' => 'Y',
			'no' => 0,
		]);

		$this->assertEquals(42.195, $r->get('foo'));
		$this->assertEquals(42, $r->get('foo', 'int'));

		$this->assertEquals(['hello', '4world'], $r->get('bar'));
		$this->assertEquals(['hello', '4world'], $r->get('bar', 'string[]'));
		$this->assertEquals([0, 4], $r->get('bar', 'int[]'));
		$this->assertEquals('hello,4world', $r->get('bar', 'string'));
		$this->assertEquals(0.0, $r->get('bar', 'float'));

		$this->assertEquals('CMS,Framework|@|XE', $r->get('rhymix', 'string'));
		$this->assertEquals(['CMS', 'Framework', 'XE'], $r->get('rhymix', 'string[]'));
		$this->assertEquals(0, $r->get('rhymix', 'int'));

		$this->assertEquals('Y', $r->get('yes'));
		$this->assertEquals(true, $r->get('yes', 'bool'));
		$this->assertEquals(0, $r->get('no', 'int'));
		$this->assertEquals(false, $r->get('no', 'bool'));
	}
}
