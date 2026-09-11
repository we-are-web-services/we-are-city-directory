/* global cdImportExport */
(function () {
	'use strict';

	function request(endpoint, body, isFormData) {
		var headers = { 'X-WP-Nonce': cdImportExport.restNonce };
		var opts = { method: 'POST', headers: headers };
		if (isFormData) {
			opts.body = body; // the browser sets its own multipart Content-Type/boundary.
		} else {
			headers['Content-Type'] = 'application/json';
			opts.body = JSON.stringify(body);
		}
		return fetch(cdImportExport.restBase + endpoint, opts).then(function (response) {
			return response.json().then(function (data) {
				if (!response.ok) {
					throw new Error(data.message || 'Something went wrong.');
				}
				return data;
			});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		var uploadForm = document.getElementById('cd-import-upload-form');
		var mappingBox = document.getElementById('cd-import-mapping');
		if (!uploadForm || !mappingBox) {
			return;
		}

		var fileInput = document.getElementById('cd_import_file');
		var postTypeSelect = document.getElementById('cd_import_post_type');

		uploadForm.addEventListener('submit', function (event) {
			event.preventDefault();
			if (!fileInput.files.length) {
				return;
			}

			var formData = new FormData();
			formData.append('csv_file', fileInput.files[0]);
			formData.append('post_type', postTypeSelect.value);

			mappingBox.hidden = true;
			mappingBox.innerHTML = '';

			request('import/preview', formData, true)
				.then(renderMapping)
				.catch(function (err) {
					window.alert(err.message);
				});
		});

		function renderMapping(data) {
			mappingBox.innerHTML = '';
			mappingBox.hidden = false;

			var intro = document.createElement('p');
			intro.textContent = data.total_rows + ' row(s) found. Choose what each column means below, then start the import.';
			mappingBox.appendChild(intro);

			var table = document.createElement('table');
			table.className = 'widefat striped cd-import-mapping-table';

			var headRow = document.createElement('tr');
			['CSV Column', 'Sample Value', 'Maps To'].forEach(function (label) {
				var th = document.createElement('th');
				th.textContent = label;
				headRow.appendChild(th);
			});
			table.appendChild(headRow);

			var selects = [];
			data.headers.forEach(function (header, index) {
				var tr = document.createElement('tr');

				var tdHeader = document.createElement('td');
				tdHeader.textContent = header;
				tr.appendChild(tdHeader);

				var tdSample = document.createElement('td');
				tdSample.textContent = data.preview_rows[0] ? (data.preview_rows[0][index] || '') : '';
				tr.appendChild(tdSample);

				var tdSelect = document.createElement('td');
				var select = document.createElement('select');
				select.setAttribute('data-column-index', index);

				var ignoreOption = document.createElement('option');
				ignoreOption.value = '_ignore';
				ignoreOption.textContent = '— Ignore this column —';
				select.appendChild(ignoreOption);

				var normalizedHeader = header.toLowerCase().trim();
				data.field_targets.forEach(function (target) {
					var option = document.createElement('option');
					option.value = target.key;
					option.textContent = target.label;
					if (normalizedHeader === target.label.toLowerCase().trim() || normalizedHeader === target.key.toLowerCase()) {
						option.selected = true;
					}
					select.appendChild(option);
				});

				tdSelect.appendChild(select);
				tr.appendChild(tdSelect);
				table.appendChild(tr);
				selects.push(select);
			});

			mappingBox.appendChild(table);

			var startButton = document.createElement('button');
			startButton.type = 'button';
			startButton.className = 'button button-primary cd-import-start';
			startButton.textContent = 'Start Import';
			mappingBox.appendChild(startButton);

			var statusBox = document.createElement('p');
			statusBox.className = 'cd-import-status';
			mappingBox.appendChild(statusBox);

			var errorList = document.createElement('ul');
			errorList.className = 'cd-import-errors';
			mappingBox.appendChild(errorList);

			startButton.addEventListener('click', function () {
				startButton.disabled = true;
				var mapping = {};
				selects.forEach(function (select) {
					mapping[select.getAttribute('data-column-index')] = select.value;
				});
				runBatches(data.import_token, mapping, 0, data.total_rows, 0, [], statusBox, errorList);
			});
		}

		function runBatches(token, mapping, offset, totalRows, totalCreated, allErrors, statusBox, errorList) {
			statusBox.textContent = 'Importing… ' + offset + ' / ' + totalRows;
			request('import/batch', { import_token: token, mapping: mapping, offset: offset }, false)
				.then(function (data) {
					var newTotalCreated = totalCreated + data.created;
					var newAllErrors = allErrors.concat(data.errors);

					if (data.done) {
						var summary = 'Import complete: ' + newTotalCreated + ' listing(s) created';
						summary += newAllErrors.length ? (', ' + newAllErrors.length + ' row(s) skipped.') : '.';
						statusBox.textContent = summary;
						newAllErrors.forEach(function (err) {
							var li = document.createElement('li');
							li.textContent = 'Row ' + err.row + ': ' + err.message;
							errorList.appendChild(li);
						});
						return;
					}

					runBatches(token, mapping, data.offset, totalRows, newTotalCreated, newAllErrors, statusBox, errorList);
				})
				.catch(function (err) {
					statusBox.textContent = 'Import failed: ' + err.message;
				});
		}
	});
})();
