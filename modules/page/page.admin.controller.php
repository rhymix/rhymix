<?php
/* Copyright (C) NAVER <http://www.navercorp.com> */
/**
 * @class  pageAdminController
 * @author NAVER (developers@xpressengine.com)
 * @brief page of the module admin controller class
 */
class PageAdminController extends Page
{
	/**
	 * @brief Initialization
	 */
	function init()
	{
	}

	/**
	 * @brief Add a Page
	 */
	function procPageAdminInsert($mode = 'insert')
	{
		// Get basic request variables
		$args = Context::getRequestVars();
		$args->module = 'page';
		$args->mid = $args->page_name ?? '';
		$args->path = isset($args->path) ? strval($args->path) : '';
		$args->mpath = isset($args->mpath) ? strval($args->mpath) : '';
		unset($args->page_name, $args->content, $args->mcontent, $args->document_srl, $args->mdocument_srl);

		// Check existing module
		if ($mode === 'update')
		{
			$module_info = ModuleModel::getModuleInfoByModuleSrl($args->module_srl);
			if (!$module_info || $module_info->module !== 'page')
			{
				throw new Rhymix\Framework\Exceptions\InvalidRequest;
			}
			$module_grant = ModuleModel::getGrant($module_info, $this->user);
			if (!$module_grant->manager || !$module_grant->can('config:*'))
			{
				throw new Rhymix\Framework\Exceptions\NotPermitted;
			}

			// Preserve existing values
			$args->module = $module_info->module;
			$args->module_srl = $module_info->module_srl;
			$args->page_type = $module_info->page_type;

			// Preserve existing values when updated by module manager
			if (!$this->user->isAdmin())
			{
				$args->domain_srl = $module_info->domain_srl;
				$args->mid = $module_info->mid;
				$args->path = $module_info->path;
				$args->mpath = $module_info->mpath;
				$args->opage_proc_php = $module_info->opage_proc_php;
				$args->opage_proc_tpl = $module_info->opage_proc_tpl;
			}
		}

		// Check paths for outside page
		if ($args->page_type === 'OUTSIDE' && $args->path !== '')
		{
			$output = self::_isAllowedExternalPath($args->path, 'P');
			if (!$output->toBool())
			{
				$this->setError(-1);
				$this->setMessage($output->getMessage());
				$this->setRedirectUrl(Context::get('success_return_url'));
				return;
			}
		}
		if ($args->page_type === 'OUTSIDE' && $args->mpath !== '')
		{
			$output = self::_isAllowedExternalPath($args->mpath, 'M');
			if (!$output->toBool())
			{
				$this->setError(-1);
				$this->setMessage($output->getMessage());
				$this->setRedirectUrl(Context::get('success_return_url'));
				return;
			}
		}
		$args->opage_proc_php = $args->opage_proc_php ?? 'N';
		$args->opage_proc_tpl = $args->opage_proc_tpl ?? 'N';
		if ($args->opage_proc_tpl === 'Y')
		{
			$args->opage_proc_php = 'Y';
		}

		// Set misc settings
		if($args->use_mobile != 'Y') $args->use_mobile = '';
		$args->browser_title = trim(utf8_normalize_spaces($args->browser_title));
		$args->robots_tag = ($args->robots_tag === 'noindex') ? 'noindex' : 'all';
		$args->meta_keywords = $args->meta_keywords ? implode(', ', array_map('trim', explode(',', $args->meta_keywords))) : '';
		$args->meta_description = trim(utf8_normalize_spaces($args->meta_description));

		// Update existing module
		if ($mode === 'update')
		{
			$module_info = ModuleModel::getModuleInfoByModuleSrl($args->module_srl);
			foreach ($args as $key => $val)
			{
				$module_info->{$key} = $val;
			}
			$args = $module_info;
		}

		// Remove unnecessary keys from $args
		$valid_keys = [
			'module' => true,
			'module_srl' => true,
			'module_category_srl' => true,
			'page_type' => true,
			'domain_srl' => true,
			'mid' => true,
			'browser_title' => true,
			'robots_tag' => true,
			'meta_keywords' => true,
			'meta_description' => true,
			'use_mobile' => true,
			'layout_srl' => true,
			'mlayout_srl' => true,
			'page_caching_interval' => true,
			'skin' => true,
			'mskin' => true,
			'path' => true,
			'mpath' => true,
			'opage_proc_php' => true,
			'opage_proc_tpl' => true,
			'content' => true,
			'mcontent' => true,
			'document_srl' => true,
			'mdocument_srl' => true,
		];
		foreach ($args as $key => $val)
		{
			if (!isset($valid_keys[$key]))
			{
				unset($args->{$key});
			}
		}

		switch ($args->page_type)
		{
			case 'WIDGET' :
				{
					unset($args->skin);
					unset($args->mskin);
					unset($args->path);
					unset($args->mpath);
					break;
				}
			case 'ARTICLE' :
				{
					unset($args->page_caching_interval);
					unset($args->path);
					unset($args->mpath);
					break;
				}
			case 'OUTSIDE' :
				{
					unset($args->skin);
					unset($args->mskin);
					break;
				}
		}

		foreach ($args as $key => $value)
		{
			if (!is_int($value) && !is_bool($value) && !in_array($key, ['content','mcontent']))
			{
				$args->{$key} = is_array($value) ? array_map(function($v) { return escape($v, true, true); }, $value) : escape($value, true, true);
			}
		}

		// Insert/update depending on module_srl
		$oModuleController = ModuleController::getInstance();
		if($mode === 'insert')
		{
			$output = $oModuleController->insertModule($args);
			$msg_code = 'success_registed';
		}
		else
		{
			$output = $oModuleController->updateModule($args);
			$msg_code = 'success_updated';
		}

		if(!$output->toBool())
		{
			return $output;
		}

		// Clear cache for outside page
		if ($args->page_type === 'OUTSIDE' && $mode === 'update')
		{
			$cache_files = glob(RX_BASEDIR . sprintf('files/cache/opage/%d.*.php', $args->module_srl));
			foreach ($cache_files as $cache_file)
			{
				Rhymix\Framework\Storage::delete($cache_file);
			}
		}

		$this->add("page", Context::get('page'));
		$this->add('module_srl',$output->get('module_srl'));
		$this->setMessage($msg_code);

		$returnUrl = Context::get('success_return_url') ? Context::get('success_return_url') : getNotEncodedUrl('', 'module', 'admin', 'module_srl', $output->get('module_srl'), 'act', 'dispPageAdminInfo');
		$this->setRedirectUrl($returnUrl);
	}

