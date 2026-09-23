document.addEventListener('DOMContentLoaded', function () {
	'use strict';

	const config = window.MLONMissingAlt || {};
	const strings = config.strings || {};
	const ajaxUrl = config.ajaxUrl || '';
	const nonce = config.nonce || '';
	const aiNonce = config.aiNonce || '';
	const aiConfigured = Boolean(config.aiConfigured);

	const selectAll = document.getElementById('mlon-select-all');

	if (selectAll) {
		selectAll.addEventListener('change', function () {
			document.querySelectorAll('.mlon-select').forEach(function (checkbox) {
				checkbox.checked = selectAll.checked;
			});
		});
	}

	function showMessage(message, type) {
		const box = document.getElementById('mlon-message');

		if (!box) {
			return;
		}

		box.className = 'notice inline ' + (
			type === 'success'
				? 'notice-success mlon-message-success'
				: 'notice-error mlon-message-error'
		);

		const paragraph = document.createElement('p');
		paragraph.textContent = message;
		box.replaceChildren(paragraph);
		box.style.display = 'block';
	}

	function parseJsonResponse(response) {
		return response.text().then(function (text) {
			let result;

			try {
				result = JSON.parse(text);
			} catch (error) {
				throw new Error('Invalid JSON response from the server.');
			}

			return result;
		});
	}

	function setRowStatus(row, message, type) {
		if (!row) {
			return;
		}

		const status = row.querySelector('.mlon-ai-row-status');

		if (!status) {
			return;
		}

		status.textContent = message || '';
		status.className = 'mlon-ai-row-status' + (type ? ' is-' + type : '');
	}

	function saveImage(row, button) {
		if (!row || !ajaxUrl || !nonce) {
			showMessage(strings.serverError || 'Unexpected server error.', 'error');
			return;
		}

		const altField = row.querySelector('.mlon-alt');
		const captionField = row.querySelector('.mlon-caption');
		const descriptionField = row.querySelector('.mlon-description');

		if (!altField || !captionField || !descriptionField) {
			showMessage(strings.serverError || 'Unexpected server error.', 'error');
			return;
		}

		button.disabled = true;
		button.textContent = strings.saving || 'Saving...';

		const data = new FormData();
		data.append('action', 'mlon_update_image_metadata');
		data.append('nonce', nonce);
		data.append('attachment_id', row.dataset.id || '');
		data.append('alt', altField.value);
		data.append('caption', captionField.value);
		data.append('description', descriptionField.value);

		fetch(ajaxUrl, {
			method: 'POST',
			body: data,
			credentials: 'same-origin'
		})
			.then(parseJsonResponse)
			.then(function (result) {
				if (result.success) {
					button.textContent = strings.saved || 'Saved';
					row.classList.add('mlon-success-row');
					row.classList.remove('mlon-ai-generated-row');
					setRowStatus(row, 'Saved', 'saved');
					showMessage(
						result.data && result.data.message ? result.data.message : 'Image metadata saved.',
						'success'
					);
					return;
				}

				button.disabled = false;
				button.textContent = strings.save || 'Save';
				showMessage(
					result.data && result.data.message
						? result.data.message
						: (strings.saveError || 'Unable to save image.'),
					'error'
				);
			})
			.catch(function (error) {
				button.disabled = false;
				button.textContent = strings.save || 'Save';
				showMessage(error.message || strings.serverError || 'Unexpected server error.', 'error');
			});
	}

	document.querySelectorAll('.mlon-save').forEach(function (button) {
		button.addEventListener('click', function () {
			saveImage(button.closest('tr'), button);
		});
	});

	function applyAIMetadataToRow(row, data) {
		if (!row || !data) {
			return;
		}

		const altField = row.querySelector('.mlon-alt');
		const captionField = row.querySelector('.mlon-caption');
		const descriptionField = row.querySelector('.mlon-description');

		if (altField && typeof data.alt !== 'undefined') {
			altField.value = data.alt;
		}

		if (captionField && typeof data.caption !== 'undefined') {
			captionField.value = data.caption;
		}

		if (descriptionField && typeof data.description !== 'undefined') {
			descriptionField.value = data.description;
		}

		row.classList.add('mlon-ai-generated-row');
		row.classList.remove('mlon-success-row');
		setRowStatus(row, 'AI generated — not saved', 'generated');

		const saveButton = row.querySelector('.mlon-save');
		if (saveButton) {
			saveButton.disabled = false;
			saveButton.textContent = strings.save || 'Save';
		}
	}

	function generateAIMetadata(row, button, options) {
		options = options || {};

		if (!row || !ajaxUrl || !aiNonce) {
			return Promise.reject(new Error(strings.serverError || 'Unexpected server error.'));
		}

		if (!aiConfigured) {
			return Promise.reject(new Error(strings.aiNotConfigured || 'OpenAI API key is not configured.'));
		}

		const originalText = button ? button.textContent : '';

		if (button) {
			button.disabled = true;
			button.textContent = options.buttonText || strings.aiGenerating || 'Generating...';
		}

		setRowStatus(row, 'Generating AI suggestions...', 'working');

		const data = new FormData();
		data.append('action', 'mlon_generate_ai_metadata');
		data.append('nonce', aiNonce);
		data.append('attachment_id', row.dataset.id || '');

		return fetch(ajaxUrl, {
			method: 'POST',
			body: data,
			credentials: 'same-origin'
		})
			.then(parseJsonResponse)
			.then(function (result) {
				if (!result.success) {
					throw new Error(
						result.data && result.data.message
							? result.data.message
							: (strings.aiError || 'Unable to generate AI metadata.')
					);
				}

				applyAIMetadataToRow(row, result.data || {});

				if (!options.silent) {
					showMessage(
						result.data && result.data.message
							? result.data.message
							: 'AI suggestions generated. Review them before saving.',
						'success'
					);
				}

				return result.data || {};
			})
			.catch(function (error) {
				setRowStatus(row, error.message || 'AI generation failed', 'error');

				if (!options.silent) {
					showMessage(error.message || strings.aiError || 'Unable to generate AI metadata.', 'error');
				}

				throw error;
			})
			.finally(function () {
				if (button) {
					button.disabled = false;
					button.textContent = originalText || strings.aiButton || 'Generate with AI';
				}
			});
	}

	document.querySelectorAll('.mlon-ai-generate').forEach(function (button) {
		button.addEventListener('click', function () {
			generateAIMetadata(button.closest('tr'), button).catch(function () {
				// Error feedback is handled in generateAIMetadata().
			});
		});
	});

	function getSelectedRows() {
		return Array.from(document.querySelectorAll('.mlon-select:checked'))
			.map(function (checkbox) {
				return checkbox.closest('tr');
			})
			.filter(Boolean);
	}

	const aiBulkButton = document.getElementById('mlon-ai-bulk-generate');

	if (aiBulkButton) {
		aiBulkButton.addEventListener('click', function () {
			const rows = getSelectedRows();

			if (rows.length === 0) {
				window.alert(strings.selectImage || 'Please select at least one image.');
				return;
			}

			if (!aiConfigured) {
				showMessage(strings.aiNotConfigured || 'OpenAI API key is not configured.', 'error');
				return;
			}

			const template = strings.confirmAIBulk || 'Generate AI suggestions for %d selected image(s)?';

			if (!window.confirm(template.replace('%d', rows.length))) {
				return;
			}

			aiBulkButton.disabled = true;

			let completed = 0;
			let failed = 0;
			let chain = Promise.resolve();

			rows.forEach(function (row, index) {
				chain = chain.then(function () {
					aiBulkButton.textContent = 'Generating ' + (index + 1) + '/' + rows.length + '...';

					return generateAIMetadata(row, null, { silent: true })
						.then(function () {
							completed++;
						})
						.catch(function () {
							failed++;
						});
				});
			});

			chain.finally(function () {
				aiBulkButton.disabled = false;
				aiBulkButton.textContent = strings.aiBulkButton || 'Generate AI for Selected';

				if (failed > 0) {
					showMessage(
						completed + ' AI suggestion(s) generated; ' + failed + ' failed. Review the row status messages.',
						'error'
					);
				} else {
					showMessage(
						completed + ' AI suggestion(s) generated. Review them, then save the current fields.',
						'success'
					);
				}
			});
		});
	}

	const bulkSaveButton = document.getElementById('mlon-bulk-save-current');

	if (bulkSaveButton) {
		bulkSaveButton.addEventListener('click', function () {
			const rows = getSelectedRows();

			if (rows.length === 0) {
				window.alert(strings.selectImage || 'Please select at least one image.');
				return;
			}

			const confirmTemplate = strings.confirmBulkSave || 'Save the current fields for %d selected image(s)?';

			if (!window.confirm(confirmTemplate.replace('%d', rows.length))) {
				return;
			}

			const items = rows.map(function (row) {
				const altField = row.querySelector('.mlon-alt');
				const captionField = row.querySelector('.mlon-caption');
				const descriptionField = row.querySelector('.mlon-description');

				return {
					id: row.dataset.id || '',
					alt: altField ? altField.value : '',
					caption: captionField ? captionField.value : '',
					description: descriptionField ? descriptionField.value : ''
				};
			});

			bulkSaveButton.disabled = true;
			bulkSaveButton.textContent = strings.saving || 'Saving...';

			const data = new FormData();
			data.append('action', 'mlon_bulk_save_metadata');
			data.append('nonce', nonce);
			data.append('items', JSON.stringify(items));

			fetch(ajaxUrl, {
				method: 'POST',
				body: data,
				credentials: 'same-origin'
			})
				.then(parseJsonResponse)
				.then(function (result) {
					if (!result.success) {
						throw new Error(
							result.data && result.data.message
								? result.data.message
								: (strings.bulkSaveError || 'Unable to save selected images.')
						);
					}

					rows.forEach(function (row) {
						row.classList.remove('mlon-ai-generated-row');
						row.classList.add('mlon-success-row');
						setRowStatus(row, 'Saved', 'saved');
					});

					showMessage(
						result.data && result.data.message ? result.data.message : 'Selected images saved.',
						'success'
					);
				})
				.catch(function (error) {
					showMessage(error.message || strings.bulkSaveError || 'Unable to save selected images.', 'error');
				})
				.finally(function () {
					bulkSaveButton.disabled = false;
					bulkSaveButton.textContent = strings.bulkSaveButton || 'Save Selected Current Fields';
				});
		});
	}

	const bulkButton = document.getElementById('mlon-bulk-update');

	if (bulkButton) {
		bulkButton.addEventListener('click', function () {
			const selected = Array.from(document.querySelectorAll('.mlon-select:checked'))
				.map(function (checkbox) {
					return checkbox.value;
				});

			if (selected.length === 0) {
				window.alert(strings.selectImage || 'Please select at least one image.');
				return;
			}

			const confirmTemplate = strings.confirmBulk || 'Apply filename-based suggestions to %d selected image(s)?';
			const confirmMessage = confirmTemplate.replace('%d', selected.length);

			if (!window.confirm(confirmMessage)) {
				return;
			}

			bulkButton.disabled = true;
			bulkButton.textContent = strings.updating || 'Updating...';

			const data = new FormData();
			data.append('action', 'mlon_bulk_update_metadata');
			data.append('nonce', nonce);

			selected.forEach(function (id) {
				data.append('attachment_ids[]', id);
			});

			fetch(ajaxUrl, {
				method: 'POST',
				body: data,
				credentials: 'same-origin'
			})
				.then(parseJsonResponse)
				.then(function (result) {
					if (result.success) {
						showMessage(
							result.data && result.data.message ? result.data.message : 'Images updated.',
							'success'
						);

						window.setTimeout(function () {
							window.location.reload();
						}, 800);
						return;
					}

					throw new Error(
						result.data && result.data.message
							? result.data.message
							: (strings.bulkError || 'Unable to update images.')
					);
				})
				.catch(function (error) {
					bulkButton.disabled = false;
					bulkButton.textContent = strings.bulkButton || 'Apply Selected Filename Suggestions';
					showMessage(error.message || strings.serverError || 'Unexpected server error.', 'error');
				});
		});
	}
});
