@if($package->type === 'module')
	@php
		$module_action_xml = ModuleModel::getModuleActionXml($package->getName());
	@endphp
	@if($module_action_xml && !empty($module_action_xml->admin_index_act))
		<a class="x_btn" href="{{ getUrl(['module' => 'admin', 'act' => $module_action_xml->admin_index_act]) }}">
			{{ $lang->msg_autoinstall_configure_module }}
		</a>
	@endif
@elseif($package->type === 'addon')
	<a class="x_btn" href="{{ getUrl(['module' => 'admin', 'act' => 'dispAddonAdminSetup', 'selected_addon' => $package->getName()]) }}">
		{{ $lang->msg_autoinstall_configure_addon }}
	</a>
@endif
