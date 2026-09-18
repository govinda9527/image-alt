document.addEventListener(
	'DOMContentLoaded',
	function () {

		const config =
			window.MLONMissingAlt || {};

		const ajaxUrl =
			config.ajaxUrl;

		const nonce =
			config.nonce;


		/**
		 * Select all.
		 */
		const selectAll =
			document.getElementById(
				'mlon-select-all'
			);

		if ( selectAll ) {

			selectAll.addEventListener(
				'change',
				function () {

					document
						.querySelectorAll(
							'.mlon-select'
						)
						.forEach(
							function ( checkbox ) {

								checkbox.checked =
									selectAll.checked;
							}
						);
				}
			);
		}


		/**
		 * Show admin message.
		 */
		function showMessage(
			message,
			type
		) {

			const box =
				document.getElementById(
					'mlon-message'
				);

			if ( ! box ) {
				return;
			}


			box.className =
				'notice inline ' +
				(
					type === 'success'
						? 'notice-success mlon-message-success'
						: 'notice-error mlon-message-error'
				);


			box.innerHTML =
				'<p>' +
				message +
				'</p>';


			box.style.display =
				'block';
		}


		/**
		 * Save individual image.
		 */
		function saveImage(
			row,
			button
		) {

			const data =
				new FormData();


			data.append(
				'action',
				'mlon_update_image_metadata'
			);

			data.append(
				'nonce',
				nonce
			);

			data.append(
				'attachment_id',
				row.dataset.id
			);

			data.append(
				'alt',
				row.querySelector(
					'.mlon-alt'
				).value
			);

			data.append(
				'caption',
				row.querySelector(
					'.mlon-caption'
				).value
			);

			data.append(
				'description',
				row.querySelector(
					'.mlon-description'
				).value
			);


			button.disabled =
				true;

			button.textContent =
				'Saving...';


			fetch(
				ajaxUrl,
				{
					method: 'POST',
					body: data
				}
			)
				.then(
					function ( response ) {
						return response.json();
					}
				)

				.then(
					function ( result ) {

						if ( result.success ) {

							button.textContent =
								'Saved';

							row.classList.add(
								'mlon-success-row'
							);

							showMessage(
								result.data.message,
								'success'
							);

							return;
						}


						button.disabled =
							false;

						button.textContent =
							'Save';


						showMessage(
							result.data &&
							result.data.message
								? result.data.message
								: 'Unable to save image.',
							'error'
						);
					}
				)

				.catch(
					function () {

						button.disabled =
							false;

						button.textContent =
							'Save';

						showMessage(
							'Unexpected server error.',
							'error'
						);
					}
				);
		}


		/**
		 * Individual Save buttons.
		 */
		document
			.querySelectorAll(
				'.mlon-save'
			)
			.forEach(
				function ( button ) {

					button.addEventListener(
						'click',
						function () {

							const row =
								button.closest(
									'tr'
								);

							if ( row ) {

								saveImage(
									row,
									button
								);
							}
						}
					);
				}
			);


		/**
		 * Bulk update.
		 */
		const bulkButton =
			document.getElementById(
				'mlon-bulk-update'
			);


		if ( ! bulkButton ) {
			return;
		}


		bulkButton.addEventListener(
			'click',
			function () {

				const selected = [];


				document
					.querySelectorAll(
						'.mlon-select:checked'
					)
					.forEach(
						function ( checkbox ) {

							selected.push(
								checkbox.value
							);
						}
					);


				if (
					selected.length === 0
				) {

					alert(
						'Please select at least one image.'
					);

					return;
				}


				if (
					! confirm(
						'Apply filename-based suggestions to ' +
						selected.length +
						' selected image(s)?'
					)
				) {
					return;
				}


				bulkButton.disabled =
					true;

				bulkButton.textContent =
					'Updating...';


				const data =
					new FormData();


				data.append(
					'action',
					'mlon_bulk_update_metadata'
				);

				data.append(
					'nonce',
					nonce
				);


				selected.forEach(
					function ( id ) {

						data.append(
							'attachment_ids[]',
							id
						);
					}
				);


				fetch(
					ajaxUrl,
					{
						method: 'POST',
						body: data
					}
				)

					.then(
						function ( response ) {

							return response.json();
						}
					)

					.then(
						function ( result ) {

							if (
								result.success
							) {

								showMessage(
									result.data.message,
									'success'
								);

								setTimeout(
									function () {
										window.location.reload();
									},
									800
								);

								return;
							}


							bulkButton.disabled =
								false;

							bulkButton.textContent =
								'Apply Selected Suggestions';


							showMessage(
								result.data &&
								result.data.message
									? result.data.message
									: 'Unable to update images.',
								'error'
							);
						}
					)

					.catch(
						function () {

							bulkButton.disabled =
								false;

							bulkButton.textContent =
								'Apply Selected Suggestions';

							showMessage(
								'Unexpected server error.',
								'error'
							);
						}
					);
			}
		);

	}
);