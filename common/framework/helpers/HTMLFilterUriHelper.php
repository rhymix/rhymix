<?php

namespace Rhymix\Framework\Helpers;

use Rhymix\Framework\Filters\MediaFilter;
use HTMLPurifier_URI;
use HTMLPurifier_URIFilter;
use HTMLPurifier_Config;
use HTMLPurifier_Context;

/**
 * Custom URI filter for HTMLPurifier.
 */
class HTMLFilterUriHelper extends HTMLPurifier_URIFilter
{
	/**
	 * Name of the filter.
	 */
	public $name = 'Rhymix_HTMLFilterUriHelper';

	/**
	 * Static cache for the MediaFilter regexp.
	 */
	protected static $media_filter_regexp = null;

	/**
	 * List of elements that are subject to media filter checks.
	 */
	protected static $_media_elements = ['object', 'embed', 'param', 'audio', 'video', 'source', 'track'];

	/**
	 * List of attributes that are subject to media filter checks.
	 */
	protected static $_media_attrs = ['src', 'href', 'data', 'url', 'movie', 'source'];

	/**
	 * List of acts to allow even if they start with 'proc'.
	 */
	protected static $_allow_acts = ['procFileDownload'];

	/**
	 * List of acts to deny even if they start with 'disp'.
	 */
	protected static $_deny_acts = ['dispMemberLogout', 'dispLayoutPreview'];

	/**
	 * The custom filter implementation.
	 *
	 * @param HTMLPurifier_URI &$uri
	 * @param HTMLPurifier_Config $config
	 * @param HTMLPurifier_Context $context
	 * @return bool
	 */
	public function filter(&$uri, $config, $context)
	{
		// Remove URLs that are NOT in the media filter whitelist.
		$token = $context->get('CurrentToken', true);
		$element = $token ? strtolower($token->name) : null;
		$attr = strtolower($context->get('CurrentAttr', true) ?: '');
		$full_uri = $uri->toString();
		if ($element && in_array($element, self::$_media_elements) && $attr && in_array($attr, self::$_media_attrs))
		{
			if (self::$media_filter_regexp === null)
			{
				self::$media_filter_regexp = MediaFilter::getWhitelistRegex();
			}
			if (preg_match('!^(https?:)?//!i', $full_uri) && !preg_match(self::$media_filter_regexp, $full_uri))
			{
				return false;
			}
		}

		// Remove URLs that may be CSRF attempts on Rhymix.
		$normalized_uri = preg_replace('/[\pZ\pC]+/u', '', html_entity_decode(rawurldecode($full_uri)));
		if (preg_match('!\bact=((disp|proc)[^&]+)!i', $normalized_uri, $matches))
		{
			$act = $matches[1];
			if (!in_array($act, self::$_allow_acts) && (in_array($act, self::$_deny_acts) || $matches[2] === 'proc'))
			{
				return false;
			}
		}

		return true;
	}
}
