(function($) {

	// Simple function to decode version strings into comparable numeric values
	const version_decode = function(str) {
		var version_number = 0;
		var extra_strings = '';
		var parts = str.split(/[\.-]/);
		$.each(parts, function(i, part) {
			if (part.match(/^[0-9]+$/)) {
				version_number += parseInt(part, 10) * Math.pow(1000, 3 - i);
			} else {
				extra_strings = extra_strings + part;
			}
		});
		return String(version_number) + (extra_strings === '' ? 'z' : extra_strings);
	};

	$(function() {

		// Core update check
		const core_update = $('.core_update');
		if (core_update.length) {
			$.ajax({
				url: 'https://api.rhymix.org/core/latest.json',
				dataType: 'json',
				cache: true,
				success: function(data) {
					if (!data || !data.latest_version || !data.latest_version.version) {
						return;
					}
					const current_version = version_decode(core_update.data('currentVersion'));
					const latest_version = version_decode(data.latest_version.version);
					const last_security_version = data.latest_security_patch ? version_decode(data.latest_security_patch.version) : 0;
					if (latest_version > current_version) {
						let core_update_text = core_update.find('.core_update_text');
						let core_update_link = core_update.find('.core_update_link');
						let is_security_patch = core_update.find('.is_security_patch');
						core_update_text.html(core_update_text.html().replace('$VERSION', data.latest_version.version));
						if (data.latest_version.release_notes) {
							core_update_link.attr('href', data.latest_version.release_notes);
						}
						if (data.latest_version.is_security_patch || last_security_version > current_version) {
							is_security_patch.show();
						}
						core_update.show();
					}
				}
			});
		}

		// Autoinstall package update check in the background
		if ($('.autoinstall_needUpdatePackageList').length) {
			setTimeout(function() {
				Rhymix.ajax('autoinstall.procAutoinstallAdminUpdatePackageList').then(function(){}).catch(function(){});
			}, 500);
		}

		// Install module
		$('.doInstallModule').on('click', function() {
			Rhymix.ajax('install.procInstallAdminInstall', {
				module_name: $(this).data('module')
			}).then(function(data) {
				alert(data.message);
				location.reload();
			});
		});

		// Update module
		$('.doUpdateModule').on('click', function() {
			Rhymix.ajax('install.procInstallAdminUpdate', {
				module_name: $(this).data('module')
			}).then(function(data) {
				alert(data.message);
				location.reload();
			});
		});

	});

})(jQuery);
