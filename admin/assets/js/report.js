/**
 * Site Checkup client report helper.
 *
 * @package GeniousSonu_Site_Checkup
 */

(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var printBtn = document.getElementById('genisich-btn-print-report');
		if (printBtn) {
			printBtn.addEventListener('click', function () {
				window.print();
			});
		}

		// Open the print dialog straight away when linked with ?print=1.
		var urlParams = new URLSearchParams(window.location.search);
		if (urlParams.get('print') === '1') {
			setTimeout(function () {
				window.print();
			}, 600);
		}
	});
})();
