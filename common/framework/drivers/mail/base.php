<?php

namespace Rhymix\Framework\Drivers\Mail;

use Rhymix\Framework\Drivers\MailInterface;
use Rhymix\Framework\Mail;

/**
 * The base class for other mail drivers.
 *
 * @phpstan-consistent-constructor
 */
abstract class Base implements MailInterface
{
	/**
	 * The configuration is stored here.
	 */
	protected $_config = null;

	/**
	 * The mailer instance is stored here.
	 */
	protected $_mailer = null;

	/**
	 * Direct invocation of the constructor is not permitted.
	 *
	 * @param array $config
	 */
	protected function __construct(array $config)
	{
		$this->_config = $config;
	}

	/**
	 * Create a new instance of the current mail driver, using the given settings.
	 *
	 * @param array $config
	 * @return MailInterface
	 */
	public static function getInstance(array $config): MailInterface
	{
		return new static($config);
	}

	/**
	 * Get the human-readable name of this mail driver.
	 *
	 * @return string
	 */
	public static function getName()
	{
		return class_basename(get_called_class());
	}

	/**
	 * Get the list of configuration fields required by this mail driver.
	 *
	 * @return array
	 */
	public static function getRequiredConfig()
	{
		return array();
	}

	/**
	 * Get the list of optional configuration fields.
	 *
	 * @return array
	 */
	public static function getOptionalConfig()
	{
		return array();
	}

	/**
	 * Get the list of API types supported by this mail driver.
	 *
	 * @return array
	 */
	public static function getAPITypes()
	{
		return array();
	}

	/**
	 * Get the SPF hint.
	 *
	 * @return string
	 */
	public static function getSPFHint()
	{
		return '';
	}

	/**
	 * Get the DKIM hint.
	 *
	 * @return string
	 */
	public static function getDKIMHint()
	{
		return '';
	}

	/**
	 * Check if the current mail driver is supported on this server.
	 *
	 * This method returns true on success and false on failure.
	 *
	 * @return bool
	 */
	public static function isSupported()
	{
		return false;
	}

	/**
	 * Send a message.
	 *
	 * This method returns true on success and false on failure.
	 *
	 * @param Mail $message
	 * @return bool
	 */
	public function send(Mail $message)
	{
		return false;
	}
}