	/**
	 * @brief Page Modify
	 */
	function procPageAdminUpdate()
	{
		return $this->procPageAdminInsert('update');
	}

	function putDocumentsInPageToArray($target, &$array)
	{
		if(!$target) return;
		preg_match_all('!<img hasContent="true" ([^>]+)!is', $target, $matches);
		$pattern = '!document_srl="(\d+)"!';
		foreach($matches[1] as $match)
		{
			$match2 = null;
			preg_match($pattern, $match, $match2);
			if(count($match2))
			{
				$array[(int)$match2[1]] = 1;
			}
		}
	}

	/**
	 * @brief Save page edits
	 */
	function procPageAdminInsertContent()
	{
		$module_srl = Context::get('module_srl');
		$content = Context::get('content');
		if(!$module_srl) throw new Rhymix\Framework\Exceptions\InvalidRequest;
		$mcontent = Context::get('mcontent');
		$type = Context::get('type');
		// Guhaeom won information page
		$oModuleModel = getModel('module');
		$module_info = $oModuleModel->getModuleInfoByModuleSrl($module_srl);
		if($type == "mobile")
		{
			if(!$mcontent) $mcontent = '';
			$module_info->mcontent = $mcontent;
		}
		else
		{
			if(!isset($content)) $content ='';
			$module_info->content = $content;
		}

		$document_srls = array();
		$this->putDocumentsInPageToArray($module_info->content, $document_srls);
		$this->putDocumentsInPageToArray($module_info->mcontent, $document_srls);

		$oDocumentModel = getModel('document');
		$oDocumentController = getController('document');
		$obj = new stdClass();
		$obj->module_srl = $module_srl;
		$obj->list_count = 0;
		$output = $oDocumentModel->getDocumentList($obj);
		if(count($output->data))
		{
			foreach($output->data as $document)
			{
				if($document_srls[$document->document_srl]) continue;
				$oDocumentController->deleteDocument($document->document_srl, true);
			}
		}
		// Creates an object of the controller module module
		$oModuleController = getController('module');
		// Save
		$output = $oModuleController->updateModule($module_info);
		if(!$output->toBool()) return $output;
		// On the page, change the validity status of the attached file
		$oFileController = getController('file');
		$oFileController->setFilesValid($module_info->module_srl, 'mod');

		$this->add("module_srl", $module_info->module_srl);
		$this->add("page", Context::get('page'));
		$this->add("mid", $module_info->mid);

		// Create cache file
		$this->procPageAdminRemoveWidgetCache();
	}

