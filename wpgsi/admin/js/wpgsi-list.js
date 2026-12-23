/**
 * The integrations list: on / off switches, "Send test row", "Add titles row", and questions before deleting.
 * Data and texts come from wpgsiList (Wpgsi_Admin::wpgsi_enqueue_scripts).
 */
(function(){
	'use strict';

	var form = document.getElementById('newIntegration');
	if(! form || typeof wpgsiList === 'undefined'){ return; }

	var area = document.getElementById('wpgsi-list-message');

	// The result of the last action, above the table
	function show(ok, text){
		area.className = 'notice inline ' + (ok ? 'notice-success' : 'notice-error');
		area.firstElementChild.textContent = text;
		area.hidden = false;
		if(area.getBoundingClientRect().top < 40){
			area.scrollIntoView({block: 'center'});
		}
	}

	// Posts to admin-ajax and gives back [ok, message]
	function post(data){
		data.wpgsi_nonce = wpgsiList.nonce;
		return fetch(wpgsiList.ajaxUrl, {
			method: 'post',
			credentials: 'same-origin',
			headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
			body: new URLSearchParams(data).toString()
		}).then(function(response){
			return response.json();
		}).then(function(response){
			return Array.isArray(response) ? response : [false, wpgsiList.text.failed];
		}).catch(function(){
			return [false, wpgsiList.text.failed];
		});
	}

	form.addEventListener('click', function(event){
		var target = event.target.closest('[data-wpgsi]');
		if(! target){ return; }
		var action = target.getAttribute('data-wpgsi');
		var id     = target.getAttribute('data-id');

		// Delete: ask first, then follow the link
		if(action === 'delete'){
			if(! window.confirm(wpgsiList.text.confirmDelete.replace('%s', target.getAttribute('data-title')))){
				event.preventDefault();
			}
			return;
		}
		event.preventDefault();
		if(target.getAttribute('aria-busy') === 'true'){ return; }

		// On / off: the switch only moves when the change is saved
		if(action === 'status' || action === 'remote'){
			var on = target.getAttribute('aria-checked') !== 'true';
			target.setAttribute('aria-busy', 'true');
			post({
				action: action === 'status' ? 'wpgsi_changeIntegrationStatus' : 'wpgsi_changeRemoteUpdateStatus',
				integrationID: id,
				enabled: on ? '1' : '0'
			}).then(function(response){
				target.removeAttribute('aria-busy');
				if(response[0]){
					target.setAttribute('aria-checked', on ? 'true' : 'false');
					target.nextElementSibling.textContent = on ? wpgsiList.text.on : wpgsiList.text.off;
				}
				show(response[0], response[1]);
			});
			return;
		}

		// Both write a row in the user's sheet, so ask first
		var isTest = action === 'test';
		if(! window.confirm(isTest ? wpgsiList.text.confirmTest : wpgsiList.text.confirmTitles)){ return; }
		var label = target.textContent;
		target.setAttribute('aria-busy', 'true');
		target.textContent = wpgsiList.text.sending;
		post(isTest
			? {action: 'wpgsi_sendTestRow', integrationID: id}
			: {action: 'wpgsi_createSheetColumnTitles', integrationID: id, eventsAndTitles: target.getAttribute('data-titles')}
		).then(function(response){
			target.removeAttribute('aria-busy');
			target.textContent = label;
			show(response[0], response[1]);
		});
	});

	// Bulk delete
	form.addEventListener('submit', function(event){
		var select = form.querySelector('select[name="action"]'), select2 = form.querySelector('select[name="action2"]');
		var isDelete = (select && select.value === 'delete') || (select2 && select2.value === 'delete');
		var count = form.querySelectorAll('input[name="id[]"]:checked').length;
		if(isDelete && count && ! window.confirm(wpgsiList.text.confirmBulk.replace('%s', count))){
			event.preventDefault();
		}
	});
})();
