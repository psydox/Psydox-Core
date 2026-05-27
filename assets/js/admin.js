(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		var trigger = event.target.closest('[data-psydox-confirm]');
		if (!trigger) {
			return;
		}

		var message = trigger.getAttribute('data-psydox-confirm');
		if (message && !window.confirm(message)) {
			event.preventDefault();
		}
	});
})();
