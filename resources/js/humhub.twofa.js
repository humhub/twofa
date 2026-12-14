/*
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2020 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */
humhub.module('twofa', function (module, require, $) {
    var client = require('client');
    var loader = require('ui.loader');
    var modal = require('ui.modal');

    module.selectGoogleAuthenticatorDriver = function(configLayoutSelector) {
        // Request QR code automatically(without confirmation) on first selecting the driver:
        if ($(configLayoutSelector + ' #twofaGoogleAuthCode').html().trim() === '') {
            $(configLayoutSelector + ' [data-action-click="twofa.callDriverAction"]')
                .data('driver-confirm', 0)
                .click()
                .data('driver-confirm', 1);
        }
    };

    var selectDriver = function(evt) {
        $('[data-driver-fields]').addClass('d-none');
        var configLayoutSelector = '[data-driver-fields="' + evt.$trigger.val().replaceAll('\\', '\\\\') + '"]';

        // Additional action per each Driver:
        var driverSelectFunctionName = 'select' + evt.$trigger.val().substr(evt.$trigger.val().lastIndexOf('\\') + 1);
        if (typeof module[driverSelectFunctionName] === 'function') {
            module[driverSelectFunctionName](configLayoutSelector);
        }

        $(configLayoutSelector).removeClass('d-none');
    };

    var callDriverAction = function(evt) {
        var $container = $(evt.$trigger.data('container'));
        loader.set($container);
        var callAction = function() {
            var data = {
                driver: evt.$trigger.data('driver-class'),
                action: evt.$trigger.data('driver-action'),
            };
            return client.post(evt, {data}).then(function (response) {
                $container.html(response.html);
            }).catch(function (err) {
                module.log.error(err, true);
            });
        };
        if (evt.$trigger.data('driver-confirm')) {
            var options = {
                'header': module.text('confirm.action.header'),
                'body': module.text('confirm.action.question'),
                'confirmText': module.text('confirm.action.button'),
            };
            modal.confirm(options).then(function (confirm) {
                confirm ? callAction() : loader.reset($container);
            }).finally(function () {
                evt.finish();
            });
        } else {
            callAction().finally(function () {
                evt.finish();
            });
        }
    };

    /**
     * Shows one box per character for a short code of a fixed length and sends the form once every box is filled.
     * The code field stays in the form, hidden, and gets the joined value.
     */
    const init = function () {
        const $input = $('#checkcode-code');
        const length = $input.data('twofa-code-length');
        // A longer code is typed in the field itself
        if (!length || length > 8) {
            $input.trigger('focus');
            return;
        }

        const $group = $('<div class="twofa-code-boxes" role="group" aria-labelledby="checkcode-code-label">');
        for (let i = 1; i <= length; i++) {
            $('<input class="form-control" autocomplete="one-time-code" autocapitalize="off">').attr({
                inputmode: $input.data('twofa-code-inputmode'),
                'aria-label': module.text('code.box').replace('{n}', i).replace('{count}', length),
                'aria-describedby': $input.attr('aria-describedby'),
                'aria-invalid': $input.attr('aria-invalid'),
            }).toggleClass('is-invalid', $input.hasClass('is-invalid')).appendTo($group);
        }
        const $boxes = $group.children();

        $('label[for="checkcode-code"]').attr('id', 'checkcode-code-label');
        // A rejected code is typed again from the start
        $input.val('').addClass('d-none').before($group);

        $boxes.on('focus', function () {
            this.select();
        }).on('input', function () {
            // Typed, pasted or autofilled: spread the characters over this box and the next ones
            const chars = this.value.replace(/\s/g, '');
            const index = $boxes.index(this);
            this.value = '';
            $boxes.slice(index, index + chars.length).each((i, box) => {
                box.value = chars[i];
            });
            $boxes.eq(Math.min(index + chars.length, length - 1)).trigger('focus');

            $input.val($boxes.get().map(box => box.value).join(''));
            if ($input.val().length === length) {
                $input.closest('form')[0].requestSubmit();
            }
        }).on('keydown', function (evt) {
            // Backspace in an empty box clears the box before
            if (evt.key === 'Backspace' && !this.value) {
                evt.preventDefault();
                $(this).prev().val('').trigger('input');
            }
        });

        $boxes.first().trigger('focus');
    };

    // A recovery code is longer than the boxes: back to the single field
    const useRecoveryCode = function (evt) {
        $('.twofa-code-boxes').remove();
        $('#checkcode-code').val('').removeClass('d-none').trigger('focus');
        evt.finish();
    };

    module.export({
        init,
        selectDriver,
        callDriverAction,
        useRecoveryCode,
    });
});
