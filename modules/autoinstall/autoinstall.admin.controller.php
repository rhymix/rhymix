<?php

class AutoinstallAdminController extends Autoinstall
{
	/**
	 * Download package
	 *
	 * @return void
	 */
	public function procAutoinstallAdminDownloadPackage()
	{
		// Validate package status
		$package_srl = intval(Context::get('package_srl'));
		$mode = Context::get('mode') === 'update' ? 'update' : 'install';
		$package = $this->_validatePackageSrl($package_srl, $mode);
		if ($package instanceof BaseObject && !$package->toBool())
		{
			return $package;
		}

		// Download package
		$output = Rhymix\Modules\Autoinstall\Models\Installer::downloadPackage($package);
		if (!$output->toBool())
		{
			$output->setMessage(nl2br($output->getMessage()));
			return $output;
		}
	}

	/**
	 * Install package
	 */
	public function procAutoinstallAdminInstallPackage()
	{
		// Validate package status
		$package_srl = intval(Context::get('package_srl'));
		$mode = Context::get('mode') === 'update' ? 'update' : 'install';
		$package = $this->_validatePackageSrl($package_srl, $mode);
		if ($package instanceof BaseObject && !$package->toBool())
		{
			return $package;
		}

		// Suspend session
		Rhymix\Framework\Session::close();

		// Install package
		try
		{
			$output = Rhymix\Modules\Autoinstall\Models\Installer::installPackage($package, $mode);
			if (!$output->toBool())
			{
				Rhymix\Framework\Session::start();
				$output->setMessage(nl2br($output->getMessage()));
				return $output;
			}
		}
		catch (\Throwable $e)
		{
			Rhymix\Framework\Session::start();
			return new BaseObject(-1, $e->getMessage());
		}

		// Resume session
		Rhymix\Framework\Session::start();
	}

	/**
	 * Post-install cleanup
	 */
	public function procAutoinstallAdminPostInstallPackage()
	{
		// Validate package status
		$package_srl = intval(Context::get('package_srl'));
		$package = $this->_validatePackageSrl($package_srl, 'none');
		if ($package instanceof BaseObject && !$package->toBool())
		{
			return $package;
		}

		// If it's not a module, skip the post-install cleanup
		if ($package->type !== 'module')
		{
			return new BaseObject();
		}

		// Find the module name.
		$module_name = $package->getName();
		if (!$module_name)
		{
			return new BaseObject(-1, 'msg_autoinstall_invalid_module_install_path');
		}

		// Install and update the module.
		try
		{
			Context::set('module_name', $module_name);
			$oInstallAdminController = InstallAdminController::getInstance();
			$oInstallAdminController->procInstallAdminInstall();
			$module_class = ModuleModel::getModuleInstallClass($module_name);
			if ($module_class && method_exists($module_class, 'checkUpdate'))
			{
				if ($module_class->checkUpdate())
				{
					$output = $oInstallAdminController->procInstallAdminUpdate();
					if ($output instanceof BaseObject && !$output->toBool())
					{
						return $output;
					}
				}
			}
		}
		catch (\Throwable $e)
		{
			return new BaseObject(-1, $e->getMessage());
		}
	}

	/**
	 * Uninstall package
	 *
	 * @return void
	 */
	public function procAutoinstallAdminUninstallPackage()
	{
		// Validate package status
		$package_srl = intval(Context::get('package_srl'));
		$package = $this->_validatePackageSrl($package_srl, 'uninstall');
		if ($package instanceof BaseObject && !$package->toBool())
		{
			return $package;
		}

		// Call the uninstall method if it exists.
		if ($package->type === 'module')
		{
			try
			{
				$module_class = ModuleModel::getModuleInstallClass($package->getName());
				if ($module_class && method_exists($module_class, 'moduleUninstall'))
				{
					$module_class->moduleUninstall();
				}
			}
			catch (\Throwable $e)
			{
				return new BaseObject(-1, $e->getMessage());
			}
		}

		// Uninstall package
		$output = Rhymix\Modules\Autoinstall\Models\Installer::uninstallPackage($package);
		if (!$output->toBool())
		{
			$output->setMessage(nl2br($output->getMessage()));
			return $output;
		}

		$this->setMessage('msg_autoinstall_success_uninstalled');
	}

