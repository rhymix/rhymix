<?php
/* Copyright (C) NAVER <http://www.navercorp.com> */

/**
 * @class  boardAdminController
 * @author NAVER (developers@xpressengine.com)
 * @brief  board module admin controller class
 **/

class BoardAdminController extends Board {

	/**
	 * @brief initialization
	 **/
	function init()
	{

	}

	/**
	 * @brief insert borad module
	 **/
	function procBoardAdminInsertBoard($args = null)
	{
		// generate module model/controller object
		$oModuleController = getController('module');

		// setup the board module infortmation
		$args = Context::getRequestVars();
		$args->module = 'board';
		$args->mid = $args->board_name;
		if(is_array($args->use_status)) $args->use_status = implode('|@|', $args->use_status);
		unset($args->board_name);

		// Get existing module info
		$args->module_srl = intval($args->module_srl);
		if ($args->module_srl)
		{
			$module_info = ModuleModel::getModuleInfoByModuleSrl($args->module_srl);
			if (!$module_info || $module_info->module !== 'board' || $module_info->module_srl != $args->module_srl)
			{
				throw new Rhymix\Framework\Exceptions\TargetNotFound;
			}
			$module_grant = ModuleModel::getGrant($module_info, $this->user);
			if (!$module_grant->manager || !$module_grant->can('config:*'))
			{
				throw new Rhymix\Framework\Exceptions\NotPermitted;
			}

			// Preserve existing values when updated by module manager
			if (!$this->user->isAdmin())
			{
				$args->domain_srl = $module_info->domain_srl;
				$args->mid = $module_info->mid;
			}
		}
		else
		{
			$module_info = null;
		}

		// setup extra_order_target
		$extra_order_target = array();
		if($args->module_srl)
		{
			$oDocumentModel = getModel('document');
			$module_extra_vars = $oDocumentModel->getExtraKeys($args->module_srl);
			foreach($module_extra_vars as $oExtraItem)
			{
				$extra_order_target[$oExtraItem->eid] = $oExtraItem->name;
			}
		}

		// setup other variables
		if($args->except_notice != 'Y') $args->except_notice = 'N';
		if($args->use_bottom_list != 'Y') $args->use_bottom_list = 'N';
		if($args->skip_bottom_list_for_olddoc != 'Y') $args->skip_bottom_list_for_olddoc = 'N';
		if($args->skip_bottom_list_for_robot != 'Y') $args->skip_bottom_list_for_robot = 'N';
		if($args->use_anonymous != 'Y') $args->use_anonymous = 'N';
		if($args->anonymous_except_admin != 'Y') $args->anonymous_except_admin = 'N';
		if($args->consultation != 'Y') $args->consultation = 'N';

		// Protection settings
		if ($args->protect_content != 'Y') $args->protect_content = 'N';
		if ($args->protect_document_regdate === 'Y')
		{
			$args->protect_document_regdate = intval($args->protect_document_regdate_limit ?? 0) ?: null;
		}
		if ($args->protect_comment_regdate === 'Y')
		{
			$args->protect_comment_regdate = intval($args->protect_comment_regdate_limit ?? 0) ?: null;
		}
		unset($args->protect_document_regdate_limit);
		unset($args->protect_comment_regdate_limit);

		// Admin protection settings
		if($this->user->isAdmin())
		{
			if($args->protect_admin_content_update != 'Y') $args->protect_admin_content_update = 'N';
			if($args->protect_admin_content_delete != 'Y') $args->protect_admin_content_delete = 'N';
		}
		else
		{
			if($module_info)
			{
				$args->protect_admin_content_update = $module_info->protect_admin_content_update;
				$args->protect_admin_content_delete = $module_info->protect_admin_content_delete;
			}
			else
			{
				$args->protect_admin_content_update = 'N';
				$args->protect_admin_content_delete = 'N';
			}
		}

		if(!in_array($args->order_target,$this->order_target) && !array_key_exists($args->order_target, $extra_order_target)) $args->order_target = 'list_order';
		if(!in_array($args->order_type, array('asc', 'desc'))) $args->order_type = 'asc';

		$args->skip_bottom_list_days = max(0, intval($args->skip_bottom_list_days));
		$args->browser_title = trim(utf8_normalize_spaces($args->browser_title));
		$args->robots_tag = ($args->robots_tag === 'noindex') ? 'noindex' : 'all';
		$args->meta_keywords = $args->meta_keywords ? implode(', ', array_map('trim', explode(',', $args->meta_keywords))) : '';
		$args->meta_description = trim(utf8_normalize_spaces($args->meta_description));
		if ($this->user->isAdmin())
		{
			$args->header_text = Rhymix\Modules\Admin\Models\Utility::cleanHeaderAndFooterScripts($args->header_text ?? '');
			$args->footer_text = Rhymix\Modules\Admin\Models\Utility::cleanHeaderAndFooterScripts($args->footer_text ?? '');
			$args->mobile_header_text = Rhymix\Modules\Admin\Models\Utility::cleanHeaderAndFooterScripts($args->mobile_header_text ?? '');
			$args->mobile_footer_text = Rhymix\Modules\Admin\Models\Utility::cleanHeaderAndFooterScripts($args->mobile_footer_text ?? '');
		}
		else
		{
			$args->header_text = $module_info->header_text ?? '';
			$args->footer_text = $module_info->footer_text ?? '';
			$args->mobile_header_text = $module_info->mobile_header_text ?? '';
			$args->mobile_footer_text = $module_info->mobile_footer_text ?? '';
		}

		$args->admin_mail = implode(', ', array_map('trim', explode(',', $args->admin_mail ?? '')));

		// Escape all values except for HTML in header and footer texts
		foreach ($args as $key => $value)
		{
			if (!in_array($key, ['header_text', 'footer_text', 'mobile_header_text', 'mobile_footer_text']) && !is_int($value) && !is_bool($value))
			{
				$args->{$key} = is_array($value) ? array_map(function($v) { return escape($v, true, true); }, $value) : escape($value, true, true);
			}
		}

		// preserve existing config
		if ($args->module_srl)
		{
			$args->include_modules = $module_info->include_modules;
			$args->include_days = $module_info->include_days;
			$args->include_notice = $module_info->include_notice;
			$args->hide_category = $module_info->hide_category;
			$args->allow_no_category = $module_info->allow_no_category;
		}
		else
		{
			$args->include_modules = [];
			$args->include_days = 0;
			$args->include_notice = 'N';
			$args->hide_category = 'N';
			$args->allow_no_category = 'N';
		}

		// Remove unnecessary keys from $args
		$global_keys = ['module', 'module_srl', 'module_category_srl', 'mid', 'domain_srl'];
		foreach ($args as $key => $val)
		{
			if (!isset(BoardModel::DEFAULT_MODULE_CONFIG[$key]) && !in_array($key, $global_keys))
			{
				unset($args->{$key});
			}
		}

		// insert/update the board module based on module_srl
		if (!$args->module_srl)
		{
			$output = $oModuleController->insertModule($args);
			$msg_code = 'success_registed';
		}
		else
		{
			$output = $oModuleController->updateModule($args);
			$msg_code = 'success_updated';
		}

		if (!$output->toBool())
		{
			return $output;
		}

		// setup list config
		$list = explode(',',Context::get('list'));
		if(count($list))
		{
			$list_arr = array();
			foreach($list as $val)
			{
				$val = trim($val);
				if(!$val) continue;
				if(substr($val,0,10)=='extra_vars') $val = substr($val,10);
				$list_arr[] = escape($val, false);
			}
			$oModuleController = getController('module');
			$oModuleController->insertModulePartConfig('board', $output->get('module_srl'), $list_arr);
		}

		$this->setMessage($msg_code);
		if (Context::get('success_return_url')){
			changeValueInUrl('mid', $args->mid, $module_info->mid);
			$this->setRedirectUrl(Context::get('success_return_url'));
		}else{
			$this->setRedirectUrl(getNotEncodedUrl('', 'module', 'admin', 'act', 'dispBoardAdminBoardInfo', 'module_srl', $output->get('module_srl')));
		}
	}

