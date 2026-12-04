/**
 * Remote Library Settings JavaScript
 *
 * Handles the UI interactions for the Remote Library settings tab.
 *
 * @package AnalogWP\CustomLibrary
 */

(function($) {
    'use strict';

    var AGWPRemoteSettings = {
        /**
         * Initialize the module.
         */
        init: function() {
            this.savedMode = agwpRemoteSettings.currentMode || 'standalone';
            this.bindEvents();
            this.initModeToggle();
        },

        /**
         * Bind event handlers.
         */
        bindEvents: function() {
            // Mode selection change
            $(document).on('change', 'input[name="remote_mode"]', this.onModeChange.bind(this));

            // Regenerate API key
            $(document).on('click', '.agwp-regenerate-key', this.onRegenerateKey.bind(this));

            // Revoke client
            $(document).on('click', '.agwp-revoke-client', this.onRevokeClient.bind(this));

            // Add server connection
            $(document).on('click', '.agwp-add-server-connection', this.onAddConnection.bind(this));

            // Remove server connection
            $(document).on('click', '.agwp-remove-connection', this.onRemoveConnection.bind(this));

            // Sync connection
            $(document).on('click', '.agwp-sync-connection', this.onSyncConnection.bind(this));

            // Copy connection code
            $(document).on('click', '.agwp-copy-code', this.onCopyCode.bind(this));
        },

        /**
         * Initialize mode toggle visibility.
         */
        initModeToggle: function() {
            var $selected = $('input[name="remote_mode"]:checked');
            if ($selected.length) {
                this.toggleModeSettings($selected.val());
            }
        },

        /**
         * Handle mode selection change.
         */
        onModeChange: function(e) {
            var mode = $(e.target).val();
            this.toggleModeSettings(mode);
            this.toggleModeChangeNotice(mode);
        },

        /**
         * Toggle visibility of mode-specific settings.
         */
        toggleModeSettings: function(mode) {
            $('.agwp-server-settings').toggle(mode === 'server');
            $('.agwp-client-settings').toggle(mode === 'client');
        },

        /**
         * Toggle the mode change notice based on selected mode.
         */
        toggleModeChangeNotice: function(selectedMode) {
            var $notice = $('.agwp-mode-change-notice');
            var $modeSection = $('td.forminp.forminp-radio.remote_mode');

            if (selectedMode !== this.savedMode) {
                // Show notice if selecting a different mode
                if (!$notice.length) {
                    $notice = $('<div class="agwp-mode-change-notice"><p>' + agwpRemoteSettings.i18n.modeChangeNotice + '</p></div>');
                    $modeSection.find('fieldset').after($notice);
                }
                $notice.show();
            } else {
                // Hide notice if selecting the current saved mode
                $notice.hide();
            }
        },

        /**
         * Handle regenerate API key click.
         */
        onRegenerateKey: function(e) {
            e.preventDefault();

            var $button = $(e.currentTarget);
            
            if (!confirm(agwpRemoteSettings.i18n.confirmRegenerate)) {
                return;
            }

            $button.prop('disabled', true).addClass('updating-message');

            $.ajax({
                url: agwpRemoteSettings.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'agwp_regenerate_connection_key',
                    nonce: agwpRemoteSettings.nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Reload page to show new key
                        location.reload();
                    } else {
                        alert(response.data.message || agwpRemoteSettings.i18n.error);
                    }
                },
                error: function() {
                    alert(agwpRemoteSettings.i18n.error);
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('updating-message');
                }
            });
        },

        /**
         * Handle revoke client click.
         */
        onRevokeClient: function(e) {
            e.preventDefault();

            var $button = $(e.currentTarget);
            var connectionId = $button.data('connection-id');
            var clientName = $button.closest('tr').find('.client-name').text();

            if (!confirm(agwpRemoteSettings.i18n.confirmRevoke.replace('%s', clientName))) {
                return;
            }

            $button.prop('disabled', true).addClass('updating-message');

            $.ajax({
                url: agwpRemoteSettings.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'agwp_revoke_client_access',
                    nonce: agwpRemoteSettings.nonce,
                    connection_id: connectionId
                },
                success: function(response) {
                    if (response.success) {
                        $button.closest('tr').fadeOut(function() {
                            $(this).remove();
                            AGWPRemoteSettings.updateClientCount();
                        });
                    } else {
                        alert(response.data.message || agwpRemoteSettings.i18n.error);
                    }
                },
                error: function() {
                    alert(agwpRemoteSettings.i18n.error);
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('updating-message');
                }
            });
        },

        /**
         * Handle add connection click.
         */
        onAddConnection: function(e) {
            e.preventDefault();

            var $button = $(e.currentTarget);
            var $container = $button.closest('.agwp-add-connection-form');
            var $codeInput = $container.find('#server_connection_code');
            var $nameInput = $container.find('#server_connection_name');
            var code = $codeInput.val().trim();
            var name = $nameInput.val().trim();

            if (!code) {
                $codeInput.focus();
                alert(agwpRemoteSettings.i18n.enterCode);
                return;
            }

            $button.prop('disabled', true).addClass('updating-message');
            $container.find('.agwp-connection-status').remove();

            $.ajax({
                url: agwpRemoteSettings.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'agwp_add_server_connection',
                    nonce: agwpRemoteSettings.nonce,
                    connection_code: code,
                    connection_name: name
                },
                success: function(response) {
                    if (response.success) {
                        // Show success and reload
                        $container.append('<p class="agwp-connection-status success">' + response.data.message + '</p>');
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        $container.append('<p class="agwp-connection-status error">' + (response.data.message || agwpRemoteSettings.i18n.error) + '</p>');
                    }
                },
                error: function() {
                    $container.append('<p class="agwp-connection-status error">' + agwpRemoteSettings.i18n.error + '</p>');
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('updating-message');
                }
            });
        },

        /**
         * Handle remove connection click.
         */
        onRemoveConnection: function(e) {
            e.preventDefault();

            var $button = $(e.currentTarget);
            var connectionId = $button.data('connection-id');
            var serverName = $button.closest('tr').find('.server-name').text();

            if (!confirm(agwpRemoteSettings.i18n.confirmRemove.replace('%s', serverName))) {
                return;
            }

            $button.prop('disabled', true).addClass('updating-message');

            $.ajax({
                url: agwpRemoteSettings.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'agwp_remove_server_connection',
                    nonce: agwpRemoteSettings.nonce,
                    connection_id: connectionId
                },
                success: function(response) {
                    if (response.success) {
                        $button.closest('tr').fadeOut(function() {
                            $(this).remove();
                            AGWPRemoteSettings.updateServerCount();
                        });
                    } else {
                        alert(response.data.message || agwpRemoteSettings.i18n.error);
                    }
                },
                error: function() {
                    alert(agwpRemoteSettings.i18n.error);
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('updating-message');
                }
            });
        },

        /**
         * Handle sync connection click.
         */
        onSyncConnection: function(e) {
            e.preventDefault();

            var $button = $(e.currentTarget);
            var connectionId = $button.data('connection-id');
            var $row = $button.closest('tr');
            var $status = $row.find('.sync-status');

            $button.prop('disabled', true).addClass('updating-message');
            $status.text(agwpRemoteSettings.i18n.syncing);

            $.ajax({
                url: agwpRemoteSettings.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'agwp_sync_server_connection',
                    nonce: agwpRemoteSettings.nonce,
                    connection_id: connectionId
                },
                success: function(response) {
                    if (response.success) {
                        $status.text(response.data.message);
                        $row.find('.template-count').text(response.data.count);
                        $row.find('.last-sync').text(agwpRemoteSettings.i18n.justNow);
                    } else {
                        $status.text(response.data.message || agwpRemoteSettings.i18n.syncFailed);
                    }
                },
                error: function() {
                    $status.text(agwpRemoteSettings.i18n.syncFailed);
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('updating-message');
                }
            });
        },

        /**
         * Handle copy code click.
         */
        onCopyCode: function(e) {
            e.preventDefault();

            var $button = $(e.currentTarget);
            // First try data-code attribute, then look for sibling input field
            var code = $button.data('code');
            if (!code) {
                var $codeField = $button.siblings('.agwp-connection-code');
                code = $codeField.val() || $codeField.text();
            }

            if (!code) {
                return;
            }

            var self = this;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(function() {
                    AGWPRemoteSettings.showCopySuccess($button);
                }).catch(function() {
                    self.fallbackCopy(code, $button);
                });
            } else {
                this.fallbackCopy(code, $button);
            }
        },

        /**
         * Fallback copy method for older browsers.
         */
        fallbackCopy: function(code, $button) {
            var $temp = $('<textarea>');
            $('body').append($temp);
            $temp.val(code).select();
            document.execCommand('copy');
            $temp.remove();
            this.showCopySuccess($button);
        },

        /**
         * Show copy success feedback.
         */
        showCopySuccess: function($button) {
            var originalText = $button.text();
            $button.text(agwpRemoteSettings.i18n.copied);
            setTimeout(function() {
                $button.text(originalText);
            }, 2000);
        },

        /**
         * Update client count display.
         */
        updateClientCount: function() {
            var count = $('.agwp-connected-clients tbody tr').length;
            $('.agwp-client-count').text(count);
        },

        /**
         * Update server count display.
         */
        updateServerCount: function() {
            var count = $('.agwp-connected-servers tbody tr').length;
            $('.agwp-server-count').text(count);
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        AGWPRemoteSettings.init();
    });

})(jQuery);