	/**
	 * @brief Delete page
	 */
	function procPageAdminDelete()
	{
		// Check the target module_srl
		$module_srl = Context::get('module_srl');
		$module_info = ModuleModel::getModuleInfoByModuleSrl($module_srl);
		if (!$module_info || $module_info->module !== 'page')
		{
			throw new Rhymix\Framework\Exceptions\TargetNotFound;
		}
		$module_grant = ModuleModel::getGrant($module_info, $this->user);
		if (!$module_grant->manager || !$module_grant->can('config:*'))
		{
			throw new Rhymix\Framework\Exceptions\NotPermitted;
		}

		// Delete the page
		$oModuleController = getController('module');
		$output = $oModuleController->deleteModule($module_srl);
		if(!$output->toBool()) return $output;

		$this->add('module','page');
		$this->add('page',Context::get('page'));
		$this->setMessage('success_deleted');

		$returnUrl = Context::get('success_return_url') ? Context::get('success_return_url') : getNotEncodedUrl('', 'module', 'admin', 'act', 'dispPageAdminContent');
		$this->setRedirectUrl($returnUrl);
	}

	/**
	 * @brief Additional pages of basic information
	 */
	function procPageAdminInsertConfig()
	{
		// Get the basic information
		$args = Context::getRequestVars();
		// Insert by creating the module Controller object
		$oModuleController = getController('module');
		$output = $oModuleController->insertModuleConfig('page',$args);
		return $output;
	}

	/**
	 * @brief Upload attachments
	 */
	function procUploadFile()
	{
		// Basic variables setting
		$upload_target_srl = Context::get('upload_target_srl');
		$module_srl = Context::get('module_srl');
		// Create the controller object file class
		$oFileController = getController('file');
		$output = $oFileController->insertFile($module_srl, $upload_target_srl);
		// Attachment to the output of the list, java script
		$oFileController->printUploadedFileList($upload_target_srl);
	}

	/**
	 * @brief Delete the attachment
	 * Delete individual files in the editor using
	 */
	function procDeleteFile()
	{
		// Basic variable setting(upload_target_srl and module_srl set)
		$upload_target_srl = Context::get('upload_target_srl');
		$module_srl = Context::get('module_srl');
		$file_srl = Context::get('file_srl');
		// Create the controller object file class
		$oFileController = getController('file');
		if($file_srl) $output = $oFileController->deleteFile($file_srl, $this->grant->manager);
		// Attachment to the output of the list, java script
		$oFileController->printUploadedFileList($upload_target_srl);
	}

	/**
	 * @brief Clear widget cache files of the specified page
	 */
	function procPageAdminRemoveWidgetCache()
	{
		$module_srl = Context::get('module_srl');

		if(!$module_srl) return;

		$oModuleModel = getModel('module');
		$columnList = array('module_srl', 'content');
		$module_info = $oModuleModel->getModuleInfoByModuleSrl($module_srl, $columnList);

		if ($module_info->page_type == 'WIDGET')
		{
			$oWidgetController = WidgetController::getInstance();
			$oWidgetController->recompileWidget($module_info->content . "\n" . $module_info->mcontent, false);
			$cache_files = glob(RX_BASEDIR . sprintf('files/cache/page/%d.*.php', $module_info->module_srl));
			foreach ($cache_files as $cache_file)
			{
				Rhymix\Framework\Storage::delete($cache_file);
			}
		}
		elseif ($module_info->page_type == 'OUTSIDE')
		{
			$cache_files = glob(RX_BASEDIR . sprintf('files/cache/opage/%d.*.php', $module_info->module_srl));
			foreach ($cache_files as $cache_file)
			{
				Rhymix\Framework\Storage::delete($cache_file);
			}
		}

		Rhymix\Framework\Cache::delete('site_and_module:mid_info:' . $module_info->module_srl);
	}