	/**
	 * Ignore a package update
	 *
	 * @return void
	 */
	public function procAutoinstallAdminIgnorePackage()
	{
		$package_srl = intval(Context::get('package_srl'));
		$package = Rhymix\Modules\Autoinstall\Models\Package::getPackage($package_srl);
		if (!$package)
		{
			throw new Rhymix\Framework\Exceptions\TargetNotFound();
		}
		if ($package->isIgnored())
		{
			throw new Rhymix\Framework\Exception('msg_autoinstall_already_ignored');
		}

		$output = executeQuery('autoinstall.deleteIgnoredPackage', ['package_srl' => $package_srl]);
		if (!$output->toBool())
		{
			return $output;
		}

		$output = executeQuery('autoinstall.insertIgnoredPackage', [
			'package_srl' => $package_srl,
			'version' => $package->last_release_version,
		]);
		if (!$output->toBool())
		{
			return $output;
		}

		$this->setMessage(sprintf(lang('autoinstall.msg_autoinstall_success_ignored'), escape($package->last_release_version, false)));
	}

	/**
	 * Update package list
	 *
	 * @return void
	 */
	public function procAutoinstallAdminUpdatePackageList()
	{
		// Get module configuration.
		$config = AutoinstallAdminModel::getAutoInstallAdminModuleConfig();

		// Rate limit the update check to once per MANUAL_REFRESH_INTERVAL.
		if (isset($config->last_update_check) && ($config->last_update_check > time() - self::MANUAL_REFRESH_INTERVAL))
		{
			return new BaseObject(-1, 'autoinstall_refresh_rate_limited');
		}

		// Update the package list.
		Rhymix\Framework\Session::close();
		$success = Rhymix\Modules\Autoinstall\Models\Package::updatePackageList();
		if ($success)
		{
			$config->last_update_check = time();
			ModuleController::getInstance()->insertModuleConfig('autoinstall', $config);
		}
		Rhymix\Framework\Session::start();
		return new BaseObject(0, 'autoinstall_refreshed');
	}

	/**
	 * Validate package_srl and installation mode
	 *
	 * @param int $package_srl
	 * @param string $mode
	 * @return Rhymix\Modules\Autoinstall\Models\Package|BaseObject
	 */
	protected function _validatePackageSrl(int $package_srl, string $mode): object
	{
		if ($package_srl <= 0)
		{
			return new BaseObject(-1, 'msg_autoinstall_invalid_package_srl');
		}

		$package = Rhymix\Modules\Autoinstall\Models\Package::getPackageDetail($package_srl);
		if (!$package)
		{
			return new BaseObject(-1, 'msg_autoinstall_package_not_found');
		}
		if ($mode === 'uninstall')
		{
			// An installed package can be deleted even if the server no longer meets its requirements.
			if (!$package->isInstalled())
			{
				return new BaseObject(-1, 'msg_autoinstall_package_not_installed');
			}
			if (!$package->checkInstallPermissions())
			{
				return new BaseObject(-1, 'msg_autoinstall_uninstall_failed');
			}
			return $package;
		}
		if (!$package->isInstallable())
		{
			return new BaseObject(-1, 'msg_autoinstall_package_not_installable');
		}
		if ($mode === 'none')
		{
			return $package;
		}
		if ($mode === 'install' && $package->isInstalled())
		{
			return new BaseObject(-1, 'msg_autoinstall_package_already_installed');
		}
		if ($mode === 'update' && !$package->isInstalled())
		{
			return new BaseObject(-1, 'msg_autoinstall_package_not_installed');
		}

		return $package;
	}
}