	/**
	 * Board info update in basic setup page
	 * @return void
	 */
	public function procBoardAdminUpdateBoard()
	{
		$args = Context::getRequestVars();

		// for board info
		$args->module = 'board';
		$args->mid = $args->board_name;
		if(is_array($args->use_status))
		{
			$args->use_status = implode('|@|', $args->use_status);
		}
		unset($args->board_name);

		if(!in_array($args->order_target, $this->order_target))
		{
			$args->order_target = 'list_order';
		}
		if(!in_array($args->order_type, array('asc', 'desc')))
		{
			$args->order_type = 'asc';
		}

		$oModuleController = getController('module');
		$output = $oModuleController->updateModule($args);

		// for grant info, Register Admin ID
		$oModuleController->deleteAdminId($args->module_srl);
		if($args->admin_member)
		{
			$admin_members = explode(',',$args->admin_member);
			for($i=0;$i<count($admin_members);$i++)
			{
				$admin_id = trim($admin_members[$i]);
				if(!$admin_id) continue;
				$oModuleController->insertAdminId($args->module_srl, $admin_id);
			}
		}
	}

	/**
	 * @brief delete the board module
	 **/
	function procBoardAdminDeleteBoard()
	{
		// Check the target module_srl
		$module_srl = Context::get('module_srl');
		$module_info = ModuleModel::getModuleInfoByModuleSrl($module_srl);
		if (!$module_info || $module_info->module !== 'board')
		{
			throw new Rhymix\Framework\Exceptions\TargetNotFound;
		}
		$module_grant = ModuleModel::getGrant($module_info, $this->user);
		if (!$module_grant->manager || !$module_grant->can('config:*'))
		{
			throw new Rhymix\Framework\Exceptions\NotPermitted;
		}

		// Delete the module
		$oModuleController = getController('module');
		$output = $oModuleController->deleteModule($module_srl);
		if(!$output->toBool()) return $output;

		$this->add('module','board');
		$this->add('page',Context::get('page'));
		$this->setMessage('success_deleted');
	}

