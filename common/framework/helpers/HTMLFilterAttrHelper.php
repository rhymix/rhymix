<?php

namespace Rhymix\Framework\Helpers;

use HTMLPurifier_AttrDef;
use HTMLPurifier_Config;
use HTMLPurifier_Context;

/**
 * Custom attribute validator for HTMLPurifier.
 */
class HTMLFilterAttrHelper extends HTMLPurifier_AttrDef
{
	/**
	 * The type of the custom validator.
	 *
	 * @var string
	 */
	protected string $_type;

	/**
	 * List of allowed values.
	 *
	 * @var array
	 */
	protected array $_allowed_values;

	/**
	 * Constructor for custom validation.
	 *
	 * @param string $type
	 * @param array $allowed_values
	 */
	public function __construct(string $type, array $allowed_values = [])
	{
		$this->_type = $type;
		$this->_allowed_values = $allowed_values;
	}

	/**
	 * Validate the attribute value.
	 *
	 * @param string $string
	 * @param HTMLPurifier_Config $config
	 * @param HTMLPurifier_Context $context
	 * @return string|false
	 */
	public function validate($string, $config, $context)
	{
		switch ($this->_type)
		{
			case 'Word':
				return preg_match('/^\w+$/', $string) ? $string : false;

			case 'SemicolonDelimitedList':
				$values = array_map('trim', explode(';', strtolower($string)));
				$values = array_unique(array_intersect($values, $this->_allowed_values));
				$values = count($values) ? implode('; ', $values) : false;
				return $values;

			case 'SpaceDelimitedList':
				$values = array_map('trim', preg_split('/\s+/', strtolower($string)));
				$values = array_unique(array_intersect($values, $this->_allowed_values));
				$values = count($values) ? implode(' ', $values) : false;
				return $values;

			default:
				return false;
		}
	}
}
