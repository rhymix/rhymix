<?php
/* Copyright (C) NAVER <http://www.navercorp.com> */
/**
 * @class pollWidget
 * @author NAVER (developers@xpressengine.com)
 * @brief Poll widget
 * @version 0.1
 */
class pollWidget extends WidgetHandler
{
	/**
	 * @brief Widget execution
	 *
	 * Get extra_vars declared in ./widgets/widget/conf/info.xml as arguments
	 * After generating the result, do not print but return it.
	 */
	function proc($args)
	{
		$args->poll_srl = intval($args->poll_srl);

		// Get the information related to the survey
		$oPollModel = getModel('poll');
		$poll_data = $oPollModel->_getPollinfo($args->poll_srl);
		if ($poll_data instanceof BaseObject && !$poll_data->toBool())
		{
			$poll_data = (object)[
				'error' => $poll_data->getError(),
				'message' => $poll_data->getMessage(),
			];
		}

		// Set a path of the template skin (values of skin, colorset settings)
		$tpl_path = sprintf('%sskins/%s', $this->widget_path, $args->skin);
		$tpl_file = 'pollview';

		Context::set('poll_data', $poll_data);
		Context::set('colorset', $args->colorset);
		Context::set('poll_srl', $args->poll_srl);
		Context::set('style', $args->style);

		// Compile a template
		$oTemplate = TemplateHandler::getInstance();
		return $oTemplate->compile($tpl_path, $tpl_file);
	}
}