	/**
	 * Save settings for combined board.
	 */
	public function procBoardAdminInsertCombinedConfig()
	{
		$vars = Context::getRequestVars();
		$module_srl = intval($vars->target_module_srl);
		$include_modules = array_map('intval', $vars->include_modules ?: []);
		$include_days = max(0, floatval($vars->include_days));
		$include_notice = $vars->include_notice === 'Y' ? 'Y' : 'N';

		$module_info = ModuleModel::getModuleInfoByModuleSrl($module_srl);
		if (!$module_info)
		{
			throw new Rhymix\Framework\Exceptions\TargetNotFound;
		}
		$module_grant = ModuleModel::getGrant($module_info, $this->user);
		if (!$module_grant->manager || !$module_grant->can('config:*'))
		{
			throw new Rhymix\Framework\Exceptions\NotPermitted;
		}

		$module_info->include_modules = implode(',', array_filter($include_modules, function($item) {
			return $item > 0;
		}));
		$module_info->include_days = floatval(number_format($include_days, 2, '.', ''));
		$module_info->include_notice = $include_notice;

		$output = ModuleController::getInstance()->updateModule($module_info);
		if (!$output->toBool())
		{
			return $output;
		}

		$this->setMessage('success_updated');
		if (Context::get('success_return_url'))
		{
			$this->setRedirectUrl(Context::get('success_return_url'));
		}
		else
		{
			$this->setRedirectUrl(getNotEncodedUrl('', 'module', 'admin', 'act', 'dispBoardAdminBoardAdditionSetup', 'module_srl', $module_srl));
		}
	}

	function procBoardAdminSaveCategorySettings()
	{
		$module_srl = Context::get('module_srl');
		$mid = Context::get('mid');

		$oModuleModel = getModel('module');
		$module_info = $oModuleModel->getModuleInfoByModuleSrl($module_srl);
		if($module_info->mid != $mid)
		{
			throw new Rhymix\Framework\Exceptions\InvalidRequest;
		}

		$module_info->hide_category = Context::get('hide_category') == 'Y' ? 'Y' : 'N';
		$module_info->allow_no_category = Context::get('allow_no_category') == 'Y' ? 'Y' : 'N';
		$oModuleController = getController('module'); /* @var $oModuleController moduleController */
		$output = $oModuleController->updateModule($module_info);
		if(!$output->toBool())
		{
			return $output;
		}

		$this->setMessage('success_updated');
		if (Context::get('success_return_url'))
		{
			$this->setRedirectUrl(Context::get('success_return_url'));
		}
		else
		{
			$this->setRedirectUrl(getNotEncodedUrl('', 'module', 'admin', 'act', 'dispBoardAdminCategoryInfo', 'module_srl', $output->get('module_srl')));
		}
	}
}
