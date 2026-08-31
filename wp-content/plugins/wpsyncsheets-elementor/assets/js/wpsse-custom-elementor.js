/**
 * Admin Enqueue Script
 * @package wpsyncsheets-for-elementor
 */

jQuery(window).on(
	'load',
	function () {
		"use strict";
		var headerNamesGlobal = [];
		function normalizeLabel(label) {
			return (label || '').toString().trim().replace(/\s+/g, ' ');
		}
		function getFieldAttrs(field) {
			return field && field.attributes ? field.attributes : field;
		}
		function getFieldLabel(field) {
			var attrs = getFieldAttrs(field);
			return normalizeLabel(attrs && attrs.field_label ? attrs.field_label : (attrs && attrs.label ? attrs.label : ''));
		}
		function getFieldId(field) {
			var attrs = getFieldAttrs(field);
			var id = (attrs && (attrs.custom_id || attrs.field_id || attrs.id || attrs._id)) ? (attrs.custom_id || attrs.field_id || attrs.id || attrs._id) : '';
			return id ? id.toString().trim() : '';
		}
		function getControlModelSetting(self, controlName) {
			var controlView = self.getEditorControlView(controlName);
			if (controlView && controlView.options && controlView.options.model) {
				var settings = controlView.options.model.get('settings');
				if (settings && typeof settings.get === 'function') {
					return settings.get(controlName);
				}
			}
			return null;
		}
		function setControlModelSetting(self, controlName, value) {
			var controlView = self.getEditorControlView(controlName);
			if (controlView && typeof controlView.setValue === 'function') {
				controlView.setValue(value);
			}
			if (controlView && controlView.options && controlView.options.model) {
				var settings = controlView.options.model.get('settings');
				if (settings && typeof settings.set === 'function') {
					settings.set(controlName, value);
				}
			}
			var $input = jQuery('[data-setting="' + controlName + '"]');
			if ($input.length) {
				$input.val(value).trigger('change').trigger('input');
			}
		}
		function ensureSelectOptionValue($select, value, label) {
			if (!$select || !$select.length || !value) {
				return;
			}
			if (!$select.find('option[value="' + value + '"]').length) {
				$select.append('<option value="' + value + '">' + (label || value) + '</option>');
			}
		}
		function pushUniqueLabel(list, label) {
			var normalized = normalizeLabel(label);
			if (!normalized) return;
			if (jQuery.inArray(normalized, list) === -1) {
				list.push(normalized);
			}
		}
		/**
		 * Show a dismissible Pro-version notice.
		 * @param {string} [mode] - 'add-rename-delete' for header management notice;
		 *                          omit (or any other value) for drag-and-drop notice.
		 * The toast auto-dismisses after 4 seconds.
		 */
		function wpssShowProNotice(mode) {
			var noticeId = 'wpsse-pro-drag-notice';
			// If a toast is already visible, remove it first so the new one always shows.
			var $existing = jQuery('#' + noticeId);
			if ($existing.length) {
				$existing.remove();
			}

			var messageText;
			if (mode === 'add-rename-delete') {
				messageText =
					'<strong>Pro Feature:</strong> Adding, Renaming &amp; Deleting Headers is ' +
					'available in the <a href="https://www.wpsyncsheets.com/wpsyncsheets-for-elementor/" target="_blank">Pro version</a>.';
			} else {
				messageText =
					'<strong>Pro Feature:</strong> Drag &amp; Drop Header Reordering is available in the ' +
					'<a href="https://www.wpsyncsheets.com/wpsyncsheets-for-elementor/" target="_blank">Pro version</a>.';
			}

			var $notice = jQuery(
				'<div id="' + noticeId + '" class="wpsse-pro-drag-notice">' +
				'<span class="wpsse-pro-drag-notice__icon">&#9733;</span>' +
				'<span class="wpsse-pro-drag-notice__text">' + messageText + '</span>' +
				'<button class="wpsse-pro-drag-notice__close" aria-label="Dismiss">&times;</button>' +
				'</div>'
			);
			jQuery('body').append($notice);
			// Animate in
			setTimeout(function () { $notice.addClass('wpsse-pro-drag-notice--visible'); }, 10);
			// Auto-dismiss after 4 s
			var autoDismiss = setTimeout(function () { dismissProNotice($notice); }, 4000);
			$notice.find('.wpsse-pro-drag-notice__close').on('click', function () {
				clearTimeout(autoDismiss);
				dismissProNotice($notice);
			});
		}
		function dismissProNotice($el) {
			$el.removeClass('wpsse-pro-drag-notice--visible');
			setTimeout(function () { $el.remove(); }, 350);
		}

		/**
		 * Find the ID of the FIRST form widget in the layout that has WPSyncSheets enabled.
		 * This gives us a stable "Primary" form that is allowed in the Lite version.
		 * @return {string|null} The model ID of the first connected form, or null.
		 */
		function wpssGetFirstConnectedFormId() {
			var firstId = null;
			if (!window.elementor || !window.elementor.elements) {
				return firstId;
			}
			function walkModels(collection) {
				collection.each(function (model) {
					if (firstId) return; // Stop if already found
					if (model.get('widgetType') === 'form') {
						var submitActions = model.get('settings') ? model.get('settings').get('submit_actions') : null;
						if (submitActions && jQuery.inArray('elementorsheets', submitActions) !== -1) {
							firstId = String(model.id);
							return;
						}
					}
					var inner = model.get('elements');
					if (inner && inner.length) {
						walkModels(inner);
					}
				});
			}
			try { walkModels(window.elementor.elements); } catch (e) { }
			return firstId;
		}

		/**
		 * Inject the upgrade card inline inside the WPSyncSheets section only.
		 * Hides each individual section control and inserts the lock card after
		 * the section header. All other Elementor settings are untouched.
		 */
		/**
		 * Remove the upgrade card and restore hidden controls.
		 */
		function wpssHideMultiFormUpgrade() {
			var $card = jQuery('#wpsse-multiform-upgrade');
			if (!$card.length) { return; }
			$card.remove();
			// Restore hidden native children of the proxy container
			jQuery('.elementor-control-spreadsheetid').children().css('display', '');
			// Restore all section controls
			jQuery('.elementor-control-section_wpsse').nextUntil('.elementor-control-type-section').css('display', '');
		}

		function wpssShowMultiFormUpgrade() {
			var $sectionHeader = jQuery('.elementor-control-section_wpsse');
			var $spreadsheetControl = jQuery('.elementor-control-spreadsheetid');
			if (!$sectionHeader.length || !$spreadsheetControl.length) { return; }

			jQuery('#wpsse-multiform-upgrade').remove();

			// Hide every control in section EXCEPT proxy container
			$sectionHeader.nextUntil('.elementor-control-type-section').not($spreadsheetControl).hide();
			// Hide native contents of proxy container so only card shows
			$spreadsheetControl.children().hide();

			var $card = jQuery(
				'<div id="wpsse-multiform-upgrade" class="wpsse-upgrade-card">' +
				'<div class="wpsse-upgrade-card__icon">' +
				'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" ' +
				'stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' +
				'<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>' +
				'<path d="M7 11V7a5 5 0 0 1 10 0v4"/>' +
				'</svg>' +
				'</div>' +
				'<div class="wpsse-upgrade-card__body">' +
				'<p class="wpsse-upgrade-card__title">Need More Form Connections?</p>' +
				'<p class="wpsse-upgrade-card__message">The free version supports one form per page. Upgrade to Pro to connect multiple forms.</p>' +
				'<a href="https://www.wpsyncsheets.com/wpsyncsheets-for-elementor/" target="_blank" class="wpsse-upgrade-card__cta">Upgrade to Pro</a>' +
				'</div>' +
				'</div>'
			);

			$spreadsheetControl.append($card);
			setTimeout(function () { $card.addClass('wpsse-upgrade-card--visible'); }, 10);
		}

		(function (e, ep, $) {
			var WPSSEoptinIntegration = {
				onElementChange: function onElementChange(setting) {
					var self = this;
					switch (setting) {
						case 'generate_mapping':
							self.updateFieldsMapping();
							break;
						case 'spreadsheetid':
							var val = jQuery("[data-setting=spreadsheetid]").val();
							if (val === 'new') {
								jQuery('.elementor-control-new_spreadsheet_name').show();
								jQuery('.elementor-control-view_spreadsheet').hide();
							} else {
								jQuery('.elementor-control-new_spreadsheet_name').hide();
								if (val) {
									jQuery('.elementor-control-view_spreadsheet').show();
								} else {
									jQuery('.elementor-control-view_spreadsheet').hide();
								}
							}
							break;
					}
				},

				onSectionActive: function onSectionActive(setting) {
					var self = this;
					headerNamesGlobal = [];
					self._cachedExistingMap = {};

					// ── Lite: block if another form on this page is already connected ──────────
					// Resolve the current form's element ID so we can exclude it from the
					// count — the first connected form must never be blocked.
					var currentFormId = '';
					try {
						var _ctrl = self.getEditorControlView('spreadsheetid') ||
							self.getEditorControlView('headers_listing_ul') ||
							self.getEditorControlView('elementorsheets_fields_map');
						if (_ctrl && _ctrl.container) {
							currentFormId = String(_ctrl.container.id || '');
						}
						// Fallback: read from the currently active panel element
						if (!currentFormId && window.elementor && window.elementor.getPanelView) {
							var pv = window.elementor.getPanelView();
							if (pv && pv.getCurrentPageView && pv.getCurrentPageView()) {
								var pg = pv.getCurrentPageView();
								if (pg && pg.model) { currentFormId = String(pg.model.id || ''); }
							}
						}
					} catch (e) { }

					var firstConnectedId = wpssGetFirstConnectedFormId();
					var isBlocked = firstConnectedId && currentFormId && (firstConnectedId !== currentFormId);

					if (isBlocked) {
						// There is a primary connected form, and it's not us. Show upgrade prompt.
						wpssShowMultiFormUpgrade();
						return;
					}
					// We are either the primary connected form or no form is wired up yet.
					jQuery('#wpsse-multiform-upgrade').remove();
					// Remove the inline display style rather than forcing a block display,
					// so Elementor's native CSS classes (.elementor-hidden-control) still work.
					jQuery('.elementor-control-section_wpsse').nextUntil('.elementor-control-type-section').css('display', '');
					jQuery('.elementor-control-spreadsheetid').children().css('display', '');

					// ── Read saved map & build headerNamesGlobal ─────────────────────────────
					if (self.getEditorControlView('elementorsheets_fields_map')) {
						var savedMap = self.getEditorControlView('elementorsheets_fields_map').container.settings.get('elementorsheets_fields_map');
						var mapItems = savedMap && savedMap.models ? savedMap.models : savedMap;

						if (mapItems && mapItems.length) {
							// FIX 3: cache existing label→id mapping while reading saved map
							for (var i = 0; i < mapItems.length; i++) {
								var item = mapItems[i];
								if (!item) continue;
								var label = item.attributes ? item.attributes.remote_label : item.remote_label;
								var localId = item.attributes ? item.attributes.local_id : item.local_id;
								var normalizedLabel = normalizeLabel(label);
								if (normalizedLabel) {
									pushUniqueLabel(headerNamesGlobal, normalizedLabel);
									if (localId) {
										self._cachedExistingMap[normalizedLabel.toLowerCase()] = localId;
									}
								}
							}
						} else {
							// No saved map items — fall back to form_fields labels
							var modelSettings = self.getEditorControlView('elementorsheets_fields_map').options.model.get('settings');
							var fieldsCtrl = modelSettings ? modelSettings.get('form_fields') : null;
							var fields = fieldsCtrl && fieldsCtrl.models ? fieldsCtrl.models : fieldsCtrl;
							if (fields && fields.length) {
								for (var i = 0; i < fields.length; i++) {
									var itemField = fields[i];
									if (!itemField) continue;
									var fieldLabel = itemField.attributes ? itemField.attributes.field_label : itemField.field_label;
									if (fieldLabel && fieldLabel.trim() !== '') {
										pushUniqueLabel(headerNamesGlobal, fieldLabel);
									}
								}
							}
						}
					}

					// ── Fallback for new forms: read form_fields from the widget Container ────
					if (headerNamesGlobal.length === 0) {
						var anyControlView = self.getEditorControlView('headers_listing_ul') || self.getEditorControlView('spreadsheetid');

						if (anyControlView && anyControlView.container) {
							var containerSettings = anyControlView.container.settings;
							var fallbackFields = containerSettings ? containerSettings.get('form_fields') : null;
							fallbackFields = fallbackFields && fallbackFields.models ? fallbackFields.models : fallbackFields;
							if (fallbackFields && fallbackFields.length) {
								for (var i = 0; i < fallbackFields.length; i++) {
									var ff = fallbackFields[i];
									if (!ff) continue;
									var ffLabel = ff.attributes ? ff.attributes.field_label : ff.field_label;
									if (ffLabel && ffLabel.trim() !== '') {
										pushUniqueLabel(headerNamesGlobal, ffLabel);
									}
								}
							}
						}
					}

					// ── Build the sortable list UI ────────────────────────────────────────────
					var $wpsseSortList = self.getEditorControlView('headers_listing_ul')
						? self.getEditorControlView('headers_listing_ul').$el.find('.wpsse-sortable-list')
						: null;
					if (!$wpsseSortList || !$wpsseSortList.length) {
						$wpsseSortList = jQuery('.wpsse-sortable-list:visible');
					}

					$wpsseSortList.html('');

					var headerNamesGloballength = headerNamesGlobal.length;
					for (var i = 0; i < headerNamesGloballength; ++i) {
						var labelId = headerNamesGlobal[i].replace(/ /g, "-").toLowerCase();
						var newList = '<li class="ui-state-default ui-sortable-handle">' +
							'<label for="' + labelId + '">' +
							'<i class="ui-icon ui-icon-caret-2-n-s fas fa-sort"></i>' +
							'<div id="elementorsheets-panel-field-wpsse-sheetheaders-' + labelId + '-wrap" ' +
							'class="wpsse-panel-field custom-swap custom-sort-headers wpsse-panel-field-checkbox">' +
							'<label for="wpsse-panel-field-wpsse-sheetheaders-' + labelId + '" class="inline hdrtext">' + headerNamesGlobal[i] + '</label>' +
							'<label for="wpsse-panel-field-wpsse-sheetheaders-' + labelId + '">' +
							'<label for="wpsse-panel-field-wpsse-sheetheaders-' + labelId + '">' +
							'<i class="ui-icon-close fas fa-times" data-header-name="' + headerNamesGlobal[i] + '"></i>' +
							'</label><span class="checkbox-switch"></span></label></div></li>';
						$wpsseSortList.append(newList);
					}

					// FIX 2: Call updateFieldsMapping AFTER the sort list is fully built,
					// not before (original code called it before the append loop).
					this.updateFieldsMapping();

					// FIX 1: Replace the unreliable 300ms setTimeout with a polling retry.
					// Polls every 200ms up to 10 times (2s total) waiting for mapControlView
					// to be rendered by Elementor before calling updateFieldsMapping again.
					var self_deferred = this;
					var attempts = 0;
					var retryInterval = setInterval(function () {
						attempts++;
						var dMapCtrl = self_deferred.getEditorControlView('elementorsheets_fields_map');
						if (dMapCtrl && !dMapCtrl.isDestroyed) {
							clearInterval(retryInterval);
							self_deferred.updateFieldsMapping();
						} else if (attempts >= 10) {
							clearInterval(retryInterval);
							console.warn('[WPSSE] mapControlView never became available after 2s — giving up.');
						}
					}, 200);

					// ── Show/hide dependent controls ──────────────────────────────────────────
					jQuery('.elementor-control-sheet_list').hide();

					// Restore control values from the Backbone settings model.
					var modelSpreadsheetId = getControlModelSetting(self, 'spreadsheetid') || '';
					var modelSheetName = getControlModelSetting(self, 'sheet_name') || '';
					var modelNewSheetName = getControlModelSetting(self, 'new_spreadsheet_name') || '';

					var $spreadsheetSelect = jQuery("[data-setting=spreadsheetid]");
					if (modelSpreadsheetId) {
						if ($spreadsheetSelect.length) {
							var existingLabel = '';
							var $existingOpt = $spreadsheetSelect.find('option[value="' + modelSpreadsheetId + '"]');
							if ($existingOpt.length) {
								existingLabel = $existingOpt.text();
							}
							ensureSelectOptionValue($spreadsheetSelect, modelSpreadsheetId, existingLabel || modelSpreadsheetId);
						}
						setControlModelSetting(self, 'spreadsheetid', modelSpreadsheetId);
					}
					if (modelSpreadsheetId === 'new') {
						jQuery('.elementor-control-new_spreadsheet_name').show();
						if (modelNewSheetName) {
							setControlModelSetting(self, 'new_spreadsheet_name', modelNewSheetName);
						}
					}
					if (modelSheetName) {
						setControlModelSetting(self, 'sheet_name', modelSheetName);
						var $sheetList = jQuery("[data-setting=sheet_list]");
						if ($sheetList.length && !$sheetList.find('option').filter(function () {
							return jQuery.trim(jQuery(this).text()) === modelSheetName;
						}).length) {
							$sheetList.append('<option value="' + modelSheetName + '">' + modelSheetName + '</option>');
						}
					}

					// Action buttons should only show for a valid, non-new spreadsheet id.
					var currentSpreadsheetId = jQuery("[data-setting=spreadsheetid]").val();
					var hasValidSpreadsheet = currentSpreadsheetId && String(currentSpreadsheetId) !== 'new';

					if (!hasValidSpreadsheet) {
						jQuery('.elementor-control-view_spreadsheet').hide();
					} else {
						jQuery('.elementor-control-view_spreadsheet').show();
					}

					// ── Re-fetch $wpsseSortList (may have changed) and init sortable ─────────
					var $wpsseSortList = self.getEditorControlView('headers_listing_ul')
						? self.getEditorControlView('headers_listing_ul').$el.find('.wpsse-sortable-list')
						: null;
					if (!$wpsseSortList || !$wpsseSortList.length) {
						$wpsseSortList = jQuery('.wpsse-sortable-list:visible');
					}

					$wpsseSortList.sortable({
						cursor: 'grabbing',
						// `stop` fires the moment the user releases — before the DOM is committed.
						// We flash the item, then cancel so it snaps back with visible feedback.
						stop: function (event, ui) {
							var $list = $(this);
							var $item = ui.item;
							// Phase 1: flash the brand-color highlight immediately on drop.
							$item.addClass('wpsse-sort-blocked');
							// Phase 2: after the highlight duration, cancel (snap back) + show notice.
							setTimeout(function () {
								$list.sortable('cancel');
								$item.removeClass('wpsse-sort-blocked');
								wpssShowProNotice();
							}, 320);
						}
					});

					$wpsseSortList.on('sortupdate', function () {
						self.onElementChange('generate_mapping');
					});

					// ── Remove header item on ✕ click (Lite: blocked – show Pro notice) ────
					$('body').off('click', '.wpsse-sheetsheaders .ui-icon-close').on(
						'click',
						'.wpsse-sheetsheaders .ui-icon-close',
						function (e) {
							e.preventDefault();
							e.stopPropagation();
							// Lite version: block deletion and inform the user.
							wpssShowProNotice('add-rename-delete');
						}
					);

					// ── Autocomplete for header_name input ────────────────────────────────────
					var availableFormField = [];
					if (self.getEditorControlView('elementorsheets_fields_map') &&
						self.getEditorControlView('elementorsheets_fields_map').options &&
						self.getEditorControlView('elementorsheets_fields_map').options.model) {
						var modelSettings = self.getEditorControlView('elementorsheets_fields_map').options.model.get('settings');
						var fieldsCtrl = modelSettings ? modelSettings.get('form_fields') : null;
						var fields = fieldsCtrl && fieldsCtrl.models ? fieldsCtrl.models : fieldsCtrl;
						if (fields && fields.length) {
							for (var i = 0; i < fields.length; i++) {
								var itemField = fields[i];
								if (!itemField) continue;
								var label = itemField.attributes ? itemField.attributes.field_label : itemField.field_label;
								if (label) {
									availableFormField.push(label);
								}
							}
						} else {
							availableFormField = $("#form_all_headers").html().split(",");
						}
					} else {
						availableFormField = $("#form_all_headers").html().split(",");
					}

					availableFormField = $.grep(availableFormField, function (value) {
						var normalizedVal = normalizeLabel(value);
						if (normalizedVal && parseInt(jQuery.inArray(normalizedVal, headerNamesGlobal)) === -1) {
							return true;
						}
					});
					$('input[data-setting=header_name]').autocomplete({ source: availableFormField });

					// ── Get current form ID ───────────────────────────────────────────────────
					var currentFormId = '';
					var _anyCtrl = self.getEditorControlView('headers_listing_ul') || self.getEditorControlView('spreadsheetid');
					if (_anyCtrl && _anyCtrl.container && _anyCtrl.container.id) {
						currentFormId = _anyCtrl.container.id;
					}
					self._currentFormId = currentFormId;
					if (self._pendingSpreadsheetSelection) {
						self.applySpreadsheetSelection(
							self._pendingSpreadsheetSelection.id,
							self._pendingSpreadsheetSelection.title
						);
						self._pendingSpreadsheetSelection = null;
					}
				},

				updateFieldsMapping: function updateFieldsMapping(model) {
					var self = this;

					var mapControlView = self.getEditorControlView('elementorsheets_fields_map');
					if (mapControlView) {
						mapControlView.$el.hide();
					}

					var $wpsseSortList = self.getEditorControlView('headers_listing_ul')
						? self.getEditorControlView('headers_listing_ul').$el.find('.wpsse-sortable-list')
						: null;
					if (!$wpsseSortList || !$wpsseSortList.length) {
						$wpsseSortList = jQuery('.wpsse-sortable-list:visible');
					}

					var headerNames = [];
					$wpsseSortList.find('li .hdrtext').each(function (i) {
						if ($(this).text() != '') {
							var normalizedHdr = normalizeLabel($(this).text());
							if (normalizedHdr) {
								headerNames.push(normalizedHdr);
								pushUniqueLabel(headerNamesGlobal, normalizedHdr);
							}
						}
					});

					var availableFormField = [];
					if (self.getEditorControlView('elementorsheets_fields_map') && self.getEditorControlView('elementorsheets_fields_map').options && self.getEditorControlView('elementorsheets_fields_map').options.model) {
						var modelSettings = self.getEditorControlView('elementorsheets_fields_map').options.model.get('settings');
						var fieldsCtrl = modelSettings ? modelSettings.get('form_fields') : null;
						var fields = fieldsCtrl && fieldsCtrl.models ? fieldsCtrl.models : fieldsCtrl;
						if (fields && fields.length) {
							for (var i = 0; i < fields.length; i++) {
								var itemField = fields[i];
								if (!itemField) continue;
								var label = itemField.attributes ? itemField.attributes.field_label : itemField.field_label;
								if (label) {
									availableFormField.push(label);
								}
							}
						} else {
							availableFormField = $("#form_all_headers").html().split(",");
						}
					} else {
						// Fallback for new forms
						var anyCtrl = self.getEditorControlView('headers_listing_ul') || self.getEditorControlView('spreadsheetid');
						if (anyCtrl && anyCtrl.container) {
							var cSettings = anyCtrl.container.settings;
							var cFieldsCtrl = cSettings ? cSettings.get('form_fields') : null;
							cFieldsCtrl = cFieldsCtrl && cFieldsCtrl.models ? cFieldsCtrl.models : cFieldsCtrl;
							if (cFieldsCtrl && cFieldsCtrl.length) {
								for (var i = 0; i < cFieldsCtrl.length; i++) {
									var cf = cFieldsCtrl[i];
									if (!cf) continue;
									var cl = cf.attributes ? cf.attributes.field_label : cf.field_label;
									if (cl) {
										availableFormField.push(cl);
									}
								}
							}
						}
						if (!availableFormField.length) {
							var fb = $("#form_all_headers").html();
							availableFormField = fb ? fb.split(",") : [];
						}
					}

					availableFormField = $.grep(availableFormField, function (value) {
						if (parseInt(jQuery.inArray(value, headerNamesGlobal)) === -1) {
							return value;
						}
					});
					$('input[data-setting=header_name]').autocomplete({ source: availableFormField });

					// Discover form fields _ids ahead of time
					var cFormFields = null;
					var anyCtrlForFields = self.getEditorControlView('headers_listing_ul') || self.getEditorControlView('spreadsheetid');
					if (anyCtrlForFields && anyCtrlForFields.container) {
						var cSettingsFields = anyCtrlForFields.container.settings;
						cFormFields = cSettingsFields ? cSettingsFields.get('form_fields') : null;
						cFormFields = cFormFields && cFormFields.models ? cFormFields.models : cFormFields;
					}
					if (!cFormFields && self.getEditorControlView('elementorsheets_fields_map') &&
						self.getEditorControlView('elementorsheets_fields_map').options &&
						self.getEditorControlView('elementorsheets_fields_map').options.model) {
						var cModelSettings = self.getEditorControlView('elementorsheets_fields_map').options.model.get('settings');
						var cFieldsCtrlAlt = cModelSettings ? cModelSettings.get('form_fields') : null;
						cFormFields = cFieldsCtrlAlt && cFieldsCtrlAlt.models ? cFieldsCtrlAlt.models : cFieldsCtrlAlt;
					}

					// Build label -> field id lookup from form fields
					var labelToFieldId = {};
					if (cFormFields && cFormFields.length) {
						for (var lf = 0; lf < cFormFields.length; lf++) {
							var field = cFormFields[lf];
							if (!field) continue;
							var fLabel = getFieldLabel(field);
							var fId = getFieldId(field);
							if (fLabel && fId) {
								labelToFieldId[fLabel.toLowerCase()] = fId;
							}
						}
					}

					// Build remoteFields array (include local_id for auto mapping)
					var i;
					var remoteFields = [];
					var headerNamesGloballength = headerNamesGlobal.length;
					for (var i = 0; i < headerNamesGloballength; ++i) {
						var normalizedHeader = normalizeLabel(headerNamesGlobal[i]);
						if (!normalizedHeader) continue;
						var lookupKey = normalizedHeader.toLowerCase();
						var inferredLocalId = '';
						if (self._cachedExistingMap && self._cachedExistingMap[lookupKey]) {
							inferredLocalId = self._cachedExistingMap[lookupKey];
						} else if (labelToFieldId[lookupKey]) {
							inferredLocalId = labelToFieldId[lookupKey];
						}

						var filedarray = {
							remote_label: normalizedHeader,
							remote_type: 'text',
							remote_id: normalizedHeader.toLowerCase(),
							remote_required: false
						};
						if (inferredLocalId) {
							filedarray.local_id = inferredLocalId;
						}
						remoteFields.push(filedarray);
					}

					// Apply mapping only when control is rendered and active
					if (mapControlView && !mapControlView.isDestroyed) {

						// ── Snapshot any live user selections BEFORE updateMap destroys the rows ──
						var liveSelections = {};
						if (mapControlView.children && mapControlView.children.length) {
							mapControlView.children.each(function (childView) {
								if (childView.model) {
									var rLabel = normalizeLabel(childView.model.get('remote_label'));
									var lid = childView.model.get('local_id');
									// Also read directly from the DOM select in case model lags
									if (!lid && childView.$el) {
										var domVal = childView.$el.find('select[data-setting="local_id"]').val();
										if (domVal) { lid = domVal; }
									}
									if (rLabel && lid) {
										liveSelections[rLabel.toLowerCase()] = lid;
									}
								}
							});
						}
						// Also merge from _cachedExistingMap so saved DB values aren't lost
						if (self._cachedExistingMap) {
							for (var k in self._cachedExistingMap) {
								if (!liveSelections[k]) {
									liveSelections[k] = self._cachedExistingMap[k];
								}
							}
						}

						// Re-inject snapshot local_ids into remoteFields so updateMap pre-selects them
						for (var ri = 0; ri < remoteFields.length; ri++) {
							var rfKey = normalizeLabel(remoteFields[ri].remote_label).toLowerCase();
							if (liveSelections[rfKey]) {
								remoteFields[ri].local_id = liveSelections[rfKey];
							}
						}

						mapControlView.updateMap(remoteFields);

						// After updateMap re-creates rows, force the dropdown values to match ─────
						setTimeout(function () {
							if (mapControlView.children && mapControlView.children.length) {
								mapControlView.children.each(function (childView, index) {
									if (!childView.model) { return; }
									var rLabel = normalizeLabel(childView.model.get('remote_label'));
									var $select = childView.$el ? childView.$el.find('select[data-setting="local_id"]') : jQuery();
									if (!$select.length || !rLabel) { return; }

									// Priority 1: user's live/cached selection
									var savedVal = liveSelections[rLabel.toLowerCase()];

									// Priority 2: match by label text if still empty
									if (!savedVal) {
										$select.find('option').each(function () {
											if (jQuery.trim(jQuery(this).text().toLowerCase()) === jQuery.trim(rLabel.toLowerCase())) {
												savedVal = jQuery(this).attr('value');
											}
										});
									}

									if (savedVal) {
										childView.model.set('local_id', savedVal);
										$select.val(savedVal).trigger('change').trigger('input');
									}
								});
							}
						}, 350);

						mapControlView.$el.show();
					} else {
					}

					// Force Elementor "Publish/Update" button to activate
					try {
						if (window.$e && window.$e.internal) {
							window.$e.internal('document/save/set-is-modified', true);
						} else if (window.elementor && window.elementor.saver) {
							window.elementor.saver.setFlagEditorChange(true);
						}
					} catch (e) {
						if (window.elementor && window.elementor.saver) {
							window.elementor.saver.setFlagEditorChange(true);
						}
					}
				},
				applySpreadsheetSelection: function applySpreadsheetSelection(spreadsheetId, spreadsheetTitle) {
					var self = this;
					if (!spreadsheetId || String(spreadsheetId) === 'new') {
						return false;
					}
					var $select = jQuery("[data-setting=spreadsheetid]");
					if (!$select.length) {
						return false;
					}
					var existingOption = $select.find('option[value="' + spreadsheetId + '"]');
					if (!existingOption.length) {
						var label = spreadsheetTitle && spreadsheetTitle.trim() !== '' ? spreadsheetTitle : spreadsheetId;
						$select.append('<option value="' + spreadsheetId + '">' + label + '</option>');
					}
					setControlModelSetting(self, 'spreadsheetid', spreadsheetId);

					var $newName = jQuery("[data-setting=new_spreadsheet_name]");
					setControlModelSetting(self, 'new_spreadsheet_name', '');
					jQuery('.elementor-control-new_spreadsheet_name').hide();

					jQuery('.elementor-control-view_spreadsheet').show();
					return true;
				},
				refreshAfterSave: function refreshAfterSave() {
					var self = this;
					if (self._saveRefreshPending) {
						return;
					}
					var $spreadsheetSelect = jQuery("[data-setting=spreadsheetid]");
					var hasSpreadsheetControl = $spreadsheetSelect.length > 0;
					if (hasSpreadsheetControl) {
						var currentSpreadsheetId = $spreadsheetSelect.val();
						var currentNewName = jQuery("[data-setting=new_spreadsheet_name]").val();
						if (String(currentSpreadsheetId) !== 'new' && (!currentNewName || currentNewName.trim() === '')) {
							return;
						}
					} else if (!self._currentFormId) {
						return;
					}
					var formId = self._currentFormId || '';
					var postId = jQuery('#elementor-preview-iframe').contents().find('input[name=post_id]').val();
					if (!postId) {
						postId = getParameterByName('post');
					}
					if (!postId) {
						return;
					}
					self._saveRefreshPending = true;
					jQuery.ajax({
						url: customadmin_ajax_object.ajaxurl,
						type: 'post',
						data: {
							action: 'wpsse_get_latest_spreadsheet',
							post_id: postId,
							form_id: formId,
							sync_nonce_token: customadmin_ajax_object.sync_nonce_token
						},
						complete: function () {
							self._saveRefreshPending = false;
						},
						success: function (response) {
							if (response && response.success && response.data && response.data.spreadsheet_id) {
								var applied = self.applySpreadsheetSelection(response.data.spreadsheet_id, response.data.spreadsheet_title);
								if (!applied) {
									self._pendingSpreadsheetSelection = {
										id: response.data.spreadsheet_id,
										title: response.data.spreadsheet_title || ''
									};
								}
							}
						}
					});
				},
			};

			ep.modules.forms.wpsse = Object.assign(ep.modules.forms.mailchimp, WPSSEoptinIntegration);
			ep.modules.forms.wpsse.addSectionListener('section_wpsse', WPSSEoptinIntegration.onSectionActive);

			// ── Clean up upgrade card whenever user leaves the WPSyncSheets section ──────
			// 1. Any section accordion toggle in the panel hides/shows siblings;
			//    we listen for any section header click to remove the card when it's no
			//    longer relevant.
			jQuery(document).on('click.wpsse_section', '.elementor-panel .elementor-control-type-section', function () {
				var $clicked = jQuery(this);
				// A small delay so Elementor finishes toggling before we check visibility
				setTimeout(function () {
					var $card = jQuery('#wpsse-multiform-upgrade');
					if (!$card.length) { return; }
					// If the wpsse section header is now closed (lacks elementor-open), remove card
					var $wpssSection = jQuery('.elementor-control-section_wpsse');
					if (!$wpssSection.hasClass('elementor-open')) {
						wpssHideMultiFormUpgrade();
					}
				}, 50);
			});
			// 2. Panel tab change (Content → Style → Advanced) or editing a different element
			try {
				e.channels.editor.on('change:editedElement section:deactivated route:change', function () {
					wpssHideMultiFormUpgrade();
				});
			} catch (ev) { }

			// Refresh spreadsheet selection after Elementor save without page reload.
			(function attachWpsseSaveHandlers() {
				var handler = function () {
					if (ep.modules.forms.wpsse && typeof ep.modules.forms.wpsse.refreshAfterSave === 'function') {
						ep.modules.forms.wpsse.refreshAfterSave();
					}
				};
				if (e && e.saver && typeof e.saver.on === 'function') {
					e.saver.on('after:save', handler);
					e.saver.on('page:save:success', handler);
				}
				if (e && e.channels && e.channels.editor && typeof e.channels.editor.on === 'function') {
					e.channels.editor.on('saved', handler);
					e.channels.editor.on('document:saved', handler);
				}
				jQuery(document).off('ajaxComplete.wpsseSave').on('ajaxComplete.wpsseSave', function (evt, xhr, settings) {
					if (!settings || !settings.data) {
						return;
					}
					var data = settings.data.toString();
					if (data.indexOf('action=elementor_ajax') !== -1 && data.indexOf('save_builder') !== -1) {
						handler();
					}
				});
			})();

		})(elementor, elementorPro, jQuery);

		// ── Add custom header via input ───────────────────────────────────────────────
		elementor.channels.editor.on('namespace:editor:getheaders', function (view) {
			var cstVal = jQuery('input[data-setting=header_name]').val();
			if (jQuery.inArray(cstVal, headerNamesGlobal) != -1) {
				alert('Please enter unique sheet header name');
				return false;
			}
			var $wpsseSortList = view.$el.closest('.elementor-control').siblings('.elementor-control-headers_listing_ul').find('.wpsse-sortable-list');
			if (!$wpsseSortList.length) {
				$wpsseSortList = jQuery('.wpsse-sortable-list:visible');
			}
			var labelId = cstVal.replace(/ /g, "-").toLowerCase();
			var newList = '<li class="ui-state-default ui-sortable-handle" style="display:none">' +
				'<label for="' + labelId + '">' +
				'<i class="ui-icon ui-icon-caret-2-n-s fas fa-sort"></i>' +
				'<div id="wpsse-panel-field-wpsse-sheetheaders-' + labelId + '-wrap" ' +
				'class="wpsse-panel-field custom-swap custom-sort-headers wpsse-panel-field-checkbox">' +
				'<label for="wpsse-panel-field-wpsse-sheetheaders-' + labelId + '" class="inline hdrtext">' + cstVal + '</label>' +
				'<label for="wpsse-panel-field-wpsse-sheetheaders-' + labelId + '">' +
				'<label for="wpsse-panel-field-wpsse-sheetheaders-' + labelId + '">' +
				'<i class="ui-icon-close fas fa-times" data-header-name="' + cstVal + '"></i>' +
				'</label><span class="checkbox-switch"></span></label></div></li>';
			$wpsseSortList.append(newList);
			$wpsseSortList.find("li").each(function () {
				if (String(jQuery(this).css('display')) === 'none') {
					jQuery(this).fadeIn(2000);
				}
			});
			jQuery('input[data-setting=header_name]').val('');
			$wpsseSortList.trigger('sortupdate');
		});

		// ── View spreadsheet button ───────────────────────────────────────────────────
		elementor.channels.editor.on('namespace:editor:viewsheet', function (view) {
			var value = jQuery("[data-setting=spreadsheetid]").val();
			if (!value || String(value).trim() === '' || String(value).trim() === 'new' || String(value) === 'undefined') {
				alert('Please Select Spreadsheet');
				return false;
			}
			var URL = 'https://docs.google.com/spreadsheets/d/' + value;
			window.open(URL, "_blank");
		});

		// ── Utility ───────────────────────────────────────────────────────────────────
		function getParameterByName(name, url) {
			if (!url) { url = window.location.href; }
			name = name.replace(/[\[\]]/g, '\\$&');
			var regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)'),
				results = regex.exec(url);
			if (!results) { return null; }
			if (!results[2]) { return ''; }
			return decodeURIComponent(results[2].replace(/\+/g, ' '));
		}
	}
);