	function procPageAdminArticleDocumentInsert()
	{
		// Check privileges
		$logged_info = Context::get('logged_info');
		$grant = ModuleModel::getGrant($this->module_info, $logged_info);
		if(!$grant->manager && !$grant->modify)
		{
			throw new Rhymix\Framework\Exceptions\NotPermitted;
		}

		$obj = Context::getRequestVars();
		$obj->module_srl = $this->module_info->module_srl;
		$obj->is_notice = 'N';
		unset($obj->extra_vars);

		// If the tile is empty, extract string from the contents.
		$obj->title = escape($obj->title, false);
		if ($obj->title === '')
		{
			$obj->title = escape(cut_str(trim(utf8_normalize_spaces(strip_tags($obj->content))), 20, '...'), false);
		}
		if ($obj->title === '')
		{
			$obj->title = 'Untitled';
		}

		// Check original document
		$oDocument = DocumentModel::getDocument($obj->document_srl);
		if ($oDocument->isExists() && $oDocument->get('module_srl') != $this->module_info->module_srl)
		{
			throw new Rhymix\Framework\Exceptions\NotPermitted;
		}

		// Insert or update document
		$oDocumentController = DocumentController::getInstance();
		if ($oDocument->isExists())
		{
			$output = $oDocumentController->updateDocument($oDocument, $obj);
			if (!$output->toBool())
			{
				return $output;
			}
			$msg_code = 'success_updated';
			$document_srl = $obj->document_srl;
		}
		else
		{
			$output = $oDocumentController->insertDocument($obj);
			if (!$output->toBool())
			{
				return $output;
			}
			$msg_code = 'success_registed';
			$document_srl = $output->get('document_srl');
		}

		// Update module info
		$target = ($obj->isMobile == 'Y') ? 'mdocument_srl' : 'document_srl';
		if(!isset($this->module_info->{$target}) || (isset($this->module_info->{$target}) && $this->module_info->{$target} !== $document_srl))
		{
			$this->module_info->{$target} = $document_srl;
			$oModuleController = ModuleController::getInstance();
			$output = $oModuleController->updateModule($this->module_info);
			if (!$output->toBool())
			{
				return $output;
			}
		}

		// 결과를 리턴
		$this->add('mid', Context::get('mid'));
		$this->add('document_srl', $output->get('document_srl'));
		$this->add('is_mobile', $obj->isMobile);

		// 성공 메세지 등록
		$this->setMessage($msg_code);
	}

	/**
	 * Check if the path to an external page is valid.
	 *
	 * @param string $path
	 * @param string $mode 'P' or 'M'
	 * @return BaseObject
	 */
	protected static function _isAllowedExternalPath(string $path, string $mode = 'P'): BaseObject
	{
		// Normalize the directory separator.
		$path = str_replace('\\', '/', $path);

		// Check for forbidden paths.
		if (preg_match('!(?:^|/)files/(?:attach|cache|config|debug|env|faceOff|locks|member_extra_info|ruleset|site_design|thumbnails)/!i', $path))
		{
			return new BaseObject(-1, $mode === 'P' ? 'msg_invalid_opage_pc_path' : 'msg_invalid_opage_mobile_path');
		}
		if (preg_match('!/\.\./!', ltrim($path, './')))
		{
			return new BaseObject(-1, $mode === 'P' ? 'msg_invalid_opage_pc_path' : 'msg_invalid_opage_mobile_path');
		}

		// Check for forbidden extensions.
		if (preg_match('!(?:image|audio|video)/!i', Rhymix\Framework\MIME::getTypeByFilename($path)))
		{
			return new BaseObject(-1, $mode === 'P' ? 'msg_invalid_opage_pc_path' : 'msg_invalid_opage_mobile_path');
		}

		// Run the check again after resolving any symbolic links.
		if (!preg_match('!^https?://!i', $path))
		{
			if (!Rhymix\Framework\Storage::isFile($path))
			{
				return new BaseObject(-1, $mode === 'P' ? 'msg_not_found_opage_pc_path' : 'msg_not_found_opage_mobile_path');
			}
			$realpath = realpath($path);
			if ($realpath !== $path)
			{
				$output = self::_isAllowedExternalPath($realpath, $mode);
				if (!$output->toBool())
				{
					return $output;
				}
			}
		}

		return new BaseObject;
	}
}
/* End of file page.admin.controller.php */
/* Location: ./modules/page/page.admin.controller.php */
