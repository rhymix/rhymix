<?php

namespace Rhymix\Framework;

/**
 * The image class.
 */
class Image
{
	/**
	 * Known image types.
	 */
	const IMAGE_TYPES = [
		IMAGETYPE_GIF => 'gif',
		IMAGETYPE_JPEG => 'jpg',
		IMAGETYPE_JPEG2000 => 'jp2',
		IMAGETYPE_PNG => 'png',
		IMAGETYPE_WEBP => 'webp',
		IMAGETYPE_BMP => 'bmp',
		IMAGETYPE_PSD => 'psd',
		IMAGETYPE_ICO => 'ico',
	];

	/**
	 * Check if a file is an image
	 *
	 * @param string $filename
	 * @return bool
	 */
	public static function isImage(string $filename): bool
	{
		return preg_match('!^image/!', MIME::getContentType($filename));
	}

	/**
	 * Check if a file is an animated GIF.
	 *
	 * @param string $filename
	 * @return bool
	 */
	public static function isAnimatedGIF(string $filename): bool
	{
		if (MIME::getContentType($filename) !== 'image/gif')
		{
			return false;
		}
		if (!$fp = @fopen($filename, 'rb'))
		{
			return false;
		}
		$frames = 0;
		while (!feof($fp) && $frames < 2)
		{
			$frames += preg_match_all('#\x00\x21\xF9\x04.{4}\x00[\x2C\x21]#s', fread($fp, 1024 * 16) ?: '');
			if (!feof($fp))
			{
				fseek($fp, -9, SEEK_CUR);
			}
		}
		fclose($fp);
		return $frames > 1;
	}

	/**
	 * Check if a file is an animated WebP.
	 *
	 * @param string $filename
	 * @return bool
	 */
	public static function isAnimatedWebP(string $filename): bool
	{
		if (!$fp = @fopen($filename, 'rb'))
		{
			return false;
		}
		$buff = fread($fp, 64);
		fclose($fp);
		return preg_match('/^RIFF....WEBPVP8X[\x00-\xff]{14}ANIM/s', $buff) > 0;
	}

	/**
	 * Get image information
	 *
	 * @param string $filename
	 * @return ?array
	 */
	public static function getImageInfo(string $filename): ?array
	{
		// magick identify -format "%m %G bits:%z frames:%n rotate:%[exif:Orientation]\n" $filename
		if (!$image_info = @getimagesize($filename))
		{
			return null;
		}

		// Prepare basic information about the image.
		$result = [
			'width' => $image_info[0],
			'height' => $image_info[1],
			'type' => self::IMAGE_TYPES[$image_info[2]] ?? null,
			'bits' => $image_info['bits'] ?? null,
			'channels' => $image_info['channels'] ?? null,
			'rotate' => 0,
		];

		// Add rotation information for JPG images, if EXIF data is available.
		if ($result['type'] === 'jpg' && function_exists('exif_read_data'))
		{
			$exif = @exif_read_data($filename);
			if ($exif && isset($exif['Orientation']))
			{
				switch ($exif['Orientation'])
				{
					case 3: $result['rotate'] = 180; break;
					case 6: $result['rotate'] = 270; break;
					case 8: $result['rotate'] = 90; break;
					default: $result['rotate'] = 0; break;
				}
			}
		}

		return $result;
	}
}
